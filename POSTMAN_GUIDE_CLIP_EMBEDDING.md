# Postman Configuration Guide for CLIP Embedding Generation

## Complete Step-by-Step Instructions

### Method 1: JSON with Base64 Image (RECOMMENDED)

#### 1. Request Configuration
- **Method**: `POST`
- **URL**: `http://localhost/internship/pmg_crm_stage/public/api/image_ai.php?action=mobile_analyze`

#### 2. Headers Tab
Add the following header:
```
Content-Type: application/json
```

#### 3. Body Tab
- Select: **raw**
- Format dropdown: **JSON**

#### 4. Request Body JSON
```json
{
    "property_id": 3,
    "image_base64": "<YOUR_BASE64_IMAGE_HERE>",
    "filename": "test_image.jpg",
    "api_key": "local-test-key-12345"
}
```

#### 5. How to Get Base64 Image

**Option A - Using Online Tool:**
1. Go to: https://base64.guru/converter/encode/image
2. Upload your image
3. Copy the base64 string (just the encoded part, NOT the data:image/jpeg;base64, prefix)
4. Paste into the `image_base64` field

**Option B - Using PowerShell:**
```powershell
$imagePath = "C:\path\to\your\image.jpg"
$imageBytes = [System.IO.File]::ReadAllBytes($imagePath)
$base64 = [System.Convert]::ToBase64String($imageBytes)
$base64 | Set-Clipboard
Write-Output "Base64 copied to clipboard!"
```

**Option C - Using Python:**
```python
import base64

with open('path/to/image.jpg', 'rb') as img:
    base64_string = base64.b64encode(img.read()).decode('utf-8')
    print(base64_string)
```

#### 6. Complete Example Request Body
```json
{
    "property_id": 3,
    "image_base64": "/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL...",
    "filename": "test_property_image.jpg",
    "api_key": "local-test-key-12345"
}
```

---

### Method 2: Multipart Form Data

#### 1. Request Configuration
- **Method**: `POST`
- **URL**: `http://localhost/internship/pmg_crm_stage/public/api/image_ai.php?action=mobile_analyze`

#### 2. Headers Tab
**No need to add Content-Type** - Postman sets it automatically for multipart

#### 3. Body Tab
- Select: **form-data**

#### 4. Add Fields
| Key | Type | Value |
|-----|------|-------|
| `image` | File | [Select your image file] |
| `property_id` | Text | `3` |
| `api_key` | Text | `local-test-key-12345` |

#### 5. Selecting the Image File
1. Click on the dropdown next to the key name
2. Change from "Text" to "File"
3. Click "Select Files" button
4. Choose your image file

---

### Method 3: POST Form with Base64

#### 1. Request Configuration
- **Method**: `POST`
- **URL**: `http://localhost/internship/pmg_crm_stage/public/api/image_ai.php?action=mobile_analyze`

#### 2. Headers Tab
```
Content-Type: application/x-www-form-urlencoded
```

#### 3. Body Tab
- Select: **x-www-form-urlencoded**

#### 4. Add Key-Value Pairs
| Key | Value |
|-----|-------|
| `image_data` | `<base64_encoded_image>` |
| `property_id` | `3` |
| `filename` | `test_image.jpg` |
| `api_key` | `local-test-key-12345` |

---

## Expected Successful Response

```json
{
    "status": "success",
    "property_id": 3,
    "stored": [
        {
            "iPPicID": 125
        }
    ],
    "feature_summary": "",
    "stored_count": 1,
    "embeddings_generated": {
        "images": true
    }
}
```

---

## Common Mistakes & Solutions

### ❌ Mistake 1: Wrong JSON key name
**Wrong:**
```json
{
    "image": "<base64_here>"
}
```

**Correct:**
```json
{
    "image_base64": "<base64_here>"
}
```

### ❌ Mistake 2: Including data URI prefix
**Wrong:**
```json
{
    "image_base64": "data:image/jpeg;base64,/9j/4AAQSkZJRg..."
}
```

**Correct:**
```json
{
    "image_base64": "/9j/4AAQSkZJRg..."
}
```
*The API handles removing the data URI prefix, but it's better to send just the base64 string*

### ❌ Mistake 3: Wrong Content-Type header
For JSON method, must be:
```
Content-Type: application/json
```

### ❌ Mistake 4: Missing required fields
Both `property_id` and `image_base64` (or `image_data` or file upload) are required.

---

## Quick Test with Pre-Made Collection

### Import This Postman Collection

Save this as `test_embedding.postman_collection.json`:

