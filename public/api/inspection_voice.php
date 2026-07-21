<?php
// Skip authentication for API endpoints
$NO_INCLUDE = true;

// Include only essential files without authentication
include_once "../includes/config.inc.php"; // Database config
include_once "../includes/define.inc.php"; // Constants
include_once "../includes/generic.inc.php"; // Generic functions (includes DB connection)
include_once "../includes/sql.inc.php"; // SQL functions

// Load environment variables from credentials.env
$credentialsPath = __DIR__ . '/../../credentials.env';
if (file_exists($credentialsPath)) {
    $env = parse_ini_file($credentialsPath);
    if ($env !== false) {
        foreach ($env as $key => $value) {
            putenv("$key=$value");
        }
    }
}

define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB

// Validate required constants
if (!defined('DOCROOT') || !defined('UPLOAD_TYPE')) {
    echo json_encode(['status' => 'error', 'message' => 'System configuration error: Required constants not defined']);
    exit;
}

if (!isset(UPLOAD_TYPE['INSPECTION_VOICE'])) {
    echo json_encode(['status' => 'error', 'message' => 'System configuration error: INSPECTION_VOICE upload type not configured']);
    exit;
}

$audioUploadPath = DOCROOT . 'uploads/' . UPLOAD_TYPE['INSPECTION_VOICE'];

header('Content-Type: application/json');

function getEnvKey($key, $default = '') { return getenv($key) ?: $default; }

function http_request($url, $method = 'GET', $body = null, $headers = [], $timeout = 30) {
    $opts = ['http' => ['method' => $method, 'timeout' => $timeout]];
    if (!empty($headers)) {
        $opts['http']['header'] = implode("\r\n", $headers);
    }
    if ($body !== null) {
        $opts['http']['content'] = $body;
    }
    $context = stream_context_create($opts);
    $resp = @file_get_contents($url, false, $context);
    $httpCode = 0;
    if (isset($http_response_header) && is_array($http_response_header) && preg_match('/HTTP\/\d\.\d\s+(\d+)/', $http_response_header[0], $m)) {
        $httpCode = intval($m[1]);
    }
    return [$resp, $httpCode];
}

// ---------- External APIs ----------
function transcribeWithWhisperLocal($filePath) {
    $pythonScript = __DIR__ . '/whisper_local.py';
    
    if (!file_exists($pythonScript)) {
        return ['error' => 'Whisper script not found at: ' . $pythonScript];
    }
    
    if (!file_exists($filePath)) {
        return ['error' => 'Audio file not found at: ' . $filePath];
    }
    
    $command = "py " . escapeshellarg($pythonScript) . " " . escapeshellarg($filePath) . " 2>&1";
    $output = shell_exec($command);
    
    if (empty($output)) {
        return ['error' => 'No output from Whisper script'];
    }
    
    // Extract JSON from output (handle warnings that might be mixed in)
    $lines = explode("\n", trim($output));
    $jsonLine = '';
    
    // Look for the JSON line (usually the last non-empty line)
    for ($i = count($lines) - 1; $i >= 0; $i--) {
        $line = trim($lines[$i]);
        if (!empty($line) && (substr($line, 0, 1) === '{' || substr($line, 0, 1) === '[')) {
            $jsonLine = $line;
            break;
        }
    }
    
    if (empty($jsonLine)) {
        return ['error' => 'No valid JSON found in Whisper output: ' . $output];
    }
    
    $result = json_decode($jsonLine, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        return ['error' => 'Failed to parse Whisper JSON: ' . $jsonLine . ' (Full output: ' . $output . ')'];
    }
    
    return $result;
}

function extractKeywordsWithGemini($text) {
    $apiKey = getEnvKey('GEMINI_API_KEY');
    
    if (empty($apiKey)) {
        return ['error' => 'Gemini API key not configured'];
    }
    
    if (empty(trim($text))) {
        return ['error' => 'No text provided for keyword extraction'];
    }
    
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . $apiKey;

    $payload = [
        'contents' => [[
            'parts' => [[ 'text' => "Extract 5–10 keywords from the following text:\n\n" . $text ]]
        ]]
    ];

    list($response, $httpCode) = http_request($url, 'POST', json_encode($payload), ['Content-Type: application/json'], 15);
    if ($response === false) {
        return ['error' => 'Connection error: could not contact Gemini API'];
    }

    $data = json_decode($response, true);
    if ($httpCode >= 400) return ['error' => 'Gemini API error', 'http_code' => $httpCode, 'response' => $data];

    return $data;
}

