"""
LangChain-powered RAG for intelligent property search.
Understands user intent, extracts entities, and provides contextual results.
"""

import os
import json
import logging
from typing import List, Dict, Any, Optional, Tuple
from dataclasses import dataclass

logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

import re

def _is_missing_value(val: Any) -> bool:
    """Return True if a value should be considered missing. Treats None, empty strings, and
    common placeholders like 'not available', 'not specified', 'n/a', 'na', 'not provided', 'unknown' as missing.
    """
    if val is None:
        return True
    s = str(val).strip().lower()
    if not s:
        return True
    s2 = re.sub(r'[^a-z0-9/ ]', '', s)
    placeholders = (
        'not available', 'not specified', 'n/a', 'na', 'not provided', 'unknown',
        'not disclosed', 'price not available', 'location not specified', 'not known', 'none'
    )
    for p in placeholders:
        if p in s2:
            return True
    return False

# Try to import LangChain components
try:
    from langchain_openai import ChatOpenAI
    from langchain_core.prompts import ChatPromptTemplate
    from langchain_core.output_parsers import JsonOutputParser
    LANGCHAIN_AVAILABLE = True
except ImportError:
    LANGCHAIN_AVAILABLE = False
    logger.warning("LangChain not available. Install with: pip install langchain langchain-openai")

# Always import from pydantic directly (works whether LangChain is available or not)
from pydantic import BaseModel, Field


@dataclass
class SearchIntent:
    """Parsed user search intent"""
    property_types: List[str]  # villa, apartment, plot, penthouse
    locations: List[str]  # specific locations mentioned
    features: List[str]  # beach, pool, garden, sea view, etc.
    min_price_cr: Optional[float] = None
    max_price_cr: Optional[float] = None
    min_bedrooms: Optional[int] = None
    proximity_features: List[str] = None  # "near beach", "close to airport"
    original_query: str = ""
    semantic_query: str = ""  # Cleaned query for embedding search


class IntentSchema(BaseModel):
    """Schema for LLM to extract search intent"""
    property_types: List[str] = Field(
        default=[],
        description="Types of properties: villa, apartment, flat, plot, land, penthouse, studio, duplex, row house"
    )
    locations: List[str] = Field(
        default=[],
        description="Location names in Goa: Candolim, Calangute, Baga, Anjuna, Vagator, Panjim, Dona Paula, Porvorim, Mapusa, Margao, Vasco, Siolim, Assagao, Morjim, Arambol, Palolem, Benaulim, Colva, etc."
    )
    features: List[str] = Field(
        default=[],
        description="Property features: swimming pool, garden, sea view, river view, beach access, parking, furnished, semi-furnished, gym, clubhouse, security, gated community"
    )
    proximity_features: List[str] = Field(
        default=[],
        description="Proximity requirements: near beach, close to airport, walking distance to market, near schools"
    )
    min_price_cr: Optional[float] = Field(
        default=None,
        description="Minimum price in crores (e.g., 1.5 for 1.5 crore)"
    )
    max_price_cr: Optional[float] = Field(
        default=None,
        description="Maximum price in crores"
    )
    min_bedrooms: Optional[int] = Field(
        default=None,
        description="Minimum number of bedrooms (extract from 2BHK, 3BHK, etc.)"
    )
    semantic_query: str = Field(
        default="",
        description="A refined search query focusing on the key descriptive aspects for semantic matching"
    )


# Property type mappings to database codes
PROPERTY_TYPE_PREFIXES = {
    'villa': ['VL_', 'VL'],
    'apartment': ['AP_', 'AP', 'FL_'],
    'flat': ['AP_', 'FL_'],
    'plot': ['PL_', 'PL'],
    'land': ['PL_', 'LD_'],
    'penthouse': ['PH_', 'AP_'],
    'studio': ['ST_', 'AP_'],
    'duplex': ['DX_', 'AP_'],
    'row house': ['RH_', 'VL_'],
    'bungalow': ['BG_', 'VL_'],
}

