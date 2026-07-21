import re


def test_offer_search_not_shown_when_search_results_present():
    html = open('public/ai_property_chatbot.html', 'r', encoding='utf-8').read()

    # Ensure addOfferSearchMessage exists and its message was softened
    assert 'addOfferSearchMessage' in html
    assert "I couldn't complete that request right now" in html

    # Ensure fallback is only invoked in error catch paths (guard present)
    assert re.search(r"if \(!\(data \&\& Array\.isArray\(data\.search_results\) .*\) \{\s*addOfferSearchMessage\(propertyId\)\;\s*\}\s*else", html), 'fallback guard not present in main chat path'