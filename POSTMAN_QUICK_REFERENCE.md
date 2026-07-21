# QUICK REFERENCE: Postman Configuration for CLIP Embedding

## 📋 **Copy This Exact Configuration**

### ✅ **THE CORRECT WAY (What I Used That Worked)**

```
METHOD: POST

URL: 
http://localhost/internship/pmg_crm_stage/public/api/image_ai.php?action=mobile_analyze

HEADERS:
Content-Type: application/json

BODY (select "raw" and "JSON"):
{
    "property_id": 3,
    "image_base64": "<YOUR_BASE64_STRING_HERE>",
    "filename": "test_image.jpg",
    "api_key": "local-test-key-12345"
}
```

---

## 🎯 **CRITICAL: The JSON Key MUST Be `image_base64`**

### ❌ **WRONG - These Will NOT Work:**
```json
{
    "image": "...",           // ❌ Wrong key name
    "img": "...",             // ❌ Wrong key name  
    "image_data": "...",      // ❌ This is for form-data, not JSON
    "base64": "..."           // ❌ Wrong key name
}
```

### ✅ **CORRECT - This Will Work:**
```json
{
    "image_base64": "..."     // ✅ Correct key name!
}
```

---

## 🛠️ **Get Your Base64 Image String**

### **Option 1: Use the PowerShell Script (EASIEST)**

```powershell
cd C:\xampp\htdocs\internship\pmg_crm_stage
.\generate_postman_json_simple.ps1 "C:\path\to\your\image.jpg" 3
```

This will:
- ✅ Generate the complete JSON
- ✅ Copy it to your clipboard
- ✅ Save it to `postman_request_body.json`

Then just **Ctrl+V** in Postman!

---

### **Option 2: Manual PowerShell Command**

```powershell
$img = "C:\path\to\your\image.jpg"
$base64 = [Convert]::ToBase64String([IO.File]::ReadAllBytes($img))
$base64 | Set-Clipboard
Write-Host "Base64 copied to clipboard!"
```

Then paste into the JSON manually.

---

### **Option 3: Online Tool**

1. Go to: https://base64.guru/converter/encode/image
2. Upload your image
3. Copy the base64 string (WITHOUT the `data:image/jpeg;base64,` prefix!)
4. Paste into JSON

---

## 📸 **Postman Interface Checklist**

### **Tab 1: Request Method & URL**
```
[POST ▼] http://localhost/internship/pmg_crm_stage/public/api/image_ai.php?action=mobile_analyze
```

### **Tab 2: Headers**
```
┌──────────────┬────────────────────┬───────────┐
│ Key          │ Value              │ ✓         │
├──────────────┼────────────────────┼───────────┤
│ Content-Type │ application/json   │ ✓ checked │
└──────────────┴────────────────────┴───────────┘
```

### **Tab 3: Body**
```
○ none
○ form-data
○ x-www-form-urlencoded
● raw                    [JSON ▼]  <-- Select this dropdown!
○ binary
○ GraphQL

┌─────────────────────────────────────────────┐
│ {                                            │
│     "property_id": 3,                        │
│     "image_base64": "/9j/4AAQSkZJRg...",    │
│     "filename": "test.jpg",                  │
│     "api_key": "local-test-key-12345"        │
│ }                                            │
└─────────────────────────────────────────────┘
```

---

## ✅ **Success Response Example**

When it works, you'll see:

```json
{
    "status": "success",
    "property_id": 3,
    "stored": [
        {
            "iPPicID": 126
        }
    ],
    "feature_summary": "",
    "stored_count": 1,
    "embeddings_generated": {
        "images": true
    }
}
```

The `iPPicID` value (e.g., 126) is the database ID where your image was stored.

---

## 🔍 **Verify Embedding Was Stored**

Run this SQL query:

```sql
SELECT 
    iPicID,
    vName,
    CHAR_LENGTH(bImage_embedding) as embedding_size,
    LEFT(bImage_embedding, 50) as preview
FROM inspection_pics 
WHERE iPicID = 126;  -- Use your iPPicID from the response
```

**Expected:**
- `embedding_size`: Between 10,000 and 11,000 bytes
- `preview`: Should start with `[0.155...` (JSON array)

---

## ❌ **Common Errors & Solutions**

### Error: `"No images provided"`
**Cause:** Wrong JSON structure
**Fix:** Make sure you're using `"image_base64"` as the key name

### Error: `"invalid base64"`
**Cause:** Corrupted base64 string or includes data URI prefix
**Fix:** 
- Remove any `data:image/jpeg;base64,` prefix
- Ensure no line breaks in the base64 string
- Regenerate using the PowerShell script

### HTTP 200 but `bImage_embedding` is NULL
**Cause:** Python script failed
**Fix:** Check error logs
```powershell
Get-Content "C:\xampp\apache\logs\error.log" -Tail 20
```

---

## 🚀 **Quick Test Workflow**

1. **Run the PowerShell script:**
   ```powershell
   cd C:\xampp\htdocs\internship\pmg_crm_stage
   .\generate_postman_json_simple.ps1 "C:\xampp\htdocs\internship\pmg_crm_stage\public\uploads\inspection_images\insp_prop5_1757316923.jpg" 3
   ```

2. **Open Postman and create new request**

3. **Set these 3 things:**
   - Method: `POST`
   - URL: `http://localhost/internship/pmg_crm_stage/public/api/image_ai.php?action=mobile_analyze`
   - Header: `Content-Type: application/json`

4. **Go to Body tab:**
   - Select `raw`
   - Select `JSON` from dropdown
   - Press `Ctrl+V` to paste

5. **Click Send**

6. **Verify response has:**
   - `"status": "success"`
   - `"stored": [{"iPPicID": ...}]`

7. **Check database:**
   ```sql
   SELECT iPicID, CHAR_LENGTH(bImage_embedding) 
   FROM inspection_pics 
   ORDER BY iPicID DESC 
   LIMIT 1;
   ```

---

## 📝 **Sample Request Body**

Here's a working example (with truncated base64):

```json
{
    "property_id": 3,
    "image_base64": "/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIy...[thousands more chars]...",
    "filename": "test_property_image.jpg",
    "api_key": "local-test-key-12345"
}
```

---

## 💡 **Pro Tips**

1. **First request is slow (5-15 seconds)** - Model loading
2. **Subsequent requests are fast (1-3 seconds)** - Model cached
3. **Use the PowerShell script** - Saves time and prevents errors
4. **Check the database** - Ultimate verification
5. **The file is already copied to clipboard** - Just Ctrl+V!

---

## 📞 **Still Not Working?**

If you're still having issues, provide:
1. Screenshot of your Postman request (URL, Headers, Body)
2. The response you're getting
3. Last 20 lines from: `C:\xampp\apache\logs\error.log`

The #1 most common mistake is using `"image"` instead of `"image_base64"` in the JSON body!