# Location synonyms and nearby areas
LOCATION_MAPPINGS = {
    'candolim': ['candolim', 'sinquerim', 'fort aguada'],
    'calangute': ['calangute', 'saligao'],
    'baga': ['baga', 'arpora', 'calangute'],
    'anjuna': ['anjuna', 'vagator', 'chapora'],
    'vagator': ['vagator', 'anjuna', 'chapora', 'ozran'],
    'panjim': ['panjim', 'panaji', 'miramar', 'campal', 'fontainhas'],
    'dona paula': ['dona paula', 'odxel', 'caranzalem'],
    'porvorim': ['porvorim', 'penha de franca', 'alto porvorim'],
    'siolim': ['siolim', 'sodiem', 'oxel'],
    'assagao': ['assagao', 'anjuna', 'siolim'],
    'morjim': ['morjim', 'ashvem', 'mandrem'],
    'arambol': ['arambol', 'keri', 'pernem'],
    'mapusa': ['mapusa', 'colvale'],
    'margao': ['margao', 'madgaon', 'fatorda'],
    'vasco': ['vasco', 'vasco da gama', 'mormugao'],
    'palolem': ['palolem', 'patnem', 'agonda', 'canacona'],
    'benaulim': ['benaulim', 'varca', 'cavelossim'],
    'colva': ['colva', 'benaulim', 'sernabatim'],
    'nerul': ['nerul', 'candolim', 'reis magos'],
    'saligao': ['saligao', 'pilerne', 'sangolda'],
    'sangolda': ['sangolda', 'saligao', 'pilerne'],
}

# Beach proximity locations
BEACH_LOCATIONS = [
    'candolim', 'calangute', 'baga', 'anjuna', 'vagator', 'morjim', 'arambol',
    'palolem', 'benaulim', 'colva', 'agonda', 'ashvem', 'mandrem', 'sinquerim',
    'miramar', 'dona paula', 'velsao', 'majorda', 'betalbatim', 'cavelossim'
]


def extract_intent_with_langchain(query: str) -> SearchIntent:
    """Use LangChain + OpenAI to extract search intent from natural language query."""
    
    if not LANGCHAIN_AVAILABLE:
        logger.warning("LangChain not available, using fallback extraction")
        return extract_intent_fallback(query)
    
    api_key = os.environ.get('OPENAI_API_KEY')
    if not api_key:
        logger.warning("OPENAI_API_KEY not set, using fallback extraction")
        return extract_intent_fallback(query)
    
    try:
        llm = ChatOpenAI(
            model=os.environ.get('OPENAI_CHAT_MODEL', 'gpt-4o-mini'),
            temperature=0,
            api_key=api_key
        )
        
        parser = JsonOutputParser(pydantic_object=IntentSchema)
        
        prompt = ChatPromptTemplate.from_messages([
            ("system", """You are a real estate search assistant for properties in Goa, India.
Extract the user's search intent from their query. Be thorough in identifying:
- Property types (villa, apartment, plot, etc.)
- Locations in Goa
- Features they want (pool, garden, beach view, etc.)
- Price range if mentioned
- Bedroom requirements (2BHK = 2 bedrooms)
- Proximity requirements (near beach, close to market)

For the semantic_query, create a refined version that captures the essence of what they're looking for.

{format_instructions}"""),
            ("human", "{query}")
        ])
        
        chain = prompt | llm | parser
        
        result = chain.invoke({
            "query": query,
            "format_instructions": parser.get_format_instructions()
        })
        
        return SearchIntent(
            property_types=result.get('property_types', []),
            locations=result.get('locations', []),
            features=result.get('features', []),
            proximity_features=result.get('proximity_features', []),
            min_price_cr=result.get('min_price_cr'),
            max_price_cr=result.get('max_price_cr'),
            min_bedrooms=result.get('min_bedrooms'),
            original_query=query,
            semantic_query=result.get('semantic_query', query)
        )
        
    except Exception as e:
        logger.error(f"LangChain extraction failed: {e}")
        return extract_intent_fallback(query)


