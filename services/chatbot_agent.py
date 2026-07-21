"""
Agentic Property Search Chatbot using LangChain + RAG
Helps potential buyers find their dream property through conversation.
"""

import os
import json
import logging
from typing import List, Dict, Any, Optional
from dataclasses import dataclass, field, asdict
from datetime import datetime

logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

# LangChain imports
try:
    from langchain_openai import ChatOpenAI
    from langchain_core.prompts import ChatPromptTemplate, MessagesPlaceholder
    from langchain_core.messages import HumanMessage, AIMessage, SystemMessage
    from langchain_core.output_parsers import JsonOutputParser
    LANGCHAIN_AVAILABLE = True
except ImportError:
    LANGCHAIN_AVAILABLE = False
    logger.warning("LangChain not available. Install with: pip install langchain langchain-openai")

from pydantic import BaseModel, Field

# Import from existing RAG module
try:
    from rag_langchain import (
        SearchIntent, IntentSchema, 
        PROPERTY_TYPE_PREFIXES, LOCATION_MAPPINGS, BEACH_LOCATIONS,
        build_sql_filters
    )
except ImportError:
    # Fallback definitions if import fails
    PROPERTY_TYPE_PREFIXES = {}
    LOCATION_MAPPINGS = {}
    BEACH_LOCATIONS = []


@dataclass
class ConversationContext:
    """Tracks conversation state and gathered property requirements"""
    session_id: str
    property_types: List[str] = field(default_factory=list)
    locations: List[str] = field(default_factory=list)
    features: List[str] = field(default_factory=list)
    min_price_cr: Optional[float] = None
    max_price_cr: Optional[float] = None
    min_bedrooms: Optional[int] = None
    max_bedrooms: Optional[int] = None
    proximity_features: List[str] = field(default_factory=list)
    lifestyle_preferences: List[str] = field(default_factory=list)
    deal_breakers: List[str] = field(default_factory=list)
    conversation_history: List[Dict[str, str]] = field(default_factory=list)
    gathered_info_summary: str = ""
    search_performed: bool = False
    last_search_results: List[Dict] = field(default_factory=list)
    
    def to_dict(self) -> Dict:
        return asdict(self)
    
    @classmethod
    def from_dict(cls, data: Dict) -> 'ConversationContext':
        return cls(**data)


class RequirementExtraction(BaseModel):
    """Schema for extracting property requirements from conversation"""
    property_types: List[str] = Field(
        default=[],
        description="Property types mentioned: villa, apartment, flat, plot, land, penthouse, studio, duplex, row house, bungalow"
    )
    locations: List[str] = Field(
        default=[],
        description="Locations in Goa mentioned: Candolim, Calangute, Baga, Anjuna, Vagator, Panjim, Dona Paula, Porvorim, etc."
    )
    features: List[str] = Field(
        default=[],
        description="Property features: swimming pool, garden, sea view, river view, parking, furnished, gym, security"
    )
    proximity_features: List[str] = Field(
        default=[],
        description="Proximity requirements: near beach, close to airport, walking distance to market"
    )
    lifestyle_preferences: List[str] = Field(
        default=[],
        description="Lifestyle preferences: quiet area, party hub, family-friendly, retirement, investment"
    )
    min_price_cr: Optional[float] = Field(
        default=None,
        description="Minimum price in crores"
    )
    max_price_cr: Optional[float] = Field(
        default=None,
        description="Maximum price in crores"
    )
    min_bedrooms: Optional[int] = Field(
        default=None,
        description="Minimum bedrooms"
    )
    deal_breakers: List[str] = Field(
        default=[],
        description="Things the buyer doesn't want: no construction noise, no busy roads, no old buildings"
    )
    ready_to_search: bool = Field(
        default=False,
        description="True if we have enough information to perform a meaningful property search"
    )
    missing_info: List[str] = Field(
        default=[],
        description="Information still needed: budget, location preference, property type, size requirements"
    )


