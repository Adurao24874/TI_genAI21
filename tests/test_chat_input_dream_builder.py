import re


def test_split_send_markup_exists():
    html = open('public/ai_property_chatbot.html', 'r', encoding='utf-8').read()

    # Dream toggle button present inside chat input
    assert re.search(r"id=[\'\"]dreamInputBtn[\'\"]", html), 'dreamInputBtn not found in HTML'

    # Dream toggle wired to openDreamBuilder
    assert re.search(r"id=[\'\"]dreamInputBtn[\'\"].*openDreamBuilder\(\)", html), 'dreamInputBtn not wired to openDreamBuilder()'

    # Send button still present and wired to sendMessage
    assert re.search(r"id=[\'\"]sendBtn[\'\"].*sendMessage\(\)", html), 'sendBtn missing or not wired to sendMessage()'

    # Split-send group exists
    assert re.search(r"class=[\'\"]split-send[\'\"]", html), 'split-send group not present in markup'