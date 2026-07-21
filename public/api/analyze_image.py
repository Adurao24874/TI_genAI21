#!/usr/bin/env python3
"""
Image Analysis Microservice (Gemini-only structured analysis)

This microservice performs structured feature-summary analysis of property images using
Google's Gemini (Generative Language) API. It ONLY supports the structured analysis
workflow and requires a server-side Gemini image API key (GEMINI_API_KEY_IMG or
GEMINI_API_KEY).

Called by PHP via command line: python analyze_image.py /path/to/image.jpg property_id [action]
Outputs JSON analysis results to stdout
"""

import sys
import os
import json
import base64
from PIL import Image
import time
import hashlib

import re
import requests


# Load credentials from credentials.env if needed
def load_credentials():
    try:
        from dotenv import load_dotenv
        # Try standard .env first (suppress parse warnings to avoid stdout/stderr contamination)
        try:
            import io, contextlib
            with contextlib.redirect_stderr(io.StringIO()):
                load_dotenv()
        except Exception:
            # Fallback to normal call if redirect fails
            load_dotenv()

        # Try project root credentials.env, also suppressing parse warnings
        cred_path = os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(__file__))), 'credentials.env')
        if os.path.isfile(cred_path):
            try:
                import io, contextlib
                with contextlib.redirect_stderr(io.StringIO()):
                    load_dotenv(cred_path, override=False)
            except Exception:
                load_dotenv(cred_path, override=False)
    except ImportError:
        cred_path = os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(__file__))), 'credentials.env')
        # If python-dotenv not available, fall back to manual parsing below

    # Ensure we always do a simple manual parse of credentials.env as a fallback
    try:
        cred_path
    except NameError:
        cred_path = os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(__file__))), 'credentials.env')

    if os.path.isfile(cred_path):
        with open(cred_path, 'r') as f:
            for line_no, line in enumerate(f, start=1):
                raw = line.rstrip('\n')
                line = raw.strip()
                if line and not line.startswith('#') and '=' in line:
                    key, value = line.split('=', 1)
                    key = key.strip()
                    value = value.strip().strip('"\'')
                    # Only set in environment if not already present
                    if key and not os.environ.get(key):
                        os.environ[key] = value
                    # Debugging: log masked presence for the Gemini image key only (only when DEBUG_LOAD_CREDENTIALS enabled)
                    if key in ('GEMINI_API_KEY','GEMINI_API_KEY_IMG'):
                        present = bool(os.environ.get(key))
                        if os.environ.get('DEBUG_LOAD_CREDENTIALS','').lower() in ('1','true','yes'):
                            # Only log presence to stderr (avoid leaking masked secrets into stdout)
                            print(f"[load_credentials] line {line_no}: key={key} present={present}", file=sys.stderr)





def extract_searchable_keywords(analysis_result):
    """Extract and format keywords for embedding generation"""
    if 'structured' not in analysis_result:
        return ""
    
    structured = analysis_result['structured']
    keywords = []
    
    # Room type with style
    room_type = structured.get('room_type', '')
    if room_type:
        keywords.append(room_type.replace('_', ' '))
    
    # Design style and condition
    style_design = structured.get('style_design', {})
    if isinstance(style_design, dict):
        design_style = style_design.get('design_style', '')
        if design_style:
            keywords.append(design_style)
        color_scheme = style_design.get('color_scheme', '')
        if color_scheme:
            keywords.append(color_scheme + " color scheme")
    
    # Property features (most important for search)
    property_features = structured.get('property_features', [])
    if isinstance(property_features, list):
        keywords.extend(property_features)
    
    # Materials and finishes
    materials = structured.get('materials_finishes', {})
    if isinstance(materials, dict):
        for material_type, material_value in materials.items():
            if material_value and material_value.strip():
                keywords.append(f"{material_value} {material_type}")
    
    # Objects detected (furniture, fixtures)
    objects = structured.get('objects_detected', [])
    if isinstance(objects, list):
        keywords.extend(objects)
    
    # Appliances and fixtures
    appliances = structured.get('appliances_fixtures', [])
    if isinstance(appliances, list):
        keywords.extend(appliances)
    
    # Architectural features
    arch_features = structured.get('architectural_features', [])
    if isinstance(arch_features, list):
        keywords.extend(arch_features)
    
    # Amenities
    amenities = structured.get('amenities', [])
    if isinstance(amenities, list):
        keywords.extend(amenities)
    
    # Condition and quality indicators
    condition = structured.get('condition_assessment', {})
    if isinstance(condition, dict):
        overall_condition = condition.get('overall_condition', '')
        if overall_condition:
            keywords.append(overall_condition + " condition")
        maintenance = condition.get('maintenance_level', '')
        if maintenance:
            keywords.append(maintenance + " maintenance")
    
    # Value indicators
    value_indicators = structured.get('value_indicators', [])
    if isinstance(value_indicators, list):
        keywords.extend(value_indicators)
    
    # Size and layout
    size_layout = structured.get('size_layout', {})
    if isinstance(size_layout, dict):
        size = size_layout.get('perceived_size', '')
        if size:
            keywords.append(size + " size")
        layout = size_layout.get('layout_efficiency', '')
        if layout:
            keywords.append(layout + " layout")
    
    # Nature and surroundings
    nature = structured.get('nature_greenery_animals', [])
    if isinstance(nature, list):
        keywords.extend(nature)
    
    views = structured.get('views_surroundings', [])
    if isinstance(views, list):
        keywords.extend(views)
    
    # Clean and filter keywords
    clean_keywords = []
    for keyword in keywords:
        if isinstance(keyword, str) and keyword.strip():
            clean_keyword = keyword.strip().lower()
            # Filter out very generic terms
            if clean_keyword not in ['', 'unknown', 'none', 'n/a', 'not specified']:
                clean_keywords.append(clean_keyword)
    
    # Remove duplicates while preserving order
    unique_keywords = []
    seen = set()
    for keyword in clean_keywords:
        if keyword not in seen:
            unique_keywords.append(keyword)
            seen.add(keyword)
    
    # Create searchable text
    searchable_text = ", ".join(unique_keywords[:30])  # Limit to 30 most relevant keywords
    
    return searchable_text