def extract_intent_fallback(query: str) -> SearchIntent:
    """Fallback intent extraction using regex and keyword matching."""
    import re
    
    q_lower = query.lower()
    
    # Extract property types
    property_types = []
    type_keywords = {
        'villa': ['villa', 'villas', 'bungalow'],
        'apartment': ['apartment', 'apartments', 'flat', 'flats', 'apt'],
        'plot': ['plot', 'plots', 'land', 'site'],
        'penthouse': ['penthouse', 'penthouses'],
        'studio': ['studio'],
        'duplex': ['duplex'],
    }
    for ptype, keywords in type_keywords.items():
        if any(kw in q_lower for kw in keywords):
            property_types.append(ptype)
    
    # Extract locations
    locations = []
    for loc in LOCATION_MAPPINGS.keys():
        if loc in q_lower:
            locations.append(loc)
    
    # Extract features
    features = []
    feature_keywords = {
        'swimming pool': ['pool', 'swimming'],
        'garden': ['garden', 'landscaped'],
        'sea view': ['sea view', 'ocean view', 'beach view'],
        'river view': ['river view', 'backwater'],
        'furnished': ['furnished', 'furnish'],
        'parking': ['parking', 'garage'],
        'gated': ['gated', 'security', 'secure'],
    }
    for feat, keywords in feature_keywords.items():
        if any(kw in q_lower for kw in keywords):
            features.append(feat)
    
    # Check for beach proximity
    proximity_features = []
    if 'beach' in q_lower and not any(loc in q_lower for loc in BEACH_LOCATIONS):
        proximity_features.append('near beach')
    if 'airport' in q_lower:
        proximity_features.append('near airport')
    
    # Extract price
    min_price = None
    max_price = None
    # "under X cr" or "below X cr"
    price_match = re.search(r'(?:under|below|less than|upto|up to)\s*([\d.]+)\s*(?:cr|crore)', q_lower)
    if price_match:
        max_price = float(price_match.group(1))
    # "above X cr" or "over X cr"
    price_match = re.search(r'(?:above|over|more than|from)\s*([\d.]+)\s*(?:cr|crore)', q_lower)
    if price_match:
        min_price = float(price_match.group(1))
    # "between X and Y cr"
    price_match = re.search(r'between\s*([\d.]+)\s*(?:cr|crore)?\s*(?:and|to|-)\s*([\d.]+)\s*(?:cr|crore)', q_lower)
    if price_match:
        min_price = float(price_match.group(1))
        max_price = float(price_match.group(2))
    
    # Extract bedrooms
    min_bedrooms = None
    bhk_match = re.search(r'(\d+)\s*bhk', q_lower)
    if bhk_match:
        min_bedrooms = int(bhk_match.group(1))
    
    return SearchIntent(
        property_types=property_types,
        locations=locations,
        features=features,
        proximity_features=proximity_features,
        min_price_cr=min_price,
        max_price_cr=max_price,
        min_bedrooms=min_bedrooms,
        original_query=query,
        semantic_query=query
    )