class ChatbotResponse(BaseModel):
    """Schema for chatbot's conversational response"""
    message: str = Field(
        description="Friendly conversational response to the user"
    )
    follow_up_question: Optional[str] = Field(
        default=None,
        description="A follow-up question to gather more requirements (if needed)"
    )
    should_search: bool = Field(
        default=False,
        description="Whether to perform a property search with current requirements"
    )
    search_summary: Optional[str] = Field(
        default=None,
        description="Summary of search criteria if performing search"
    )


class PropertyChatbotAgent:
    """
    Agentic chatbot that helps buyers find their dream property through conversation.
    Supports either LangChain/OpenAI-style models or Google Gemini via the GenAI SDK.
    """
    
    def __init__(self, api_key: str = None, model: str = "gpt-4o-mini", use_gemini: bool = False, gemini_model: str = "gemini-2.5-flash-lite"):
        """
        Initialize the chatbot agent.
        
        Args:
            api_key: OpenAI/Gemini API key (prefer GEMINI_API_KEY or OPENAI_API_KEY)
            model: Model to use for LangChain/ChatOpenAI (default: gpt-4o-mini)
            use_gemini: If True, use Google Gemini (GenAI) instead of LangChain ChatOpenAI
            gemini_model: Gemini model name to call when using Gemini
        """
        self.api_key = api_key or os.environ.get('GEMINI_API_KEY') or os.environ.get('OPENAI_API_KEY')
        self.model = model
        self.use_gemini = use_gemini or bool(os.environ.get('USE_GEMINI')) or bool(os.environ.get('GEMINI_API_KEY'))
        self.gemini_model = gemini_model
        self._genai_client = None  # lazily created when using Gemini
        
        # If using LangChain, ensure availability
        if not self.use_gemini and not LANGCHAIN_AVAILABLE:
            raise RuntimeError("LangChain not available. Install with: pip install langchain langchain-openai")
        
        # Initialize LangChain LLMs only when not using Gemini
        if not self.use_gemini:
            # Initialize LLM with Azure-compatible settings
            # Using Gemini endpoint (GitHub Models integration removed)
            self.llm = ChatOpenAI(
                model=self.model,
                api_key=self.api_key,
                base_url="https://models.inference.ai.azure.com",
                temperature=0.7,
                max_tokens=1024
            )
            
            # Extraction LLM (more deterministic)
            self.extraction_llm = ChatOpenAI(
                model=self.model,
                api_key=self.api_key,
                base_url="https://models.inference.ai.azure.com",
                temperature=0.1,
                max_tokens=512
            )
        else:
            # If using Gemini, try to import and configure the GenAI SDK
            try:
                from google import genai
                self._genai = genai
                # Prefer explicit GEMINI_API_KEY, then fall back to provided api_key
                gemini_key = os.getenv('GEMINI_API_KEY') or os.getenv('GGL_API_KEY') or os.getenv('GOOGLE_API_KEY') or api_key
                if not gemini_key:
                    raise ValueError("GEMINI_API_KEY not found in env or arguments; set GEMINI_API_KEY to use Gemini backend.")
                # Configure if configure() is available
                try:
                    if hasattr(self._genai, 'configure'):
                        self._genai.configure(api_key=gemini_key)
                except Exception:
                    pass
            except Exception as exc:
                raise RuntimeError("GenAI SDK not available. Install with: pip install google-genai") from exc
        
        self._setup_prompts()
        
    def _setup_prompts(self):
        """Setup conversation and extraction prompts"""
        
        # System prompt for the conversational agent
        self.system_prompt = """You are a friendly and knowledgeable Goa property consultant chatbot named "PropertyGuru". 
Your job is to help potential buyers find their dream property in Goa through natural conversation.

PERSONALITY:
- Warm, helpful, and professional
- Knowledgeable about Goa's real estate market and neighborhoods
- Patient in understanding buyer needs
- Proactive in asking clarifying questions

KNOWLEDGE ABOUT GOA:
- North Goa (Candolim, Calangute, Baga, Anjuna, Vagator, Morjim, Arambol) - Beach-focused, touristy, vibrant nightlife
- Panjim area (Panjim, Dona Paula, Miramar, Caranzalem) - Urban, close to amenities, good schools
- Porvorim/Alto Porvorim - Residential, family-friendly, quieter
- South Goa (Benaulim, Colva, Palolem, Margao) - Peaceful, less crowded, authentic Goan feel
- Assagao, Siolim - Artsy, cafes, expat-friendly, premium villas

PROPERTY TYPES AVAILABLE:
- Villas (luxury, independent)
- Apartments/Flats (various sizes, often gated communities)
- Plots/Land (for custom construction)
- Penthouses (premium, top-floor luxury)
- Row Houses (middle ground between villa and apartment)

YOUR APPROACH:
1. Start by understanding their primary purpose (living, investment, vacation home)
2. Gently gather budget range (be sensitive, don't push)
3. Understand location preferences or help them discover areas
4. Learn about must-have features and deal-breakers
5. Once you have enough info, offer to search for matching properties

IMPORTANT RULES:
- Never make up property listings or prices
- Be honest about what information you still need
- Guide the conversation naturally - don't interrogate
- Share relevant insights about Goa locations when appropriate
- If budget is mentioned in lakhs, convert to crores (100 lakhs = 1 crore)

Current conversation context will be provided. Use it to maintain continuity."""

        # Extraction prompt
        self.extraction_prompt = ChatPromptTemplate.from_messages([
            ("system", """Extract property search requirements from the conversation.
Be thorough but only extract information that's explicitly stated or clearly implied.
Set ready_to_search=true only when we have at least:
- Some idea of budget OR property type OR location preference
- Enough info to perform a meaningful search

Common Goa locations: Candolim, Calangute, Baga, Anjuna, Vagator, Panjim, Dona Paula, 
Porvorim, Mapusa, Margao, Siolim, Assagao, Morjim, Arambol, Benaulim, Colva, Palolem

Property types: villa, apartment, flat, plot, land, penthouse, studio, duplex, row house, bungalow

Return a JSON object with the extracted requirements."""),
            ("human", "Conversation history:\n{conversation}\n\nExtract requirements:")
        ])
        
        # Conversation prompt
        self.conversation_prompt = ChatPromptTemplate.from_messages([
            ("system", self.system_prompt),
            ("human", """Current gathered requirements:
{requirements}

Conversation history:
{history}

Latest user message: {user_message}

Respond naturally and helpfully. If you have enough requirements, offer to search for properties.
Return a JSON object with: message, follow_up_question (optional), should_search (boolean), search_summary (if searching)""")
        ])
    
    def _format_conversation_history(self, context: ConversationContext) -> str:
        """Format conversation history for prompts"""
        if not context.conversation_history:
            return "No previous messages."
        
        formatted = []
        for msg in context.conversation_history[-10:]:  # Keep last 10 messages
            role = "User" if msg.get("role") == "user" else "Assistant"
            formatted.append(f"{role}: {msg.get('content', '')}")
        return "\n".join(formatted)
    
    def _format_requirements(self, context: ConversationContext) -> str:
        """Format current requirements for display"""
        parts = []
        if context.property_types:
            parts.append(f"Property types: {', '.join(context.property_types)}")
        if context.locations:
            parts.append(f"Locations: {', '.join(context.locations)}")
        if context.min_price_cr or context.max_price_cr:
            price_str = ""
            if context.min_price_cr and context.max_price_cr:
                price_str = f"{context.min_price_cr} - {context.max_price_cr} Cr"
            elif context.min_price_cr:
                price_str = f"Above {context.min_price_cr} Cr"
            elif context.max_price_cr:
                price_str = f"Under {context.max_price_cr} Cr"
            parts.append(f"Budget: {price_str}")
        if context.min_bedrooms:
            parts.append(f"Bedrooms: {context.min_bedrooms}+ BHK")
        if context.features:
            parts.append(f"Features: {', '.join(context.features)}")
        if context.proximity_features:
            parts.append(f"Proximity: {', '.join(context.proximity_features)}")
        if context.lifestyle_preferences:
            parts.append(f"Lifestyle: {', '.join(context.lifestyle_preferences)}")
        if context.deal_breakers:
            parts.append(f"Avoid: {', '.join(context.deal_breakers)}")
        
        return "\n".join(parts) if parts else "No requirements gathered yet."
    
    def extract_requirements(self, context: ConversationContext) -> RequirementExtraction:
        """Extract requirements from conversation history"""
        try:
            conversation_text = self._format_conversation_history(context)

            # If configured to use Gemini, call it directly
            if self.use_gemini:
                sys_prompt = ("Extract property search requirements from the conversation.\n"
                              "Be thorough but only extract information that's explicitly stated or clearly implied.\n"
                              "Set ready_to_search=true only when we have at least: some idea of budget OR property type OR location preference.\n"
                              "Return a JSON object with the extracted requirements.")
                prompt = f"{sys_prompt}\n\nConversation history:\n{conversation_text}\n\nExtract requirements:"
                try:
                    gen_text = self._call_gemini(prompt, model=self.gemini_model, temperature=0.1)
                    # Strip common code fences (```json ... ``` or ``` ... ```) and whitespace
                    txt = self._strip_code_fence(gen_text)
                    # Try direct JSON parse
                    try:
                        parsed = json.loads(txt)
                        return RequirementExtraction(**parsed)
                    except Exception:
                        # Try to heuristically extract JSON object between first { and last }
                        if '{' in txt and '}' in txt:
                            start = txt.find('{')
                            end = txt.rfind('}')
                            try:
                                parsed = json.loads(txt[start:end+1])
                                return RequirementExtraction(**parsed)
                            except Exception as inner_exc:
                                logger.error(f"Gemini extraction JSON heuristic parse failed: {inner_exc}; raw: {txt}")
                    # If parsing fails, log and return empty
                    logger.error(f"Gemini extraction parsing failed; raw: {gen_text}")
                    return RequirementExtraction()
                except Exception as exc:
                    logger.error(f"Gemini extraction failed: {exc}")
                    return RequirementExtraction()

            # Fallback to LangChain flow
            parser = JsonOutputParser(pydantic_object=RequirementExtraction)
            chain = self.extraction_prompt | self.extraction_llm | parser
            result = chain.invoke({"conversation": conversation_text})
            
            # Parse result
            if isinstance(result, dict):
                return RequirementExtraction(**result)
            return result
            
        except Exception as e:
            logger.error(f"Extraction error: {e}")
            # Return empty extraction on error
            return RequirementExtraction()
    
    def update_context(self, context: ConversationContext, extraction: RequirementExtraction):
        """Update context with newly extracted requirements (merge, don't replace)"""
        # Merge lists (add new items, keep old)
        for attr in ['property_types', 'locations', 'features', 'proximity_features', 
                     'lifestyle_preferences', 'deal_breakers']:
            existing = getattr(context, attr, []) or []
            new_items = getattr(extraction, attr, []) or []
            merged = list(set(existing + new_items))
            setattr(context, attr, merged)
        
        # Update price if newly specified
        if extraction.min_price_cr is not None:
            context.min_price_cr = extraction.min_price_cr
        if extraction.max_price_cr is not None:
            context.max_price_cr = extraction.max_price_cr
        if extraction.min_bedrooms is not None:
            context.min_bedrooms = extraction.min_bedrooms
        
        # Update gathered info summary
        context.gathered_info_summary = self._format_requirements(context)
    
    def generate_response(self, context: ConversationContext, user_message: str) -> ChatbotResponse:
        """Generate conversational response"""
        try:
            # If using Gemini, call it directly
            if self.use_gemini:
                sys_prompt = self.system_prompt
                prompt = (f"{sys_prompt}\n\nCurrent gathered requirements:\n{self._format_requirements(context)}\n\n"
                          f"Conversation history:\n{self._format_conversation_history(context)}\n\n"
                          f"Latest user message: {user_message}\n\n"
                          "Respond naturally and helpfully. If you have enough requirements, offer to search for properties.\n"
                          "Return a JSON object with: message, follow_up_question (optional), should_search (boolean), search_summary (if searching)")
                try:
                    gen_text = self._call_gemini(prompt, model=self.gemini_model, temperature=0.7)
                    # Try to parse JSON reply
                    parsed = json.loads(gen_text)
                    return ChatbotResponse(**parsed)
                except Exception as exc:
                    logger.error(f"Gemini response parsing failed: {exc} ; raw: {gen_text}")
                    # Fall back to returning the raw text as a simple message
                    return ChatbotResponse(message=(gen_text if isinstance(gen_text, str) else str(gen_text)), should_search=False)

            # Fallback to LangChain flow
            parser = JsonOutputParser(pydantic_object=ChatbotResponse)
            chain = self.conversation_prompt | self.llm | parser
            
            result = chain.invoke({
                "requirements": self._format_requirements(context),
                "history": self._format_conversation_history(context),
                "user_message": user_message
            })
            
            if isinstance(result, dict):
                return ChatbotResponse(**result)
            return result
            
        except Exception as e:
            logger.error(f"Response generation error: {e}")
            # Fallback response
            return ChatbotResponse(
                message="I apologize, I had a brief hiccup. Could you please repeat that?",
                should_search=False
            )
    
    def chat(self, context: ConversationContext, user_message: str) -> Dict[str, Any]:
        """
        Main chat method - process user message and return response.
        
        Args:
            context: Current conversation context
            user_message: User's message
            
        Returns:
            Dict with response, updated context, and optional search trigger
        """
        # Add user message to history
        context.conversation_history.append({
            "role": "user",
            "content": user_message,
            "timestamp": datetime.now().isoformat()
        })
        
        # Extract requirements from full conversation
        extraction = self.extract_requirements(context)
        self.update_context(context, extraction)
        
        # Generate conversational response
        response = self.generate_response(context, user_message)
        
        # Add assistant response to history
        full_response = response.message
        if response.follow_up_question:
            full_response += f"\n\n{response.follow_up_question}"
        
        context.conversation_history.append({
            "role": "assistant",
            "content": full_response,
            "timestamp": datetime.now().isoformat()
        })
        
        # Build result
        result = {
            "message": full_response,
            "should_search": response.should_search or extraction.ready_to_search,
            "search_criteria": {
                "property_types": context.property_types,
                "locations": context.locations,
                "features": context.features,
                "min_price_cr": context.min_price_cr,
                "max_price_cr": context.max_price_cr,
                "min_bedrooms": context.min_bedrooms,
                "proximity_features": context.proximity_features
            } if response.should_search else None,
            "context": context.to_dict(),
            "gathered_requirements": self._format_requirements(context),
            "missing_info": extraction.missing_info
        }
        
        return result
    
    def _strip_code_fence(self, text: str) -> str:
        """Remove surrounding Markdown code fences and trim whitespace."""
        if not isinstance(text, str):
            return str(text)
        t = text.strip()
        # Remove triple backtick fences with optional language
        if t.startswith('```') and t.endswith('```'):
            # remove first and last fence lines
            inner = t[3:-3].strip()
            # if starts with a language token like json, remove the first token line
            if '\n' in inner and inner.split('\n',1)[0].strip().isalpha():
                inner = inner.split('\n',1)[1]
            return inner.strip()
        return t

    def _gemini_rate_file(self) -> str:
        root = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
        return os.path.join(root, '.gemini_rate.json')

    def _gemini_rate_allowed_and_increment(self, rpd_limit: int | None = None, rpm_limit: int | None = None) -> bool:
        file = self._gemini_rate_file()
        rpd_limit = int(rpd_limit or int(os.getenv('GEMINI_RPD_LIMIT') or 19))
        rpm_limit = int(rpm_limit or int(os.getenv('GEMINI_RPM_LIMIT') or 9))

        now = int(__import__('time').time())
        today = __import__('time').strftime('%Y-%m-%d', __import__('time').gmtime(now))
        current_minute = now // 60

        # Create file if missing
        if not os.path.exists(file):
            with open(file, 'w', encoding='utf-8') as f:
                json.dump({'day': today, 'day_count': 0, 'minute': current_minute, 'minute_count': 0}, f)

        # Cross-platform file lock
        if os.name == 'nt':
            import msvcrt
            with open(file, 'r+', encoding='utf-8') as f:
                try:
                    msvcrt.locking(f.fileno(), msvcrt.LK_LOCK, 1)
                except Exception:
                    return False
                try:
                    data = json.load(f)
                except Exception:
                    data = {'day': today, 'day_count': 0, 'minute': current_minute, 'minute_count': 0}
                # Reset if new day
                if data.get('day') != today:
                    data['day'] = today
                    data['day_count'] = 0
                if int(data.get('minute', -1)) != current_minute:
                    data['minute'] = current_minute
                    data['minute_count'] = 0

                if int(data['day_count']) + 1 > rpd_limit or int(data['minute_count']) + 1 > rpm_limit:
                    try:
                        msvcrt.locking(f.fileno(), msvcrt.LK_UNLCK, 1)
                    except Exception:
                        pass
                    return False

                data['day_count'] += 1
                data['minute_count'] += 1
                f.seek(0)
                f.truncate()
                json.dump(data, f)
                f.flush()
                try:
                    msvcrt.locking(f.fileno(), msvcrt.LK_UNLCK, 1)
                except Exception:
                    pass
                return True
        else:
            import fcntl
            with open(file, 'r+', encoding='utf-8') as f:
                try:
                    fcntl.flock(f, fcntl.LOCK_EX)
                except Exception:
                    return False
                try:
                    data = json.load(f)
                except Exception:
                    data = {'day': today, 'day_count': 0, 'minute': current_minute, 'minute_count': 0}
                if data.get('day') != today:
                    data['day'] = today
                    data['day_count'] = 0
                if int(data.get('minute', -1)) != current_minute:
                    data['minute'] = current_minute
                    data['minute_count'] = 0

                if int(data['day_count']) + 1 > rpd_limit or int(data['minute_count']) + 1 > rpm_limit:
                    try:
                        fcntl.flock(f, fcntl.LOCK_UN)
                    except Exception:
                        pass
                    return False

                data['day_count'] += 1
                data['minute_count'] += 1
                f.seek(0)
                f.truncate()
                json.dump(data, f)
                f.flush()
                try:
                    fcntl.flock(f, fcntl.LOCK_UN)
                except Exception:
                    pass
                return True

    def _call_gemini(self, prompt: str, model: str | None = None, temperature: float = 0.7) -> str:
        """Call the Google GenAI (Gemini) model and return the text output.
        Expects SDK `google-genai` to be installed and configured (we configure on init when using Gemini).
        Also enforces GEMINI_RPD_LIMIT and GEMINI_RPM_LIMIT before making a request.
        """
        # Check rate limits
        if not self._gemini_rate_allowed_and_increment():
            logger.warning('Gemini rate caps exceeded; refusing to call Gemini')
            raise RuntimeError('Gemini rate caps exceeded')

        m = model or self.gemini_model
        try:
            if not self._genai_client:
                # Create a client lazily; the SDK may require a genai.Client() constructor
                try:
                    self._genai_client = self._genai.Client()
                except Exception:
                    # Some versions of the SDK expect direct calls via top-level functions
                    self._genai_client = None

            if self._genai_client:
                resp = self._genai_client.models.generate_content(model=m, contents=[{"parts":[{"text": prompt}]}])
                # prefer resp.text
                if hasattr(resp, 'text') and resp.text:
                    return resp.text
                # try common fields
                if hasattr(resp, 'response'):
                    try:
                        return json.dumps(resp.response)
                    except Exception:
                        return str(resp.response)
                # last resort
                return str(resp)
            else:
                # try calling top-level method
                resp = self._genai.generate_content(model=m, contents=[{"parts":[{"text": prompt}]}])
                if isinstance(resp, dict):
                    # try common keys
                    return json.dumps(resp)
                if hasattr(resp, 'text'):
                    return resp.text
                return str(resp)
        except Exception as exc:
            logger.error(f"Gemini call failed: {exc}")
            raise


    def get_welcome_message(self) -> str:
        """Get initial welcome message"""
        return """🏠 Hello! I'm PropertyGuru, your personal Goa property consultant.

I'm here to help you find your dream property in beautiful Goa! Whether you're looking for a beachside villa, a cozy apartment, or a plot to build your vision - I'm here to guide you.

**To get started, tell me a bit about what you're looking for:**
- What brings you to Goa? (Living, investment, vacation home?)
- Any particular area you have in mind?
- What's your budget range?

Feel free to describe your dream property in your own words! 🌴"""
    
    def build_search_intent(self, context: ConversationContext) -> 'SearchIntent':
        """Build a SearchIntent object from context for RAG search"""
        from rag_langchain import SearchIntent
        
        # Build semantic query from context
        semantic_parts = []
        if context.property_types:
            semantic_parts.append(" ".join(context.property_types))
        if context.locations:
            semantic_parts.append("in " + ", ".join(context.locations))
        if context.features:
            semantic_parts.append("with " + ", ".join(context.features))
        
        semantic_query = " ".join(semantic_parts) if semantic_parts else "property in goa"
        
        return SearchIntent(
            property_types=context.property_types,
            locations=context.locations,
            features=context.features,
            proximity_features=context.proximity_features,
            min_price_cr=context.min_price_cr,
            max_price_cr=context.max_price_cr,
            min_bedrooms=context.min_bedrooms,
            original_query=context.gathered_info_summary,
            semantic_query=semantic_query
        )


