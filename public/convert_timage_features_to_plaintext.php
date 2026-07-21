<?php
// convert_timage_features_to_plaintext.php
// Reads inspection_pics.tImage_features (JSON), builds a multiline block in the exact format
// you requested, backs up the original JSON to ./tImage_features_backup/<iPicID>.json,
// and (dry-run by default) can overwrite the DB column with the plain text block when run with 'run'.

$apply = isset($argv[1]) && $argv[1] === 'run';
$limit = 1000; $offset = 0;
$backup_dir = __DIR__ . DIRECTORY_SEPARATOR . 'tImage_features_backup';
if (!is_dir($backup_dir)) mkdir($backup_dir, 0755, true);

$mysqli = new mysqli('localhost','root','','pmg');
if ($mysqli->connect_error) die('DB connect error: ' . $mysqli->connect_error . "\n");

function get_case_insensitive($arr, $key_variants) {
    foreach ($key_variants as $k) {
        foreach ($arr as $ak => $v) {
            if (strcasecmp($ak, $k) === 0) return $v;
        }
    }
    return null;
}

function to_list($v) {
    if ($v === null) return [];
    if (is_array($v)) return $v;
    if (is_string($v)) {
        $s = trim($v);
        if ($s === '') return [];
        if (strpos($s, ',') !== false) return array_map('trim', explode(',', $s));
        return [$s];
    }
    return [$v];
}

function build_block($features) {
    // features is an associative array
    $get = function($variants) use ($features) {
        return get_case_insensitive($features, $variants);
    };

    $room = $get(['room','room_type','roomType','room type']) ?: '';
    $flooring = $get(['flooring','materials.finishing.flooring','materials_flooring']);
    if (!$flooring) {
        $mf = $get(['materials','materials_finishes','materials_finishes']);
        if ($mf && is_array($mf) && isset($mf['flooring'])) {
            $flooring = $mf['flooring'];
        } else {
            // try nested materials key
            if (isset($features['materials']) && is_array($features['materials']) && isset($features['materials']['flooring'])) $flooring = $features['materials']['flooring'];
            if (isset($features['materials_finishes']) && is_array($features['materials_finishes']) && isset($features['materials_finishes']['flooring'])) $flooring = $features['materials_finishes']['flooring'];
        }
    }
    // simplify flooring retrieval: look for nested 'materials' key
    if (!$flooring) {
        if (isset($features['materials']) && is_array($features['materials']) && isset($features['materials']['flooring'])) $flooring = $features['materials']['flooring'];
        if (isset($features['materials_finishes']) && is_array($features['materials_finishes']) && isset($features['materials_finishes']['flooring'])) $flooring = $features['materials_finishes']['flooring'];
    }

    // walls
    $walls = $get(['walls','wall','materials.walls']) ?: '';
    if (!$walls) {
        if (isset($features['materials']) && is_array($features['materials']) && isset($features['materials']['walls'])) $walls = $features['materials']['walls'];
        if (isset($features['materials_finishes']) && is_array($features['materials_finishes']) && isset($features['materials_finishes']['walls'])) $walls = $features['materials_finishes']['walls'];
    }

    // countertops
    $countertops = $get(['countertops','counter top','counter_top']) ?: '';
    if (!$countertops) {
        if (isset($features['materials']) && is_array($features['materials']) && isset($features['materials']['countertops'])) $countertops = $features['materials']['countertops'];
        if (isset($features['materials_finishes']) && is_array($features['materials_finishes']) && isset($features['materials_finishes']['countertops'])) $countertops = $features['materials_finishes']['countertops'];
    }

    // cabinetry
    $cabinetry = $get(['cabinetry','cabinets','cabinet']) ?: '';
    if (!$cabinetry) {
        if (isset($features['materials']) && is_array($features['materials']) && isset($features['materials']['cabinetry'])) $cabinetry = $features['materials']['cabinetry'];
        if (isset($features['materials_finishes']) && is_array($features['materials_finishes']) && isset($features['materials_finishes']['cabinetry'])) $cabinetry = $features['materials_finishes']['cabinetry'];
    }

    $color_scheme = $get(['color_scheme','colour','color scheme','colorScheme']) ?: '';

    $lighting = $get(['lighting']) ?: '';
    $condition = $get(['condition','overall_condition']) ?: '';
    $maintenance = $get(['maintenance','maintenance_level']) ?: '';
    $perceived_size = $get(['perceived_size','perceived size','size','perceivedSize']) ?: '';
    $layout_efficiency = $get(['layout_efficiency','layout efficiency','layoutEfficiency']) ?: '';

    // objects/furniture keys
    $objects = [];
    foreach (['objects_detected','objects','furniture','objects/furniture','objects_furniture','objectsList'] as $k) {
        $v = get_case_insensitive($features, [$k]);
        if ($v) $objects = array_merge($objects, to_list($v));
    }
    // also check notable_details
    $nd = get_case_insensitive($features, ['notable_details','notables','notable_details_list']);
    if ($nd) $objects = array_merge($objects, to_list($nd));

    // dedupe and clean
    $objects = array_values(array_filter(array_unique(array_map(function($x){ return trim((string)$x); }, $objects))));

    // Build block lines in exact order requested
    $lines = [];
    $lines[] = 'ROOM TYPE: ' . strtoupper(trim((string)$room));
    $lines[] = 'FLOORING: ' . trim((string)$flooring);
    $lines[] = 'WALLS: ' . trim((string)$walls);
    $lines[] = 'COUNTERTOPS: ' . trim((string)$countertops);
    $lines[] = 'CABINETRY: ' . trim((string)$cabinetry);
    $lines[] = 'COLOR SCHEME: ' . trim((string)$color_scheme);
    $lines[] = 'LIGHTING: ' . trim((string)$lighting);
    $lines[] = 'CONDITION: ' . trim((string)$condition);
    $lines[] = 'MAINTENANCE: ' . trim((string)$maintenance);
    $lines[] = 'PERCEIVED SIZE: ' . trim((string)$perceived_size);
    $lines[] = 'LAYOUT EFFICIENCY: ' . trim((string)$layout_efficiency);

    $lines[] = 'OBJECTS/FURNITURE:';
    if (!empty($objects)) {
        foreach ($objects as $obj) {
            $lines[] = '- ' . $obj;
        }
    } else {
        $lines[] = '- none';
    }

    return implode("\n", $lines);
}