def build_sql_filters(intent: SearchIntent) -> Tuple[str, List[Any]]:
    """Build SQL WHERE clause from search intent."""
    conditions = []
    params = []
    
    # Property type filter
    if intent.property_types:
        type_conditions = []
        for ptype in intent.property_types:
            prefixes = PROPERTY_TYPE_PREFIXES.get(ptype.lower(), [])
            for prefix in prefixes:
                type_conditions.append("p.cCode LIKE %s")
                params.append(f"{prefix}%")
        if type_conditions:
            conditions.append(f"({' OR '.join(type_conditions)})")
    
    # Location filter
    if intent.locations:
        loc_conditions = []
        for loc in intent.locations:
            # Include the location and its nearby areas
            related_locs = LOCATION_MAPPINGS.get(loc.lower(), [loc])
            for rloc in related_locs:
                loc_conditions.append("LOWER(p.vLocation) LIKE %s")
                params.append(f"%{rloc.lower()}%")
        if loc_conditions:
            conditions.append(f"({' OR '.join(loc_conditions)})")
    
    # Beach proximity - if user wants beach but didn't specify location
    if 'near beach' in (intent.proximity_features or []) and not intent.locations:
        beach_conditions = []
        for bloc in BEACH_LOCATIONS[:10]:  # Top beach locations
            beach_conditions.append("LOWER(p.vLocation) LIKE %s")
            params.append(f"%{bloc}%")
        if beach_conditions:
            conditions.append(f"({' OR '.join(beach_conditions)})")
    
    # Price filter (convert crores to actual value - assuming price stored in crores)
    if intent.min_price_cr is not None:
        conditions.append("p.iPrice >= %s")
        params.append(intent.min_price_cr)
    if intent.max_price_cr is not None:
        conditions.append("p.iPrice <= %s")
        params.append(intent.max_price_cr)
    
    where_clause = " AND ".join(conditions) if conditions else "1=1"
    return where_clause, params