def get_cache_file_path(image_path, analysis_type, detail='full'):
    """Generate cache file path based on image and analysis type"""
    script_dir = os.path.dirname(os.path.abspath(__file__))
    cache_dir = os.path.join(script_dir, 'cache')
    if not os.path.exists(cache_dir):
        os.makedirs(cache_dir)
    
    # Create hash from image path and modification time
    image_stat = os.stat(image_path)
    cache_key = f"{image_path}_{image_stat.st_mtime}_{analysis_type}_{detail}"
    cache_hash = hashlib.md5(cache_key.encode()).hexdigest()
    return os.path.join(cache_dir, f"{cache_hash}.json")

def get_cached_result(image_path, analysis_type, detail='full'):
    """Get cached analysis result if it exists and is fresh (within 1 hour)"""
    try:
        cache_file = get_cache_file_path(image_path, analysis_type, detail)
        if os.path.exists(cache_file):
            cache_age = time.time() - os.path.getmtime(cache_file)
            if cache_age < 3600:  # 1 hour cache
                with open(cache_file, 'r') as f:
                    return json.load(f)
    except:
        pass
    return None

def save_cached_result(image_path, analysis_type, result, detail='full'):
    """Save analysis result to cache"""
    try:
        cache_file = get_cache_file_path(image_path, analysis_type, detail)
        with open(cache_file, 'w') as f:
            json.dump(result, f)
    except:
        pass

def extract_first_json_block(text):
    """Extract first {...} JSON object from text"""
    start = text.find('{')
    if start == -1:
        return None
    depth = 0
    for i in range(start, len(text)):
        if text[i] == '{':
            depth += 1
        elif text[i] == '}':
            depth -= 1
            if depth == 0:
                return text[start:i+1]
    return None

def clean_json_response(response_text):
    """Clean and extract JSON from GPT response"""
    response_text = response_text.strip()
    
    # Remove markdown code block markers if present
    if response_text.startswith('```json'):
        response_text = response_text[7:]
    elif response_text.startswith('```'):
        response_text = response_text[3:]
    if response_text.endswith('```'):
        response_text = response_text[:-3]
    
    response_text = response_text.strip()
    
    # Try to extract first JSON block if there are multiple objects
    json_block = extract_first_json_block(response_text)
    if json_block:
        return json_block
    
    return response_text

