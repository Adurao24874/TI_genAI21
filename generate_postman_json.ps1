# Generate Postman Request Body for CLIP Embedding Test
# Usage: .\generate_postman_json.ps1 "C:\path\to\image.jpg" [property_id]

param(
    [Parameter(Mandatory=$true)]
    [string]$ImagePath,
    
    [Parameter(Mandatory=$false)]
    [int]$PropertyId = 3
)

# Check if image exists
if (-not (Test-Path $ImagePath)) {
    Write-Host "Error: Image file not found at: $ImagePath" -ForegroundColor Red
    exit 1
}

Write-Host "===============================================" -ForegroundColor Cyan
Write-Host "Postman JSON Generator for CLIP Embedding" -ForegroundColor Cyan
Write-Host "===============================================" -ForegroundColor Cyan
Write-Host ""

# Read and encode image
Write-Host "Reading image file..." -ForegroundColor Yellow
$imageBytes = [System.IO.File]::ReadAllBytes($ImagePath)
$base64Image = [System.Convert]::ToBase64String($imageBytes)
$filename = Split-Path $ImagePath -Leaf

Write-Host "✓ Image encoded to base64" -ForegroundColor Green
Write-Host "  File: $filename" -ForegroundColor Gray
Write-Host "  Size: $($imageBytes.Length) bytes" -ForegroundColor Gray
Write-Host "  Base64 length: $($base64Image.Length) characters" -ForegroundColor Gray
Write-Host ""

# Create JSON object
$requestBody = @{
    property_id = $PropertyId
    image_base64 = $base64Image
    filename = $filename
    api_key = "local-test-key-12345"
} | ConvertTo-Json -Compress

# Save to file
$outputFile = "postman_request_body.json"
$requestBody | Out-File -FilePath $outputFile -Encoding UTF8

Write-Host "✓ JSON request body generated" -ForegroundColor Green
Write-Host "  Saved to: $outputFile" -ForegroundColor Gray
Write-Host ""

# Also copy to clipboard
$requestBody | Set-Clipboard
Write-Host "✓ Copied to clipboard!" -ForegroundColor Green
Write-Host ""

# Display summary
Write-Host "===============================================" -ForegroundColor Cyan
Write-Host "HOW TO USE IN POSTMAN:" -ForegroundColor Cyan
Write-Host "===============================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "1. Open Postman" -ForegroundColor White
Write-Host "2. Create new POST request" -ForegroundColor White
Write-Host "3. URL: http://localhost/internship/pmg_crm_stage/public/api/image_ai.php?action=mobile_analyze" -ForegroundColor Yellow
Write-Host "4. Headers tab: Add 'Content-Type: application/json'" -ForegroundColor White
Write-Host "5. Body tab: Select 'raw' and 'JSON'" -ForegroundColor White
Write-Host "6. Paste the JSON (already in clipboard!)" -ForegroundColor White
Write-Host "7. Click Send" -ForegroundColor White
Write-Host ""

# Display preview
Write-Host "===============================================" -ForegroundColor Cyan
Write-Host "JSON PREVIEW (first 500 chars):" -ForegroundColor Cyan
Write-Host "===============================================" -ForegroundColor Cyan
$preview = if ($requestBody.Length -gt 500) { 
    $requestBody.Substring(0, 500) + "..." 
} else { 
    $requestBody 
}
Write-Host $preview -ForegroundColor Gray
Write-Host ""

# Display expected response
Write-Host "===============================================" -ForegroundColor Cyan
Write-Host "EXPECTED RESPONSE:" -ForegroundColor Cyan
Write-Host "===============================================" -ForegroundColor Cyan
$expectedResponse = @"
{
    "status": "success",
    "property_id": $PropertyId,
    "stored": [{"iPPicID": 126}],
    "feature_summary": "",
    "stored_count": 1,
    "embeddings_generated": {"images": true}
}
"@
Write-Host $expectedResponse -ForegroundColor Green
Write-Host ""

Write-Host "Ready to test! The JSON is in your clipboard." -ForegroundColor Cyan
Write-Host "Press Ctrl+V in Postman to paste it." -ForegroundColor Cyan