def search_with_intent(
    conn,
    query: str,
    embedding_func,
    top_k: int = 20,
    use_langchain: bool = True
) -> Dict[str, Any]:
    """
    Intelligent property search using intent extraction and filtered semantic search.
    
    Args:
        conn: Database connection
        query: Natural language search query
        embedding_func: Function to generate text embeddings
        top_k: Number of results to return
        use_langchain: Whether to use LangChain for intent extraction
    
    Returns:
        Dict with 'intent', 'results', and 'explanation'
    """
    
    # Step 1: Extract intent
    if use_langchain and LANGCHAIN_AVAILABLE and os.environ.get('OPENAI_API_KEY'):
        intent = extract_intent_with_langchain(query)
        logger.info(f"LangChain extracted intent: types={intent.property_types}, locations={intent.locations}, features={intent.features}")
    else:
        intent = extract_intent_fallback(query)
        logger.info(f"Fallback extracted intent: types={intent.property_types}, locations={intent.locations}")
    
    # Step 2: Build SQL filters
    where_clause, params = build_sql_filters(intent)
    logger.info(f"SQL filter: {where_clause} with params: {params}")
    
    # Step 3: Query database with filters
    try:
        cur = conn.cursor()
        
        # Get filtered properties with their embeddings
        sql = f"""
            SELECT p.iPropertyID, p.cCode as property_code, p.vLocation, p.iPrice, p.iPriceListed,
                   p.vOverview, p.vAmenities, p.vLayout, p.vComplexName, p.feature_summary,
                   COALESCE(psc.embedding_club_new, psc.embedding_club) AS embedding_club
              FROM property p
              JOIN property_inspection_speech_clubbed psc ON psc.iPropertyID = p.iPropertyID AND psc.cStatus='A'
             WHERE p.cStatus IN ('A','I') 
               AND (psc.embedding_club_new IS NOT NULL OR psc.embedding_club IS NOT NULL)
               AND {where_clause}
        """
        
        cur.execute(sql, params)
        rows = cur.fetchall() or []
        
        logger.info(f"Found {len(rows)} properties matching filters")
        
        # If no results with strict filters, fall back to broader search
        if len(rows) < 5 and (intent.property_types or intent.locations):
            logger.info("Few results with strict filters, trying broader search")
            # Try with just location OR just property type
            if intent.locations:
                loc_clause, loc_params = build_sql_filters(SearchIntent(
                    property_types=[],
                    locations=intent.locations,
                    features=[],
                    original_query=query,
                    semantic_query=query
                ))
                replaced_sql = sql.replace(where_clause, loc_clause)
                try:
                    cur.execute(replaced_sql, loc_params)
                    rows = cur.fetchall() or []
                    logger.info(f"Broader location search found {len(rows)} properties")
                except Exception:
                    logger.exception(f"Broader location search failed. SQL: {replaced_sql} params: {loc_params}")
                    rows = []

        if not rows:
            # Fall back to full corpus
            logger.info("No filtered results, searching full corpus")
            try:
                cur.execute("""
                    SELECT p.iPropertyID, p.cCode as property_code, p.vLocation, p.iPrice, p.iPriceListed,
                           p.vOverview, p.vAmenities, p.vLayout, p.vComplexName, p.feature_summary,
                           COALESCE(psc.embedding_club_new, psc.embedding_club) AS embedding_club
                      FROM property p
                      JOIN property_inspection_speech_clubbed psc ON psc.iPropertyID = p.iPropertyID AND psc.cStatus='A'
                     WHERE p.cStatus IN ('A','I') 
                       AND (psc.embedding_club_new IS NOT NULL OR psc.embedding_club IS NOT NULL)
                """)
                rows = cur.fetchall() or []
            except Exception:
                logger.exception("Full corpus query failed")
                rows = []
        
        cur.close()
        
    except Exception as e:
        logger.exception(f"Database query failed. SQL: {sql} params: {params}")
        return {
            'intent': intent.__dict__,
            'results': [],
            'explanation': f"Database error: {e}",
            'total_filtered': 0
        }
    
    # Step 4: Generate query embedding and compute similarities
    try:
        # Use the semantic query for embedding (refined by LLM)
        search_query = intent.semantic_query or query
        qvec = embedding_func(search_query)
        
        if not qvec:
            return {
                'intent': intent.__dict__,
                'results': [],
                'explanation': "Failed to generate query embedding",
                'total_filtered': len(rows)
            }
        
    except Exception as e:
        logger.error(f"Embedding generation failed: {e}")
        return {
            'intent': intent.__dict__,
            'results': [],
            'explanation': f"Embedding error: {e}",
            'total_filtered': len(rows)
        }
    
    # Step 5: Score and rank results
    import numpy as np
    
    def cosine_sim(a, b):
        a = np.array(a, dtype=np.float32)
        b = np.array(b, dtype=np.float32)
        norm_a = np.linalg.norm(a)
        norm_b = np.linalg.norm(b)
        if norm_a == 0 or norm_b == 0:
            return 0.0
        return float(np.dot(a, b) / (norm_a * norm_b))
    
    scored_results = []
    for row in rows:
        try:
            emb_data = row.get('embedding_club')
            if not emb_data:
                continue
            
            emb = json.loads(emb_data) if isinstance(emb_data, str) else emb_data
            
            # Handle multi-vector embeddings
            if isinstance(emb, list) and len(emb) > 0:
                if isinstance(emb[0], list):
                    # Multi-vector: take max similarity
                    sim = max(cosine_sim(qvec, v) for v in emb[:32] if len(v) == len(qvec))
                else:
                    sim = cosine_sim(qvec, emb)
            else:
                continue
            
            if sim <= 0:
                continue
            
            # Boost score based on feature matches
            boost = 1.0
            overview = str(row.get('vOverview') or '').lower()
            feature_summary = str(row.get('feature_summary') or '').lower()
            combined_text = overview + ' ' + feature_summary
            
            # Boost for matching features
            for feat in intent.features:
                feat_lower = feat.lower()
                if feat_lower in combined_text:
                    boost += 0.1
            
            # Boost for exact location match
            location = str(row.get('vLocation') or '').lower()
            for loc in intent.locations:
                if loc.lower() in location:
                    boost += 0.15
            
            # Boost for matching property type
            code = str(row.get('property_code') or '')
            for ptype in intent.property_types:
                prefixes = PROPERTY_TYPE_PREFIXES.get(ptype.lower(), [])
                if any(code.startswith(p) for p in prefixes):
                    boost += 0.2
            
            final_score = min(1.0, sim * boost)
            
            # Skip properties missing location or price (including placeholder strings)
            location_val = row.get('vLocation')
            price_val = row.get('iPrice') if row.get('iPrice') is not None else row.get('iPriceListed')
            if _is_missing_value(location_val):
                continue
            if price_val is None or (isinstance(price_val, str) and _is_missing_value(price_val)):
                continue

            # Check for content
            has_content = bool(overview.strip() or feature_summary.strip() or location_val)
            
            scored_results.append({
                'property_id': int(row['iPropertyID']),
                'property_code': row.get('property_code'),
                'location': row.get('vLocation'),
                'price': row.get('iPrice'),
                'price_listed': row.get('iPriceListed'),
                'overview': row.get('vOverview'),
                'amenities': row.get('vAmenities'),
                'layout': row.get('vLayout'),
                'complex_name': row.get('vComplexName'),
                'feature_summary': row.get('feature_summary'),
                'similarity': final_score,
                'base_similarity': sim,
                'boost': boost,
                'has_content': has_content,
            })
            
        except Exception as e:
            logger.warning(f"Error scoring property {row.get('iPropertyID')}: {e}")
            continue
    
    # Sort by final score
    scored_results.sort(key=lambda x: (-x['has_content'], -x['similarity']))
    
    # Filter out results without content if we have enough good ones
    if len([r for r in scored_results if r['has_content']]) >= top_k:
        scored_results = [r for r in scored_results if r['has_content']]
    
    top_results = scored_results[:top_k]
    
    # Step 6: Generate explanation
    explanation_parts = []
    if intent.property_types:
        explanation_parts.append(f"Looking for: {', '.join(intent.property_types)}")
    if intent.locations:
        explanation_parts.append(f"In: {', '.join(intent.locations)}")
    if intent.features:
        explanation_parts.append(f"With: {', '.join(intent.features)}")
    if intent.min_price_cr or intent.max_price_cr:
        price_range = []
        if intent.min_price_cr:
            price_range.append(f"above {intent.min_price_cr} Cr")
        if intent.max_price_cr:
            price_range.append(f"under {intent.max_price_cr} Cr")
        explanation_parts.append(f"Price: {' and '.join(price_range)}")
    
    explanation = " | ".join(explanation_parts) if explanation_parts else "General property search"
    
    return {
        'intent': {
            'property_types': intent.property_types,
            'locations': intent.locations,
            'features': intent.features,
            'proximity_features': intent.proximity_features,
            'min_price_cr': intent.min_price_cr,
            'max_price_cr': intent.max_price_cr,
            'min_bedrooms': intent.min_bedrooms,
            'semantic_query': intent.semantic_query,
        },
        'results': top_results,
        'explanation': explanation,
        'total_filtered': len(rows),
        'total_scored': len(scored_results)
    }