def analyze_structured_with_gpt4(image_path):
    """Analyze image with GPT-4o vision - structured analysis.

    If `GEMINI_API_KEY` (and `USE_GEMINI`) are present, prefer Gemini via REST; otherwise use the OpenAI Python client passed as `client`.
    """
    # Read image and prepare base64 blob
    with open(image_path, "rb") as image_file:
        image_data = base64.b64encode(image_file.read()).decode('utf-8')
    
    # Detect image format
    _, ext = os.path.splitext(image_path.lower())
    if ext in ['.jpg', '.jpeg']:
        image_format = 'jpeg'
    elif ext == '.png':
        image_format = 'png'
    elif ext == '.webp':
        image_format = 'webp'
    else:
        image_format = 'jpeg'

    prompt = """
    You are a professional real estate appraiser. Analyze this property image and produce a plain, human-readable feature summary block only.

    Output MUST be plain text (no JSON, no markdown fences, no extra commentary). Use the exact text-based format below. If you cannot determine a field, leave it blank or show an empty section.

    Format (example):

    ROOM TYPE: exterior

    FEATURES DETECTED:
    - Modern architectural style with large windows
    - Spacious driveway with parking for multiple vehicles
    - Balcony and spiral staircase

    OBJECTS/FURNITURE:
    - (list any visible objects; if none, leave blank)

    MATERIALS:
    - Flooring: concrete / paving stones
    - Walls: painted plaster
    - Countertops: 
    - Cabinetry: 

    CONDITION: excellent
    QUALITY: mid-range
    LIGHTING: natural
    SIZE: large

    NOTABLE DETAILS:
    - Surrounded by palm trees
    - Urban surroundings

    VIEWS / SURROUNDINGS:
    - Open green space / streetscape

    NATURE / ANIMALS:
    - 

    Return only the block above following the headings and simple bullets.
    """

    # For structured image analysis, prefer a dedicated Gemini image key if provided.
    # Use GEMINI_API_KEY_IMG (or GEMINI_API_KEY_2 / GEMINI_IMAGE_API_KEY) **only** for structured analysis.
    gemini_img_key = os.getenv('GEMINI_API_KEY_IMG') or os.getenv('GEMINI_API_KEY_2') or os.getenv('GEMINI_IMAGE_API_KEY')
    use_gemini_flag = os.getenv('USE_GEMINI')
    if gemini_img_key and (use_gemini_flag is None or use_gemini_flag == '' or str(use_gemini_flag) == '1' or str(use_gemini_flag).lower() == 'true'):
        # Prefer an image-specific model override if provided; default to the full 2.5 flash model
        gemini_model = os.getenv('GEMINI_MODEL_IMG') or os.getenv('GEMINI_MODEL') or 'gemini-2.5-flash'
        # Optionally log the model when debug is enabled
        if os.getenv('DEBUG_LOAD_CREDENTIALS','').lower() in ('1','true','yes'):
            print(f"[analyze_structured] using Gemini model: {gemini_model}", file=sys.stderr)

        # First attempt: use the official Google GenAI SDK (supports multimodal image parts reliably)
        try:
            from google import genai
            try:
                if hasattr(genai, 'configure'):
                    genai.configure(api_key=gemini_img_key)
            except Exception:
                pass
            try:
                client = genai.Client()
                sdk_contents = [{"parts": [{"text": prompt}, {"image": {"image_bytes": image_data, "mime_type": f"image/{image_format}"}}]}]
                sdk_resp = client.models.generate_content(model=gemini_model, contents=sdk_contents)
                # Extract possible text output
                if hasattr(sdk_resp, 'text') and sdk_resp.text:
                    return sdk_resp.text.strip() if isinstance(sdk_resp.text, str) else str(sdk_resp.text)
                # Try other response shapes
                if hasattr(sdk_resp, 'response') and isinstance(sdk_resp.response, dict):
                    try:
                        return json.dumps(sdk_resp.response, ensure_ascii=False)
                    except Exception:
                        return str(sdk_resp.response)
                if hasattr(sdk_resp, 'outputs'):
                    try:
                        return json.dumps(sdk_resp.outputs, ensure_ascii=False)
                    except Exception:
                        return str(sdk_resp.outputs)
            except Exception as sdk_exc:
                if os.getenv('DEBUG_LOAD_CREDENTIALS','').lower() in ('1','true','yes'):
                    print(f"[analyze_structured] GenAI SDK call failed: {sdk_exc}", file=sys.stderr)
        except Exception:
            # SDK not available; will fall back to REST below
            pass

        # SDK didn't produce usable output; fall back to REST endpoint
        url = f"https://generativelanguage.googleapis.com/v1beta/models/{gemini_model}:generateContent?key={gemini_img_key}"
        # Try common payload shape first (text + data URI image), then fall back to a bytes payload if the model rejects image_url
        payload_try_1 = {
            "contents": [
                {"parts": [
                    {"text": prompt},
                    {"image_url": {"url": f"data:image/{image_format};base64,{image_data}"}}
                ]}
            ]
        }
        payload_try_2 = {
            "contents": [
                {"parts": [
                    {"text": prompt},
                    {"image": {"image_bytes": image_data, "mime_type": f"image/{image_format}"}}
                ]}
            ]
        }
        headers = {'Content-Type': 'application/json'}
        try:
            # First attempt
            resp = requests.post(url, headers=headers, json=payload_try_1, timeout=30)

            # If the API rejects 'image_url', try alternate payload with image bytes
            if resp.status_code != 200:
                try:
                    body = resp.json()
                except Exception:
                    body = {'raw_text': resp.text}

                # Inspect for a specific unknown-field error mentioning image_url
                error_msg = ''
                if isinstance(body, dict):
                    # Look into nested error structures
                    if body.get('error') and isinstance(body['error'], dict):
                        error_msg = body['error'].get('message','')
                        # Also check details for BadRequest violations
                        details = body['error'].get('details', [])
                        for d in details:
                            if isinstance(d, dict) and 'fieldViolations' in d:
                                for fv in d.get('fieldViolations', []):
                                    if fv.get('field','') and 'image_url' in fv.get('field',''):
                                        error_msg = fv.get('description','') or error_msg

                if resp.status_code == 400 and ('image_url' in str(error_msg) or 'image_url' in resp.text):
                    # Try second payload form
                    try:
                        resp2 = requests.post(url, headers=headers, json=payload_try_2, timeout=30)
                        if resp2.status_code == 200:
                            resp = resp2
                        else:
                            # Use the second response body for error reporting
                            try:
                                body2 = resp2.json()
                            except Exception:
                                body2 = {'raw_text': resp2.text}
                            err_payload = {
                                'error': 'gemini_api_error',
                                'status_code': resp2.status_code,
                                'body': body2
                            }
                            return json.dumps(err_payload, ensure_ascii=False)
                    except Exception as e2:
                        return json.dumps({'error':'exception','detail': str(e2)})
                else:
                    err_payload = {
                        'error': 'gemini_api_error',
                        'status_code': resp.status_code,
                        'body': body
                    }
                    return json.dumps(err_payload, ensure_ascii=False)

            try:
                body = resp.json()
            except Exception:
                body = {'raw_text': resp.text}

            # Attempt to extract a plain text response from common Gemini response shapes
            # Inspect candidates > content > text, or return body as text fallback
            text_out = None
            if isinstance(body, dict):
                # v1beta typical structure: 'candidates' or 'output' or top-level 'candidates'
                if 'candidates' in body and isinstance(body['candidates'], list) and len(body['candidates'])>0:
                    c = body['candidates'][0]
                    # The candidate may have 'content' as list of parts
                    if isinstance(c.get('content'), list):
                        # Find first text part
                        for part in c['content']:
                            if isinstance(part, dict) and part.get('text'):
                                text_out = part.get('text')
                                break
                        if not text_out and isinstance(c['content'][0], dict) and c['content'][0].get('text'):
                            text_out = c['content'][0].get('text')
                    # fallback to 'output' or 'text'
                    if not text_out and c.get('text'):
                        text_out = c.get('text')
                # Some variants: top-level 'output' -> 'content'
                if not text_out and isinstance(body.get('output'), dict):
                    for part in (body['output'].get('content') or []):
                        if isinstance(part, dict) and part.get('text'):
                            text_out = part.get('text'); break
            if not text_out:
                # Fallback: if body has top-level 'candidates' text, else use raw text
                text_out = body.get('text') if isinstance(body, dict) and body.get('text') else (body.get('raw_text') if isinstance(body, dict) and body.get('raw_text') else (resp.text if resp is not None else ''))

            response_text = text_out.strip() if isinstance(text_out, str) else str(text_out)
            return response_text
        except Exception as e:
            # Return structured error as JSON string instead of raising so PHP can parse it
            return json.dumps({'error':'exception','detail': str(e)})

    # If Gemini image key wasn't provided, return an explicit error (no OpenAI fallback)
    return json.dumps({'error':'no_gemini_image_key','detail':'GEMINI_API_KEY_IMG (or GEMINI_API_KEY_2/GEMINI_IMAGE_API_KEY) not set in environment'})