```json
{
    "info": {
        "name": "CLIP Embedding Test",
        "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json"
    },
    "item": [
        {
            "name": "Upload Image - JSON Base64",
            "request": {
                "method": "POST",
                "header": [
                    {
                        "key": "Content-Type",
                        "value": "application/json"
                    }
                ],
                "body": {
                    "mode": "raw",
                    "raw": "{\n    \"property_id\": 3,\n    \"image_base64\": \"{{base64_image}}\",\n    \"filename\": \"test_image.jpg\",\n    \"api_key\": \"local-test-key-12345\"\n}"
                },
                "url": {
                    "raw": "http://localhost/internship/pmg_crm_stage/public/api/image_ai.php?action=mobile_analyze",
                    "protocol": "http",
                    "host": ["localhost"],
                    "path": [
                        "internship",
                        "pmg_crm_stage",
                        "public",
                        "api",
                        "image_ai.php"
                    ],
                    "query": [
                        {
                            "key": "action",
                            "value": "mobile_analyze"
                        }
                    ]
                }
            }
        },
        {
            "name": "Upload Image - Multipart",
            "request": {
                "method": "POST",
                "header": [],
                "body": {
                    "mode": "formdata",
                    "formdata": [
                        {
                            "key": "image",
                            "type": "file",
                            "src": []
                        },
                        {
                            "key": "property_id",
                            "value": "3",
                            "type": "text"
                        },
                        {
                            "key": "api_key",
                            "value": "local-test-key-12345",
                            "type": "text"
                        }
                    ]
                },
                "url": {
                    "raw": "http://localhost/internship/pmg_crm_stage/public/api/image_ai.php?action=mobile_analyze",
                    "protocol": "http",
                    "host": ["localhost"],
                    "path": [
                        "internship",
                        "pmg_crm_stage",
                        "public",
                        "api",
                        "image_ai.php"
                    ],
                    "query": [
                        {
                            "key": "action",
                            "value": "mobile_analyze"
                        }
                    ]
                }
            }
        }
    ]
}
```

### Import Steps:
1. Open Postman
2. Click **Import** button (top left)
3. Drag the JSON file or click to browse
4. Collection will appear in left sidebar

---

## Verification Steps

### After Sending Request:

#### 1. Check Response
Look for:
```json
{
    "status": "success",
    "stored": [{"iPPicID": 125}]
}
```

#### 2. Verify in Database
Run this query in MySQL:
```sql
SELECT 
    iPicID, 
    vName,
    CHAR_LENGTH(bImage_embedding) as embedding_size,
    LEFT(bImage_embedding, 50) as preview
FROM inspection_pics 
WHERE iPicID = 125;  -- Use the iPPicID from response
```

**Expected Result:**
- `embedding_size`: ~10,000-11,000 bytes
- `preview`: Should start with `[0.15578...`

#### 3. Check Error Logs (If Failed)
```powershell
Get-Content "C:\xampp\apache\logs\error.log" -Tail 20
```

---

## Sample Test Image

You can use any JPG/PNG image, or download a test image:
- **Path**: `C:\xampp\htdocs\internship\pmg_crm_stage\public\uploads\inspection_images\`
- **Any existing image** in that folder will work

**To get base64 of an existing image:**
```powershell
$img = "C:\xampp\htdocs\internship\pmg_crm_stage\public\uploads\inspection_images\insp_prop5_1757316923.jpg"
[Convert]::ToBase64String([IO.File]::ReadAllBytes($img)) | Set-Clipboard
```

---

## Troubleshooting

### Error: "No images provided"
**Cause**: Wrong JSON key or missing image data
**Solution**: Use `image_base64` (not `image`)

### Error: "invalid base64"
**Cause**: Corrupted or invalid base64 string
**Solution**: 
- Remove any `data:image/...;base64,` prefix
- Ensure no line breaks in base64 string
- Try regenerating the base64

### Response: 200 OK but embedding_size is NULL
**Cause**: Python script failed or timeout
**Solution**:
1. Check error logs: `C:\xampp\apache\logs\error.log`
2. Test Python script manually:
   ```powershell
   C:\xampp\htdocs\internship\pmg_crm_stage\.venv\Scripts\python.exe C:\xampp\htdocs\internship\pmg_crm_stage\compute_image_embedding.py "C:\path\to\test\image.jpg"
   ```

### Very Slow Response (>30 seconds)
**Cause**: First run loads the CLIP model into memory
**Solution**: Wait for first request to complete, subsequent requests will be faster

---

## Alternative: Test with cURL

```bash
curl -X POST "http://localhost/internship/pmg_crm_stage/public/api/image_ai.php?action=mobile_analyze" \
  -H "Content-Type: application/json" \
  -d '{
    "property_id": 3,
    "image_base64": "YOUR_BASE64_HERE",
    "filename": "test.jpg",
    "api_key": "local-test-key-12345"
  }'
```

---

## What Happens Behind the Scenes

1. **API receives request** → Validates `image_base64` field
2. **Decodes base64** → Saves to temporary file
3. **Runs AI analysis** → `analyze_image.py` (Gemini)
4. **Generates CLIP embedding** → `compute_image_embedding.py` 
5. **Stores in database** → Both features + embedding
6. **Returns response** → With `iPPicID` and status

**Processing time**: 5-15 seconds first time, 1-3 seconds after

---

## Need Help?

If it still doesn't work:
1. Copy your **exact Postman request** (screenshot or JSON)
2. Copy the **response** you're getting
3. Check the **error log** and share relevant lines
4. Verify the **database** shows NULL embedding

The most common issue is using `"image"` instead of `"image_base64"` in the JSON body!
