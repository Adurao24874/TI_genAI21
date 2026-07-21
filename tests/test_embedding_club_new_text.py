from services.embedding_service import _build_embedding_club_new_text


def test_build_embedding_club_new_text_includes_property_fields():
    property_row = {
        'vLocation': 'Mumbai Bandra',
        'vLayout': '3 BHK',
        'vAmenities': 'Pool, gym, parking',
        'vOverview': 'Spacious sea view apartment with balcony',
        'vComplexName': 'Sea Breeze',
        'vTags': 'luxury, sea view',
        'iPriceListed': 3.5,
        'feature_summary': 'Sea-facing apartment with modern interiors',
    }
    psc_row = {
        'feature_summary': 'AI summary: dog friendly, bright living room',
        'vKeywordText': 'sofa living room pet friendly',
    }

    text = _build_embedding_club_new_text(property_row, psc_row)
    assert 'feature_summary:' in text
    assert 'location:' in text
    assert 'layout:' in text
    assert 'amenities:' in text
    assert 'overview:' in text
    assert 'listed_price_cr:' in text