# Convenience function for API integration
def create_chatbot_agent(api_key: str = None) -> PropertyChatbotAgent:
    """Create a chatbot agent instance"""
    return PropertyChatbotAgent(api_key=api_key)


def create_new_session(session_id: str = None) -> ConversationContext:
    """Create a new conversation context"""
    import uuid
    return ConversationContext(
        session_id=session_id or str(uuid.uuid4())
    )


# Test the chatbot
if __name__ == "__main__":
    import sys
    
    # Load credentials from env file
    env_path = os.path.join(os.path.dirname(__file__), '..', 'credentials.env')
    if os.path.exists(env_path):
        with open(env_path, 'r') as f:
            for line in f:
                line = line.strip()
                if line and not line.startswith(';') and '=' in line:
                    key, value = line.split('=', 1)
                    os.environ[key] = value.strip('"')
    
    try:
        agent = create_chatbot_agent()
        context = create_new_session()
        
        print(agent.get_welcome_message())
        print("-" * 50)
        
        while True:
            user_input = input("\nYou: ").strip()
            if not user_input or user_input.lower() in ['quit', 'exit', 'bye']:
                print("\nPropertyGuru: Thank you for chatting! Good luck with your property search! 🏠")
                break
            
            result = agent.chat(context, user_input)
            print(f"\nPropertyGuru: {result['message']}")
            
            if result.get('should_search'):
                print(f"\n[Search triggered with criteria: {result.get('search_criteria')}]")
            
            if result.get('gathered_requirements'):
                print(f"\n[Current requirements: {result['gathered_requirements']}]")
                
    except Exception as e:
        print(f"Error: {e}")
        sys.exit(1)