def call_gemini_text(prompt, model, gemini_key=None, timeout=30):
    """Call Gemini with a text-only prompt (use SDK if available, else REST)"""
    gemini_key = gemini_key or os.getenv('GEMINI_API_KEY') or os.getenv('GEMINI_API_KEY_IMG')
    if not gemini_key:
        return {'error': 'no_gemini_key', 'detail': 'GEMINI_API_KEY not configured'}

    # Try SDK first
    try:
        from google import genai
        try:
            if hasattr(genai, 'configure'):
                genai.configure(api_key=gemini_key)
        except Exception:
            pass
        client = genai.Client()
        contents = [{"parts": [{"text": prompt}]}]
        resp = client.models.generate_content(model=model, contents=contents)
        if hasattr(resp, 'text') and resp.text:
            return {'status': 'success', 'text': resp.text}
        # Try other shapes
        if hasattr(resp, 'response'):
            return {'status': 'success', 'text': json.dumps(resp.response, ensure_ascii=False)}
        return {'status': 'success', 'text': str(resp)}
    except Exception as e:
        # Fall back to REST
        try:
            url = f"https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent?key={gemini_key}"
            payload = {"contents": [{"parts": [{"text": prompt}]}]}
            headers = {'Content-Type': 'application/json'}
            r = requests.post(url, headers=headers, json=payload, timeout=timeout)
            if r.status_code != 200:
                try:
                    b = r.json()
                except Exception:
                    b = {'raw_text': r.text}
                return {'error': 'gemini_api_error', 'status_code': r.status_code, 'body': b}
            try:
                b = r.json()
            except Exception:
                b = {'raw_text': r.text}
            # Extract text
            text_out = None
            if isinstance(b, dict) and 'candidates' in b and isinstance(b['candidates'], list) and len(b['candidates'])>0:
                c = b['candidates'][0]
                if isinstance(c.get('content'), list):
                    for part in c['content']:
                        if isinstance(part, dict) and part.get('text'):
                            text_out = part.get('text'); break
                if not text_out and c.get('text'):
                    text_out = c.get('text')
            if not text_out:
                text_out = b.get('text') if isinstance(b, dict) and b.get('text') else (b.get('raw_text') if isinstance(b, dict) and b.get('raw_text') else r.text)
            return {'status': 'success', 'text': text_out}
        except Exception as e2:
            return {'error': 'exception', 'detail': str(e2)}


