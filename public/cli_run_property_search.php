<?php
// CLI wrapper to run property_search_enhanced.php with a JSON argument
if (php_sapi_name() !== 'cli') {
    echo "This script is for CLI use only.\n";
    exit(1);
}

if ($argc < 2) {
    echo "Usage: php cli_run_property_search.php <json-file>\n";
    exit(1);
}

// Read JSON from file
$json_file = $argv[1];
if (!is_file($json_file)) {
    echo "JSON file not found: $json_file\n";
    exit(1);
}

$json = file_get_contents($json_file);
// Ensure the included API sees a POST request
$_SERVER['REQUEST_METHOD'] = 'POST';
// Provide JSON to the API via $GLOBALS['argv'][1]
$GLOBALS['argv'][1] = $json;

// Include the API script (it will echo JSON)
require __DIR__ . '/api/property_search_enhanced.php';
?>