def generate_property_explanation(query: str, property_data: Dict[str, Any]) -> str:
    """Generate an explanation of why this property matches the query using LangChain."""
    
    if not LANGCHAIN_AVAILABLE or not os.environ.get('OPENAI_API_KEY'):
        return ""
    
    try:
        llm = ChatOpenAI(
            model=os.environ.get('OPENAI_CHAT_MODEL', 'gpt-4o-mini'),
            temperature=0.3,
            api_key=os.environ.get('OPENAI_API_KEY')
        )
        
        prompt = ChatPromptTemplate.from_messages([
            ("system", "You are a helpful real estate assistant. Given a user's search query and a property, explain in 1-2 sentences why this property might be a good match. Be concise and highlight the key matching aspects."),
            ("human", """Query: {query}

Property: {property_code}
Location: {location}
Price: {price} Cr
Overview: {overview}
Features: {features}

Why is this a good match?""")
        ])
        
        chain = prompt | llm
        
        result = chain.invoke({
            "query": query,
            "property_code": property_data.get('property_code', 'Unknown'),
            "location": property_data.get('location', 'Not specified'),
            "price": property_data.get('price', 'Not specified'),
            "overview": (property_data.get('overview') or '')[:500],
            "features": property_data.get('feature_summary') or property_data.get('amenities') or 'Not specified'
        })
        
        return result.content
        
    except Exception as e:
        logger.error(f"Explanation generation failed: {e}")
        return ""
