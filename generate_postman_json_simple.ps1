# Generate Postman Request Body for CLIP Embedding Test
# Usage: .\generate_postman_json_simple.ps1 "C:\path\to\image.jpg" [property_id]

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

Write-Host ""
Write-Host "================================================" -ForegroundColor Cyan
Write-Host " Postman JSON Generator for CLIP Embedding" -ForegroundColor Cyan
Write-Host "================================================" -ForegroundColor Cyan
Write-Host ""

# Read and encode image
Write-Host "[1/3] Reading image file..." -ForegroundColor Yellow
$imageBytes = [System.IO.File]::ReadAllBytes($ImagePath)
$base64Image = [System.Convert]::ToBase64String($imageBytes)
$filename = Split-Path $ImagePath -Leaf

Write-Host "      Done! Image encoded to base64" -ForegroundColor Green
Write-Host "      File: $filename" -ForegroundColor Gray
Write-Host "      Size: $($imageBytes.Length) bytes" -ForegroundColor Gray
Write-Host ""

# Create JSON object
Write-Host "[2/3] Generating JSON..." -ForegroundColor Yellow
$requestBody = @{
    property_id = $PropertyId
    image_base64 = $base64Image
    filename = $filename
    api_key = "local-test-key-12345"
} | ConvertTo-Json -Compress

# Save to file
$outputFile = "postman_request_body.json"
$requestBody | Out-File -FilePath $outputFile -Encoding UTF8 -NoNewline

Write-Host "      Done! JSON saved to: $outputFile" -ForegroundColor Green
Write-Host ""

# Copy to clipboard
Write-Host "[3/3] Copying to clipboard..." -ForegroundColor Yellow
$requestBody | Set-Clipboard
Write-Host "      Done! Ready to paste in Postman" -ForegroundColor Green
Write-Host ""

# Display instructions
Write-Host "================================================" -ForegroundColor Cyan
Write-Host " HOW TO USE IN POSTMAN" -ForegroundColor Cyan
Write-Host "================================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "STEP 1: Create new POST request" -ForegroundColor White
Write-Host ""
Write-Host "STEP 2: Set URL to:" -ForegroundColor White
Write-Host "  http://localhost/internship/pmg_crm_stage/public/api/image_ai.php?action=mobile_analyze" -ForegroundColor Yellow
Write-Host ""
Write-Host "STEP 3: Add Header:" -ForegroundColor White
Write-Host "  Key: Content-Type" -ForegroundColor Yellow
Write-Host "  Value: application/json" -ForegroundColor Yellow
Write-Host ""
Write-Host "STEP 4: Set Body:" -ForegroundColor White
Write-Host "  - Select 'Body' tab" -ForegroundColor Yellow
Write-Host "  - Choose 'raw'" -ForegroundColor Yellow
Write-Host "  - Select 'JSON' from dropdown" -ForegroundColor Yellow
Write-Host "  - Press Ctrl+V to paste (already copied!)" -ForegroundColor Yellow
Write-Host ""
Write-Host "STEP 5: Click 'Send'" -ForegroundColor White
Write-Host ""
Write-Host "================================================" -ForegroundColor Cyan
Write-Host ""

# Display sample of the JSON
Write-Host "JSON Preview (first 300 chars):" -ForegroundColor Gray
$preview = if ($requestBody.Length -gt 300) { 
    $requestBody.Substring(0, 300) + "..." 
} else { 
    $requestBody 
}
Write-Host $preview -ForegroundColor DarkGray
Write-Host ""
Write-Host "================================================" -ForegroundColor Cyan
Write-Host ""

Write-Host "Ready! Press Ctrl+V in Postman Body section." -ForegroundColor Green
Write-Host ""
