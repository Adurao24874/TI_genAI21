<?php
$run = false;
// Web: ?run=1
if (isset($_GET['run']) && $_GET['run'] == '1') {
    $run = true;
}
// CLI: pass the literal word 'run' as an argument, e.g. `php migrate_embeddings_to_binary.php run`
if (php_sapi_name() === 'cli') {
    global $argv;
    if (!empty($argv) && in_array('run', $argv, true)) {
        $run = true;
    }
}

// Migration script: convert existing bImage_embedding values (base64(JSON) or JSON text)
// into packed float32 little-endian binary stored in the same column.
// This script runs in DRY-RUN mode by default. To perform updates from the web use ?run=1
// or from the CLI pass the 'run' argument.
$connection = new mysqli('localhost', 'root', '', 'pmg');
if ($connection->connect_error) die('DB connect error: ' . $connection->connect_error);

$limit = 1000; // process in batches
$offset = 0;
$rows_migrated = 0;
$rows_skipped = 0;
$errors = [];

while (true) {
    $sql = "SELECT iPicID, bImage_embedding FROM inspection_pics WHERE bImage_embedding IS NOT NULL LIMIT $limit OFFSET $offset";
    $res = $connection->query($sql);
    if (!$res || $res->num_rows === 0) break;

    while ($row = $res->fetch_assoc()) {
        $id = $row['iPicID'];
        $raw = $row['bImage_embedding'];

        // detect formats
        $converted = null;

        // 1) plain JSON
        $maybe = @json_decode($raw, true);
        if (is_array($maybe)) {
            $arr = array_map('floatval', $maybe);
            $converted = pack('g*', ...$arr);
        }

        // 2) base64(JSON)
        if ($converted === null) {
            $maybe_b64 = base64_decode($raw, true);
            if ($maybe_b64 !== false) {
                $arr = @json_decode($maybe_b64, true);
                if (is_array($arr)) {
                    $arr = array_map('floatval', $arr);
                    $converted = pack('g*', ...$arr);
                }
            }
        }

        // 3) if already binary, skip
        if ($converted === null) {
            $len = strlen($raw);
            if ($len > 0 && $len % 4 === 0) {
                // probably already binary; skip
                $rows_skipped++;
                continue;
            }
        }

        if ($converted !== null) {
            if ($run) {
                $stmt = $connection->prepare("UPDATE inspection_pics SET bImage_embedding = ? WHERE iPicID = ?");
                $stmt->bind_param('si', $converted, $id);
                if ($stmt->execute()) {
                    $rows_migrated++;
                } else {
                    $errors[] = "Failed to update $id: " . $stmt->error;
                }
            } else {
                $rows_migrated++;
            }
        }
    }

    $offset += $limit;
}

echo "Dry-run: " . ($run ? 'NO' : 'YES') . "\n";
echo "Rows that would be migrated: $rows_migrated\n";
echo "Rows skipped (likely already binary): $rows_skipped\n";
if (!empty($errors)) {
    echo "Errors:\n";
    echo implode("\n", $errors);
}

$connection->close();
?>
