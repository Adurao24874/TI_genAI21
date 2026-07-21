from services.embedding_service import parse_query, ParseRequest


def test_parse_query_features():
    req = ParseRequest(text='modern kitchen with granite countertops and a swimming pool')
    parsed = parse_query(req)
    feats = parsed.tokens.get('features', [])
    assert 'modern kitchen' in feats or 'modern' in feats
    assert 'granite' in feats or 'granite countertops' in feats
    assert 'swimming pool' in feats or 'pool' in feats


def test_parse_query_more_features():
    req = ParseRequest(text='Gated community with white cabinets, sea view and a modular kitchen')
    parsed = parse_query(req)
    feats = parsed.tokens.get('features', [])
    # check several expected features
    assert any(x in feats for x in ('gated community', 'gated'))
    assert any(x in feats for x in ('white cabinets', 'white'))
    assert any(x in feats for x in ('sea view', 'lake view', 'sea'))
    assert any(x in feats for x in ('modular kitchen', 'kitchen', 'modern kitchen'))
