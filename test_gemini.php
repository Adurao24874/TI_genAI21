<?php
/**
 * Quick test for Gemini API
 */

$apiKey = getenv('GEMINI_API_KEY') ?: 'YOUR_GEMINI_API_KEY_HERE';
$geminiModel = getenv('GEMINI_MODEL') ?: 'gemini-2.5-flash-lite';
$url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $geminiModel . ':generateContent?key=' . $apiKey;

$data = [
    'contents' => [
        [
            'parts' => [
                ['text' => 'Say hello in one word']
            ]
        ]
    ]
];

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 30
]);

echo "Testing Gemini 1.5 Flash API...\n";
echo "URL: $url\n\n";

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

echo "HTTP Code: $httpCode\n";

if ($error) {
    echo "cURL Error: $error\n";
} else {
    echo "Response:\n";
    $json = json_decode($response, true);
    print_r($json);
    
    if (isset($json['candidates'][0]['content']['parts'][0]['text'])) {
        echo "\n✅ SUCCESS! Gemini says: " . $json['candidates'][0]['content']['parts'][0]['text'] . "\n";
    } elseif (isset($json['error'])) {
        echo "\n❌ ERROR: " . $json['error']['message'] . "\n";
    }
}
