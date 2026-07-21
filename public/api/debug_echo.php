<?php
header('Content-Type: application/json');
$raw = file_get_contents('php://input');
// Redact any API keys (very naive) before logging
$redacted = preg_replace('/("?GEMINI_API_KEY"?\s*:\s*")[^"]+("?)/i', '$1[REDACTED]$2', $raw);
$logLine = date('c') . " DEBUG_ECHO " . $redacted . PHP_EOL;
file_put_contents(__DIR__ . '/../debug_api_calls.log', $logLine, FILE_APPEND | LOCK_EX);
echo json_encode(['success' => true, 'received' => $raw]);
