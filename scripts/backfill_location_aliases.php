<?php
/**
 * Backfill location aliases from property.vLocation into gen_location.vAliases
 * Usage: php backfill_location_aliases.php [--dry-run] [--limit=N]
 */

$dryRun = false;
$limit = 0;
foreach ($argv as $i => $a) {
    if ($a === '--dry-run' || $a === '-n') $dryRun = true;
    if (strpos($a, '--limit=') === 0) $limit = intval(substr($a, 8));
}

// Load credentials.env like other scripts
$credentialsPath = __DIR__ . '/../credentials.env';
if (file_exists($credentialsPath)) {
    $lines = file($credentialsPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, ';') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, "'\"\r\n ");
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'pmg';
$user = getenv('DB_USERNAME') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    echo "DB connection failed: " . $e->getMessage() . PHP_EOL;
    exit(1);
}

echo "Dry run: " . ($dryRun ? 'YES' : 'NO') . "\n";
if ($limit) echo "Limit: $limit\n";

// Check if gen_location.vAliases column exists
$hasAliasesColumn = false;
try {
    $check = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'gen_location' AND COLUMN_NAME = 'vAliases'");
    $check->execute();
    $hasAliasesColumn = intval($check->fetchColumn()) > 0;
} catch (Exception $e) {
    // best-effort; assume no column
    $hasAliasesColumn = false;
}

// If vAliases column is missing, ensure gen_location_aliases table exists
if (!$hasAliasesColumn) {
    $create = "CREATE TABLE IF NOT EXISTS gen_location_aliases (
        iAliasID INT AUTO_INCREMENT PRIMARY KEY,
        iLocID INT NOT NULL,
        alias VARCHAR(255) NOT NULL,
        UNIQUE KEY iLoc_alias_unique (iLocID, alias(255))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    try {
        $pdo->exec($create);
    } catch (Exception $e) {
        echo "Warning: failed to ensure gen_location_aliases table: " . $e->getMessage() . "\n";
    }
}

// Get distinct property locations
$sql = "SELECT DISTINCT TRIM(vLocation) AS loc FROM property WHERE vLocation IS NOT NULL AND TRIM(vLocation) <> ''";
if ($limit) $sql .= " LIMIT " . intval($limit);
$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$summary = ['processed'=>0, 'matched'=>0, 'updated'=>0, 'created'=>0, 'skipped'=>0];

foreach ($rows as $r) {
    $loc = $r['loc'];
    if (!$loc) continue;
    $summary['processed']++;

    $norm = mb_strtolower(preg_replace('/\s+/', ' ', $loc));

    // Try exact name match first
    if ($hasAliasesColumn) {
        $stmt1 = $pdo->prepare("SELECT iLocID, vName, vAliases FROM gen_location WHERE LOWER(vName) = ? LIMIT 1");
        $stmt1->execute([$norm]);
        $found = $stmt1->fetch(PDO::FETCH_ASSOC);

        if (!$found) {
            // Try LIKE match including vAliases
            $like = '%' . $norm . '%';
            $stmt2 = $pdo->prepare("SELECT iLocID, vName, vAliases FROM gen_location WHERE LOWER(vName) LIKE ? OR (vAliases IS NOT NULL AND LOWER(vAliases) LIKE ?) LIMIT 1");
            $stmt2->execute([$like, $like]);
            $found = $stmt2->fetch(PDO::FETCH_ASSOC);
        }
    } else {
        // No vAliases column: look for matches in gen_location.vName first, then gen_location_aliases.alias
        $stmt1 = $pdo->prepare("SELECT iLocID, vName FROM gen_location WHERE LOWER(vName) = ? LIMIT 1");
        $stmt1->execute([$norm]);
        $found = $stmt1->fetch(PDO::FETCH_ASSOC);

        if (!$found) {
            $like = '%' . $norm . '%';
            $stmt2 = $pdo->prepare("SELECT g.iLocID, g.vName FROM gen_location g JOIN gen_location_aliases a ON a.iLocID=g.iLocID WHERE LOWER(a.alias) LIKE ? LIMIT 1");
            $stmt2->execute([$like]);
            $found = $stmt2->fetch(PDO::FETCH_ASSOC);
        }
    }

    if ($found) {
        $summary['matched']++;
        $iLocID = $found['iLocID'];
        $vName = $found['vName'];
        $vAliases = $found['vAliases'] ?? '';

        // Build alias list, include the observed loc if not already present
        $aliases = array_filter(array_map('trim', explode(',', $vAliases)));
        $aliasesLower = array_map('mb_strtolower', $aliases);
        if (!in_array($norm, $aliasesLower) && mb_strtolower($vName) !== $norm) {
            // Append
            $aliases[] = $loc;
            $newAliases = implode(', ', array_unique($aliases));

            echo "Updating gen_location id=$iLocID name='$vName' -> add alias '$loc'\n";
            if (!$dryRun) {
                if ($hasAliasesColumn) {
                    $u = $pdo->prepare("UPDATE gen_location SET vAliases = ? WHERE iLocID = ?");
                    $u->execute([$newAliases, $iLocID]);
                } else {
                    // insert into gen_location_aliases if not exists
                    $insA = $pdo->prepare("INSERT IGNORE INTO gen_location_aliases (iLocID, alias) VALUES (?, ?)");
                    $insA->execute([$iLocID, $loc]);
                }
                $summary['updated']++;
            } else {
                $summary['skipped']++;
            }
        } else {
            // nothing to do
            $summary['skipped']++;
        }
    } else {
        // Create new gen_location entry
        echo "Creating new gen_location for '$loc'\n";
        if (!$dryRun) {
            // Compute a new iLocID to avoid reliance on AUTO_INCREMENT (some installations have iLocID NO AUTO_INCREMENT)
            $nextStmt = $pdo->query("SELECT COALESCE(MAX(iLocID), 0) + 1 AS nextId FROM gen_location");
            $nextId = (int)$nextStmt->fetchColumn();

            $ins = $pdo->prepare("INSERT INTO gen_location (iLocID, vName, cStatus) VALUES (?, ?, 'A')");
            $ins->execute([$nextId, $loc]);
            $newId = $nextId;
            if ($hasAliasesColumn) {
                // set vAliases to null initially
                $u = $pdo->prepare("UPDATE gen_location SET vAliases = ? WHERE iLocID = ?");
                $u->execute([null, $newId]);
            } else {
                // insert into alias table
                $insA = $pdo->prepare("INSERT IGNORE INTO gen_location_aliases (iLocID, alias) VALUES (?, ?)");
                $insA->execute([$newId, $loc]);
            }

            $summary['created']++;
        } else {
            $summary['skipped']++;
        }
    }
}

echo "\nBackfill complete. Summary:" . PHP_EOL;
foreach ($summary as $k=>$v) echo "  $k: $v\n";

exit(0);