def analyze_with_vision(image_path, max_labels=10):
    """Call Google Vision REST API to extract labels, object localization, text, colors and safe search.

    Uses only GOOGLE_API_KEY (required). This avoids attempting to reuse unrelated GEMINI keys.
    """
    # Use GEMINI_API_KEY (or GEMINI_API_KEY_IMG) for Vision calls as requested
    api_key = os.getenv('GEMINI_API_KEY') or os.getenv('GEMINI_API_KEY_IMG')

    # Detect source for lightweight debug logging (do NOT log the key itself)
    api_key_source = None
    if os.getenv('GEMINI_API_KEY'):
        api_key_source = 'GEMINI_API_KEY'
    elif os.getenv('GEMINI_API_KEY_IMG'):
        api_key_source = 'GEMINI_API_KEY_IMG'
    if not api_key:
        # Try to read credentials.env directly as a last-resort fallback
        try:
            cred_path = os.path.join(os.path.dirname(os.path.dirname(__file__)), '..', 'credentials.env')
            cred_path = os.path.abspath(cred_path)
            if os.path.isfile(cred_path):
                with open(cred_path, 'r', encoding='utf-8') as cf:
                    for line in cf:
                        ln = line.strip()
                        if not ln or ln.startswith('#') or '=' not in ln:
                            continue
                        k, v = map(str.strip, ln.split('=', 1))
                        v = v.strip('"\'')
                        if k == 'GEMINI_API_KEY' and v:
                            api_key = v
                            api_key_source = 'credentials.env:GEMINI_API_KEY'
                            break
        except Exception:
            pass

    if not api_key:
            # Log missing key to debug file for easier diagnosis
            try:
                with open(os.path.join(os.path.dirname(os.path.dirname(__file__)), 'debug_api_calls.log'), 'a', encoding='utf-8') as df:
                    df.write(json.dumps({'time': time.time(), 'type': 'vision_no_key', 'api_key_source_guess': api_key_source}, ensure_ascii=False) + "\n")
            except Exception:
                pass
            return {'error': 'no_google_vision_key', 'detail': 'Set GEMINI_API_KEY in credentials.env'}
    if os.getenv('DEBUG_LOAD_CREDENTIALS','').lower() in ('1','true','yes'):
        print(f"[analyze_with_vision] using vision key source: {api_key_source}", file=sys.stderr)
        # Also print whether these specific env vars are present (boolean)
        print(f"[analyze_with_vision] GEMINI_API_KEY present: {bool(os.getenv('GEMINI_API_KEY'))}", file=sys.stderr)
        print(f"[analyze_with_vision] GEMINI_API_KEY_IMG present: {bool(os.getenv('GEMINI_API_KEY_IMG'))}", file=sys.stderr)
        print(f"[analyze_with_vision] GOOGLE_API_KEY present: {bool(os.getenv('GOOGLE_API_KEY'))}", file=sys.stderr)
        print(f"[analyze_with_vision] GOOGLE_VISION_KEY present: {bool(os.getenv('GOOGLE_VISION_KEY'))}", file=sys.stderr)

    with open(image_path, 'rb') as f:
        b = base64.b64encode(f.read()).decode('utf-8')

    url = f"https://vision.googleapis.com/v1/images:annotate?key={api_key}"
    payload = {
        "requests": [
            {
                "image": {"content": b},
                "features": [
                    {"type": "LABEL_DETECTION", "maxResults": max_labels},
                    {"type": "OBJECT_LOCALIZATION", "maxResults": max_labels},
                    {"type": "TEXT_DETECTION", "maxResults": 5},
                    {"type": "IMAGE_PROPERTIES", "maxResults": 5},
                    {"type": "SAFE_SEARCH_DETECTION", "maxResults": 5}
                ]
            }
        ]
    }
    try:
        r = requests.post(url, json=payload, timeout=20)
        if r.status_code != 200:
            # Log debug info for failed Vision calls (do not include keys)
            try:
                body = r.json()
            except Exception:
                body = {'raw_text': r.text}
            # Detect expired API key and return explicit error
            expired = False
            try:
                if isinstance(body, dict) and 'error' in body and isinstance(body['error'], dict):
                    msg = body['error'].get('message','') or ''
                    details = body['error'].get('details', [])
                    if 'API key expired' in str(msg) or any((isinstance(d, dict) and d.get('reason','') == 'API_KEY_INVALID') for d in details):
                        expired = True
            except Exception:
                expired = False
            try:
                with open(os.path.join(os.path.dirname(os.path.dirname(__file__)), 'debug_api_calls.log'), 'a', encoding='utf-8') as df:
                    df.write(json.dumps({'time': time.time(), 'type': 'vision_error', 'status_code': r.status_code, 'body_preview': body if isinstance(body, dict) else str(body) }, ensure_ascii=False) + "\n")
            except Exception:
                pass
            if expired:
                return {'error': 'vision_api_key_expired', 'status_code': r.status_code, 'body': body}
            return {'error': 'vision_api_error', 'status_code': r.status_code, 'body': body}
        data = r.json()
    except Exception as e:
        return {'error': 'exception', 'detail': str(e)}

    res = data.get('responses',[{}])[0]
    out = {'labels': [], 'objects': [], 'text': '', 'colors': [], 'safe_search': {}}

    for lab in res.get('labelAnnotations', []):
        out['labels'].append({'description': lab.get('description'), 'score': lab.get('score')})

    for obj in res.get('localizedObjectAnnotations', []):
        out['objects'].append({'name': obj.get('name'), 'score': obj.get('score')})

    if 'textAnnotations' in res and isinstance(res.get('textAnnotations'), list) and len(res.get('textAnnotations'))>0:
        out['text'] = res['textAnnotations'][0].get('description','')

    props = res.get('imagePropertiesAnnotation', {})
    if 'dominantColors' in props and 'colors' in props['dominantColors']:
        for c in props['dominantColors']['colors'][:5]:
            color = c.get('color',{})
            out['colors'].append({'rgb': (color.get('red'), color.get('green'), color.get('blue')), 'score': c.get('score')})

    if 'safeSearchAnnotation' in res:
        out['safe_search'] = res.get('safeSearchAnnotation')

    return out