$rows_processed = 0; $rows_updated = 0; $errors = [];

while (true) {
    $sql = "SELECT iPicID, tImage_features FROM inspection_pics WHERE tImage_features IS NOT NULL LIMIT $limit OFFSET $offset";
    $res = $mysqli->query($sql);
    if (!$res || $res->num_rows === 0) break;

    while ($row = $res->fetch_assoc()) {
        $rows_processed++;
        $id = $row['iPicID'];
        $raw = $row['tImage_features'];
        $decoded = @json_decode($raw, true);
        if (!$decoded || !is_array($decoded)) {
            $errors[] = "iPicID $id: not JSON, skipping";
            continue;
        }

        // candidate structured under analysis/structured/root
        $candidate = null;
        if (isset($decoded['analysis']) && is_array($decoded['analysis'])) $candidate = $decoded['analysis'];
        elseif (isset($decoded['structured']) && is_array($decoded['structured'])) $candidate = $decoded['structured'];
        else $candidate = $decoded;

        $block = build_block($candidate);

        if ($apply) {
            // backup original file
            $fname = $backup_dir . DIRECTORY_SEPARATOR . $id . '.json';
            file_put_contents($fname, $raw);

            // update DB with plain text
            $stmt = $mysqli->prepare('UPDATE inspection_pics SET tImage_features = ? WHERE iPicID = ?');
            $stmt->bind_param('si', $block, $id);
            $ok = $stmt->execute();
            if ($ok) $rows_updated++; else $errors[] = "iPicID $id: update failed: " . $mysqli->error;
            $stmt->close();
        } else {
            echo "iPicID $id: would convert to plain text block:\n" . $block . "\n----\n";
        }
    }

    $offset += $limit;
}

echo "Dry-run: " . ($apply ? 'NO' : 'YES') . "\n";
echo "Rows processed: $rows_processed\n";
echo "Rows updated: $rows_updated\n";
if (!empty($errors)) {
    echo "Errors:\n" . implode("\n", $errors) . "\n";
}

$mysqli->close();
?>
