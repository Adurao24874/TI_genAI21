import re


def test_fallback_short_message_guard_present_in_php():
    php = open('public/api/chatbot_api.php', 'r', encoding='utf-8').read()
    # Ensure there is a guard that skips caching fallback for very short messages
    assert re.search(r"LLM_MIN_FALLBACK_CACHE_LENGTH|skipping fallback cache for short message", php), 'Fallback-cache guard not present in chatbot_api.php' 
