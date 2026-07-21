<?php
// Minimal runner that mimics run_structured_analysis sanitization for quick testing
$pythonScript = __DIR__ . '/../public/api/analyze_image.py';
$imagePath = __DIR__ . '/../public/uploads/img_upload/TMP_test_dummy.jpg';
$command = "python \"$pythonScript\" $imagePath 1 structured 2>&1";
$output = shell_exec($command);
if ($output === null) { echo "Failed to execute script\n"; exit(1); }
$cleanOutput = trim($output);
// sanitize
$cleanOutput = preg_replace('/^\[load_credentials\].*$/mi', '', $cleanOutput);
$cleanOutput = preg_replace('/^python-dotenv could not parse.*$/mi', '', $cleanOutput);
$cleanOutput = preg_replace('/^WARNING:.*$/mi', '', $cleanOutput);
$jsonStart = strpos($cleanOutput, '{');
if ($jsonStart !== false && $jsonStart > 0) {
    $maybeJson = substr($cleanOutput, $jsonStart);
    if (preg_match('/\{.*\"(status|error|structured)\"/s', $maybeJson)) {
        $cleanOutput = $maybeJson;
    }
}
$cleanOutput = preg_replace('/^```json\s*/mi', '', $cleanOutput);
$cleanOutput = preg_replace('/\s*```\s*$/mi', '', $cleanOutput);
$cleanOutput = trim($cleanOutput);
if (stripos($cleanOutput, 'gemini_api_error') !== false || stripos($cleanOutput, 'api key expired') !== false || stripos($cleanOutput, 'INVALID_ARGUMENT') !== false || preg_match('/"error"\s*:/i', $cleanOutput) || stripos($cleanOutput, 'ANALYSIS ERROR') !== false) {
    echo "ERROR DETECTED:\n" . $cleanOutput . "\n";
    exit(0);
}
// otherwise print cleaned output
echo "CLEAN OUTPUT:\n" . substr($cleanOutput,0,2000) . "\n";