def build_prompt_from_vision(vision_out):
    parts = []
    if not vision_out:
        return ''
    if 'labels' in vision_out and vision_out['labels']:
        labs = ', '.join([l['description'] for l in vision_out['labels'][:10] if l.get('description')])
        parts.append(f"Labels: {labs}")
    if 'objects' in vision_out and vision_out['objects']:
        objs = ', '.join([o['name'] for o in vision_out['objects'][:10] if o.get('name')])
        parts.append(f"Objects: {objs}")
    if 'text' in vision_out and vision_out['text']:
        parts.append(f"Detected text: {vision_out['text']}")
    if 'colors' in vision_out and vision_out['colors']:
        cols = ', '.join([f"rgb{tuple(c['rgb'])}" for c in vision_out['colors'][:5] if c.get('rgb')])
        parts.append(f"Dominant colors: {cols}")
    if 'safe_search' in vision_out and vision_out['safe_search']:
        ss = vision_out['safe_search']
        parts.append(f"SafeSearch - adult: {ss.get('adult')}, violence: {ss.get('violence')}, racy: {ss.get('racy')}")

    return "\n".join(parts)


def analyze_structured(image_path):
    """Structured analysis wrapper that uses Google Vision to describe the image and then
    asks Gemini (text-only) to produce the final structured feature summary.

    This intentionally does NOT attempt direct multimodal Gemini image uploads — Vision
    is used as the canonical image-to-text extractor for reliability.
    """
    try:
        # Ensure credentials are loaded (supports cases where analyze_structured is called directly)
        try:
            load_credentials()
        except Exception:
            pass

        # Ensure Vision key exists (use only GOOGLE_API_KEY)
        vision_key = os.getenv('GOOGLE_API_KEY')
        # Detect which key we will use for lightweight debug logging
        vision_key_source = 'GOOGLE_API_KEY' if os.getenv('GOOGLE_API_KEY') else None

        if os.getenv('DEBUG_LOAD_CREDENTIALS','').lower() in ('1','true','yes'):
            print(f"[analyze_structured] vision_key_source: {vision_key_source}", file=sys.stderr)

        # Run Google Vision analysis (analyze_with_vision will select the specific key or return an error)
        vision_out = analyze_with_vision(image_path)
        if isinstance(vision_out, dict) and vision_out.get('error'):
            return {'status': 'error', 'error': 'vision_failed', 'detail': vision_out}

        # Build a concise prompt from Vision findings
        prompt_body = build_prompt_from_vision(vision_out)
        prompt = (
            "You are a professional real estate appraiser. Using the image analysis below, produce a plain, human-readable feature summary block. "
            "Output MUST follow the exact headings and format and return only the block with no extra commentary.\n\n"
            + prompt_body + "\n\n"
            "Follow headings exactly: ROOM TYPE, FEATURES DETECTED, OBJECTS/FURNITURE, MATERIALS, CONDITION, QUALITY, LIGHTING, SIZE, NOTABLE DETAILS, VIEWS / SURROUNDINGS, NATURE / ANIMALS"
        )

        # Call Gemini text-only to synthesize the structured block
        gem_key = os.getenv('GEMINI_API_KEY') or os.getenv('GEMINI_API_KEY_IMG')
        gem_res = call_gemini_text(prompt, model=(os.getenv('GEMINI_MODEL') or 'gemini-2.5-flash'), gemini_key=gem_key)

        # Optional logging for debug (masked)
        try:
            entry = {
                'time': time.time(),
                'type': 'vision_to_gemini',
                'vision_preview': {
                    'labels': [l.get('description') for l in (vision_out.get('labels') or [])[:8]],
                    'objects': [o.get('name') for o in (vision_out.get('objects') or [])[:8]]
                },
                'gemini_result_preview': (gem_res.get('text')[:400] if isinstance(gem_res, dict) and gem_res.get('text') else str(gem_res))
            }
            with open(os.path.join(os.path.dirname(os.path.dirname(__file__)), 'debug_api_calls.log'), 'a', encoding='utf-8') as df:
                df.write(json.dumps(entry, ensure_ascii=False) + "\n")
        except Exception:
            pass

        if isinstance(gem_res, dict) and gem_res.get('status') == 'success':
            plain = gem_res.get('text','')
            return {
                'status': 'success',
                'structured': {},
                'embedding': None,
                'searchable_keywords': plain,
                'raw_analysis': plain,
                'model': os.getenv('GEMINI_MODEL') or 'gemini-2.5-flash',
                'type': 'structured',
                'feature_summary': plain
            }
        else:
            return {'status': 'error', 'error': 'gemini_text_failed', 'detail': gem_res}

    except Exception as e:
        return {
            'status': 'error',
            'error': str(e),
            'structured': {},
            'raw_analysis': f"Exception: {str(e)}",
            'embedding': None,
            'model': 'gemini-2.5-flash',
            'type': 'structured'
        }
