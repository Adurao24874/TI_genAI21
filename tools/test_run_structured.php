<?php
// Quick local test to run_structured_analysis without invoking API routing
$_GET['action'] = 'noop';
echo "Before include\n";
require __DIR__ . '/../public/api/image_ai.php';
echo "After include\n";
$res = run_structured_analysis('public/uploads/img_upload/TMP_test_dummy.jpg', 1);
echo "Result:\n";
echo json_encode($res, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . PHP_EOL;