// ---------- Main ----------
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Test endpoint - return API info
    echo json_encode([
        'status' => 'success',
        'message' => 'Inspection Voice API is working',
        'endpoint' => 'POST only for file uploads',
        'required_fields' => ['audio_file', 'property_id', 'upload_type'],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method. Use POST for file uploads.']);
    exit;
}

$propertyId = isset($_POST['property_id']) ? intval($_POST['property_id']) : 0;
if ($propertyId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Missing or invalid property_id']);
    exit;
}

if (!isset($_FILES['audio']) || empty($_FILES['audio']['name'])) {
    echo json_encode(['status' => 'error', 'message' => 'No audio file provided']);
    exit;
}

// ---------- Save Audio ----------
$tmpName = $_FILES['audio']['tmp_name'];
$originalName = $_FILES['audio']['name'];
$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

// Validate file extension
$allowedExtensions = ['mp3','mp4', 'wav', 'm4a', 'ogg', 'flac', 'aac'];
if (!in_array($extension, $allowedExtensions)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid file format. Allowed: ' . implode(', ', $allowedExtensions)]);
    exit;
}

if ($_FILES['audio']['size'] > MAX_FILE_SIZE || !is_uploaded_file($tmpName)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid or too large file']);
    exit;
}

// File naming
$audioName = "insp_prop" . $propertyId . "_" . time() . "." . $extension;
$tmp_audio_path = $audioUploadPath . "TMP_" . $audioName;

// Create directory and move uploaded file
if (!is_dir($audioUploadPath)) mkdir($audioUploadPath, 0755, true);
if (!move_uploaded_file($tmpName, $tmp_audio_path)) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to save file']);
    exit;
}

// ---------- API Calls (before deleting temp file) ----------
// Whisper - use temp file before it gets deleted
$transcription = transcribeWithWhisperLocal($tmp_audio_path);
if (isset($transcription['error'])) {
    echo json_encode(['status' => 'error', 'message' => 'Whisper error', 'details' => $transcription]);
    @unlink($tmp_audio_path); // Clean up on error
    exit;
}
$transcriptionText = $transcription['text'] ?? '';

// Validate transcription result
if (empty(trim($transcriptionText))) {
    echo json_encode(['status' => 'error', 'message' => 'Audio transcription failed or produced empty result']);
    @unlink($tmp_audio_path); // Clean up on error
    exit;
}

// Gemini keyword extraction is available but disabled for this project.
// We intentionally do NOT populate vKeywordText to keep this table clean.
$geminiResponse = null; // left for debugging if needed
$keywords = ''; // force empty string to prevent storing keywords

// ---------- Push to storage and cleanup ----------
StoreFileUploadBase64('INSPECTION_AUDIO', $audioName, $tmp_audio_path);
@unlink($tmp_audio_path);

// ---------- Insert DB ----------
$iPISID = NextID('iPISID', 'property_inspection_speech');
$iInspectorID = 1;

$sql = "INSERT INTO property_inspection_speech (iPISID, iPropertyID, iInspectorID, dAdded, vAudioFile, vTranscriptionText, vKeywordText, cStatus)
        VALUES (" . db_input($iPISID) . ", " . db_input($propertyId) . ", " . db_input($iInspectorID) . ", NOW(), '" . db_input($audioName) . "', '" . db_input($transcriptionText) . "', '" . db_input($keywords) . "', 'A')";

$res = sql_query($sql);

if (!$res) {
    // Log the SQL error for debugging (in production, don't expose SQL details)
    error_log("Database insert failed: " . $sql);
    echo json_encode(['status' => 'error', 'message' => 'Database insert failed']);
    exit;
}

// ---------- Success ----------
echo json_encode([
    'status'        => 'success',
    'property_id'   => $propertyId,
    'file'          => $audioName,
    'transcription' => $transcriptionText,
    'keywords'      => $keywords
], JSON_PRETTY_PRINT);
?>
