<?php
// CLI script: cleanup_property_chats.php
// Usage: php cleanup_property_chats.php [ttl_seconds]
// Default TTL = 3600 (1 hour)

$ttl = isset($argv[1]) ? intval($argv[1]) : 3600;
$root = realpath(__DIR__ . '/../');
$dir = $root . '/cache/property_chats';
$log = $root . '/debug_cleanup.log';

if (!is_dir($dir)) {
    echo "No property chat dir found: $dir\n";
    exit(0);
}

$deleted = 0;
foreach (glob($dir . '/*.json') as $f) {
    $mtime = @filemtime($f);
    if ($mtime === false) continue;
    if ($mtime < (time() - $ttl)) {
        if (@unlink($f)) {
            $deleted++;
            @file_put_contents($log, date('c') . " Deleted: $f\n", FILE_APPEND);
        }
    }
}

echo "Cleanup done. Deleted: $deleted files.\n";
exit(0);