def main():
    if len(sys.argv) < 3:
        print(json.dumps({
            'status': 'error', 
            'error': 'Usage: python analyze_image.py <image_path> <property_id> [action]'
        }))
        sys.exit(1)
    
    image_path = sys.argv[1]
    property_id = sys.argv[2]
    action = sys.argv[3] if len(sys.argv) > 3 else 'structured'
    # Optional flag to force JSON output: pass '--json' or '--emit-json' anywhere in argv
    emit_json = any(a in ('--json','--emit-json') for a in sys.argv[3:])
    # Optional detail flag: --detail=short|full
    DEFAULT_DETAIL = 'full'
    for a in sys.argv[3:]:
        if a.startswith('--detail='):
            DEFAULT_DETAIL = a.split('=',1)[1]

    # Optional debug flag: --debug
    DEBUG_MODE = any(a == '--debug' for a in sys.argv[3:])
    if DEBUG_MODE:
        # Enable existing credential debug prints
        os.environ['DEBUG_LOAD_CREDENTIALS'] = '1'

    # If debugging, prefer JSON output so callers get structured error details
    emit_json = emit_json or DEBUG_MODE

    # Make DEFAULT_DETAIL available globally for helper functions
    globals()['DEFAULT_DETAIL'] = DEFAULT_DETAIL
    
    # Validate inputs
    if not os.path.isfile(image_path):
        print(json.dumps({'status': 'error', 'error': f'Image file not found: {image_path}'}))
        sys.exit(1)
    
    try:
        property_id = int(property_id)
    except ValueError:
        print(json.dumps({'status': 'error', 'error': 'Invalid property_id, must be integer'}))
        sys.exit(1)
    
    # Load credentials and ensure Gemini image key is present (Gemini-only operation)
    load_credentials()
    gemini_img_key = os.getenv('GEMINI_API_KEY_IMG') or os.getenv('GEMINI_API_KEY_2') or os.getenv('GEMINI_IMAGE_API_KEY') or os.getenv('GEMINI_API_KEY')
    # If debug mode is enabled, print the presence of keys for troubleshooting
    if os.environ.get('DEBUG_LOAD_CREDENTIALS','').lower() in ('1','true','yes'):
        print(f"[main] GEMINI_API_KEY present: {bool(os.getenv('GEMINI_API_KEY'))}", file=sys.stderr)
        print(f"[main] GEMINI_API_KEY_IMG present: {bool(os.getenv('GEMINI_API_KEY_IMG'))}", file=sys.stderr)
        print(f"[main] GOOGLE_API_KEY present: {bool(os.getenv('GOOGLE_API_KEY'))}", file=sys.stderr)
        print(f"[main] GOOGLE_VISION_KEY present: {bool(os.getenv('GOOGLE_VISION_KEY'))}", file=sys.stderr)

    if not gemini_img_key:
        print(json.dumps({'status': 'error', 'error': 'GEMINI image API key not configured. Set GEMINI_API_KEY_IMG or GEMINI_API_KEY in credentials.env'}))
        sys.exit(1)

    # Only structured analysis supported
    if action != 'structured':
        print(json.dumps({'status': 'error', 'error': 'Only structured analysis is supported in this build'}))
        sys.exit(1)

    result = analyze_structured(image_path)
    
    # Add metadata
    result['property_id'] = property_id
    result['image_path'] = image_path
    result['action'] = action

    # Output plain human-readable feature summary only
    try:
        plain = None
        if action == 'structured':
            # prefer feature_summary produced by the model
            plain = result.get('feature_summary') if isinstance(result, dict) else None

        # If plain text not found, fall back to readable raw_analysis or error
        if not plain:
            if isinstance(result, dict) and result.get('raw_analysis'):
                # try to extract feature_summary from nested structured block
                if isinstance(result.get('structured'), dict) and result['structured'].get('feature_summary'):
                    plain = result['structured'].get('feature_summary')
                else:
                    plain = str(result.get('raw_analysis'))
            elif isinstance(result, dict) and result.get('error'):
                plain = 'ANALYSIS ERROR: ' + str(result.get('error'))
            else:
                plain = 'ANALYSIS: no plain summary available'

        # Ensure it's a string
        if plain is None:
            plain = ''

        # Normalize and format feature summary for readability
        def format_feature_summary(text):
            if not text:
                return ''
            s = str(text)
            # Replace literal \n sequences with actual newlines
            s = s.replace('\\n', '\n')
            # Normalize different newline styles
            s = s.replace('\r\n', '\n').replace('\r', '\n')
            # Trim surrounding whitespace
            s = s.strip()

            # Standardize section headers (case-insensitive)
            headers = [
                'ROOM TYPE', 'FEATURES DETECTED', 'OBJECTS/FURNITURE', 'OBJECTS / FURNITURE', 'OBJECTS',
                'AMENITIES', 'ARCHITECTURAL FEATURES', 'VALUE INDICATORS', 'VIEWS / SURROUNDINGS',
                'NATURE / GREENERY / ANIMALS', 'NOTABLE DETAILS', 'STYLE', 'WALLS', 'LIGHTING',
                'CONDITION', 'MAINTENANCE', 'ESTIMATED AGE', 'PERCEIVED SIZE', 'LAYOUT EFFICIENCY'
            ]

            # Ensure each header appears on its own line followed by its content
            for h in headers:
                # match header variants with optional colon and surrounding whitespace
                pattern = re.compile(r"(?im)\\b" + re.escape(h) + r"\\b\\s*:?")
                s = pattern.sub(h + ':', s)

            # Ensure bullet lines start with '- '
            lines = s.split('\n')
            new_lines = []
            for ln in lines:
                ln2 = ln.strip()
                if ln2 == '':
                    new_lines.append('')
                    continue
                # If looks like a bullet without dash, add dash
                if re.match(r'^[\u2022\*\-]?\s*\w', ln2) and not ln2.startswith('-') and ':' not in ln2:
                    # preserve existing header lines (with colon)
                    # but avoid turning single-word headers into bullets
                    if any(ln2.upper().startswith(h + ':') for h in headers):
                        new_lines.append(ln2)
                    else:
                        new_lines.append('- ' + ln2)
                else:
                    new_lines.append(ln2)

            # Collapse multiple blank lines to a single blank line
            out_lines = []
            prev_blank = False
            for ln in new_lines:
                if ln == '':
                    if not prev_blank:
                        out_lines.append('')
                    prev_blank = True
                else:
                    out_lines.append(ln)
                    prev_blank = False

            return '\n'.join(out_lines).strip()

        # If requested, emit full JSON (useful for callers that expect the
        # model's structured JSON object). Otherwise emit the human-readable
        # formatted summary (default for legacy PHP flow).
        if emit_json:
            # Serialize the full result dict as JSON (preserve unicode)
            try:
                sys.stdout.write(json.dumps(result, ensure_ascii=False))
            except Exception:
                # Fallback to plain formatted summary if serialization fails
                sys.stdout.write(format_feature_summary(plain))
        else:
            formatted = format_feature_summary(plain)
            sys.stdout.write(formatted)
    except Exception as e:
        sys.stdout.write('ANALYSIS ERROR: ' + str(e))

if __name__ == '__main__':
    main()
