# Natural Language Property Search System

## Overview
This system allows users to search for properties using natural language queries. It analyzes property features, images, and descriptions to find the best matches based on user intent.

## Files Created

### 1. API Endpoints
- **`api/property_search.php`** - Main search API with AI embeddings (advanced)
- **`api/property_search_simple.php`** - Text-based search API (simple, works without embeddings)
- **`api/property_search_test.php`** - Test endpoint to verify system setup

### 2. Web Interface
- **`property_search.html`** - Beautiful web interface for property search

## How to Use

### 1. Test the System
First, verify your system is working:
```
http://localhost/internship/pmg_crm_stage/public/api/property_search_test.php
```

This will show:
- Database connection status
- Number of properties with AI analysis data
- Sample property data
- Credentials status

### 2. Access the Web Interface
Open in your browser:
```
http://localhost/internship/pmg_crm_stage/public/property_search.html
```

### 3. Try Example Searches
Use natural language queries like:
- "modern kitchen with granite countertops"
- "spacious living room with fireplace"
- "luxury bathroom with marble tiles"
- "cozy bedroom with hardwood floors"
- "traditional farmhouse style home"
- "property with ocean view and pool"

### 4. Search Modes
- **Text-based Search**: Works immediately, searches through property features and descriptions
- **AI Embedding Search**: More advanced, requires OpenAI API to generate embeddings

## API Usage

### Direct API Calls

#### Simple Text Search
```bash
curl -X POST http://localhost/internship/pmg_crm_stage/public/api/property_search_simple.php \
  -H "Content-Type: application/json" \
  -d '{
    "query": "modern kitchen with granite countertops",
    "limit": 10,
    "min_score": 0.3
  }'
```

#### AI Embedding Search
```bash
curl -X POST http://localhost/internship/pmg_crm_stage/public/api/property_search.php \
  -H "Content-Type: application/json" \
  -d '{
    "query": "luxury home with pool and garden",
    "limit": 5,
    "min_score": 0.5
  }'
```

### Response Format
```json
{
  "status": "success",
  "query": "modern kitchen with granite countertops",
  "results_count": 3,
  "min_score": 0.3,
  "search_type": "text_based",
  "properties": [
    {
      "property_id": 123,
      "code": "PROP001",
      "location": "Downtown Area",
      "total_score": 0.85,
      "match_details": [
        "Contains: modern",
        "Contains: kitchen",
        "Contains: granite",
        "Room: kitchen",
        "Style: modern"
      ],
      "images": [
        {
          "pic_id": 456,
          "name": "kitchen_main.jpg",
          "file": "insp_prop123_12345_0.jpg",
          "score": 0.85
        }
      ]
    }
  ]
}
```

## Features

### Smart Keyword Extraction
The system automatically extracts relevant keywords from natural language:
- **Room Types**: kitchen, bedroom, bathroom, living room, etc.
- **Materials**: granite, marble, hardwood, tile, etc.
- **Styles**: modern, contemporary, traditional, farmhouse, etc.
- **Features**: pool, garden, fireplace, balcony, etc.
- **Conditions**: new, renovated, excellent, good, etc.
- **Locations**: beach, city, suburb, downtown, etc.

### Scoring System
Properties are scored based on:
1. **Keyword Matches**: Different weights for different categories
2. **Text Similarity**: Comprehensive text matching in feature summaries
3. **AI Embeddings**: Semantic similarity (when available)

### Match Explanations
The system provides explanations for why properties matched your query, helping users understand the relevance.

## Requirements

### Database Tables
- `property` table with active properties
- `inspection_pics` table with image analysis data
- `tImage_features` column containing JSON feature data

### For AI Embedding Search
- GitHub token for OpenAI API access
- Properties with `bImage_embedding` data

## Troubleshooting

### No Results Found
1. Check if properties have image analysis data
2. Lower the minimum score threshold
3. Try different keywords
4. Use the test endpoint to verify data availability

### API Errors
1. Check database connection
2. Verify credentials.env file
3. Ensure proper file permissions
4. Check error logs for detailed messages

## Integration

This search system can be integrated into:
- Property listing websites
- Real estate mobile apps
- CRM systems
- Property management platforms

The API is designed to be flexible and can be customized for different use cases and requirements.
