<?php
// Normalize tImage_features JSON and add a 'normalized_text' key containing the multiline feature block
// Dry-run by default. To apply changes, run: php normalize_timage_features.php run

$apply = isset($argv[1]) && $argv[1] === 'run';
$connection = new mysqli('localhost', 'root', '', 'pmg');
if ($connection->connect_error) die('DB connect error: ' . $connection->connect_error . "\n");

$limit = 1000; $offset = 0;
$rows_processed = 0; $rows_updated = 0; $errors = [];

function build_normalized_text($features) {
    // normalize keys to lower-case access convenience
    $f = [];
    foreach ($features as $k => $v) {
        $f[strtolower($k)] = $v;
    }

    $parts = [];

    // helper to stringify list or scalar
    $as_list = function($x) {
        if (is_array($x)) return array_values($x);
        if (is_string($x)) {
            // comma separated?
            if (strpos($x, ',') !== false) return array_map('trim', explode(',', $x));
            return [$x];
        }
        return [];
    };

    // Room type
    if (!empty($f['room']) || !empty($f['room_type'])) {
        $room = $f['room'] ?? $f['room_type'];
        $parts['ROOM TYPE'] = strtoupper(trim((string)$room));
    }

    // Flooring, walls, countertops, cabinetry
    foreach (['flooring', 'walls', 'countertops', 'cabinetry'] as $k) {
        if (!empty($f[$k])) {
            $parts[strtoupper($k)] = trim((string)$f[$k]);
        }
    }

    // Color scheme - may be list or comma string
    if (!empty($f['color_scheme'])) {
        $cs = $f['color_scheme'];
        if (is_array($cs)) $cs = implode(', ', $cs);
        $parts['COLOR SCHEME'] = trim((string)$cs);
    }

    // Lighting, condition, maintenance, perceived size, layout efficiency
    foreach (['lighting','condition','maintenance','perceived size','perceived_size','perceived-size','layout_efficiency','layout efficiency'] as $k) {
        $key = $k;
        // normalize mapping
        $norm = $k;
        $search = str_replace([' ','-'],'', $k);
        // find matching original keys in features
        foreach ($f as $origk => $val) {
            $cmp = str_replace([' ','-'],'', $origk);
            if ($cmp === $search) {
                $normLabel = strtoupper(str_replace('_',' ', $origk));
                $parts[strtoupper($origk)] = is_string($val) ? trim($val) : (is_array($val) ? implode(', ', $val) : "");
            }
        }
    }

    // Objects / furniture
    $objects = [];
    if (!empty($f['objects_detected']) && is_array($f['objects_detected'])) {
        $objects = array_merge($objects, $f['objects_detected']);
    }
    if (!empty($f['objects']) && is_array($f['objects'])) {
        $objects = array_merge($objects, $f['objects']);
    }
    if (!empty($f['furniture']) && is_array($f['furniture'])) {
        $objects = array_merge($objects, $f['furniture']);
    }
    if (!empty($f['objects/furniture']) && is_array($f['objects/furniture'])) {
        $objects = array_merge($objects, $f['objects/furniture']);
    }
    // also check 'notable_details' for object-like strings
    if (!empty($f['notable_details']) && is_array($f['notable_details'])) {
        $objects = array_merge($objects, $f['notable_details']);
    }

    if (!empty($objects)) {
        // normalize strings
        $objects = array_map(function($v){ return trim((string)$v); }, $objects);
        $objects = array_values(array_filter(array_unique($objects)));
        $parts['OBJECTS/FURNITURE'] = $objects;
    }

    // Now build the multiline block like in your example
    $lines = [];
    foreach ($parts as $label => $value) {
        if (is_array($value)) {
            $lines[] = "$label:";
            foreach ($value as $obj) {
                $lines[] = "- " . $obj;
            }
        } else {
            $lines[] = "$label: " . $value;
        }
    }

    return implode("\n", $lines);
}

while (true) {
    $sql = "SELECT iPicID, tImage_features FROM inspection_pics WHERE tImage_features IS NOT NULL LIMIT $limit OFFSET $offset";
    $res = $connection->query($sql);
    if (!$res || $res->num_rows === 0) break;

    while ($row = $res->fetch_assoc()) {
        $rows_processed++;
        $id = $row['iPicID'];
        $raw = $row['tImage_features'];
        $decoded = @json_decode($raw, true);
        if (!$decoded || !is_array($decoded)) {
            // try if raw already is a partial JSON under 'analysis'
            $errors[] = "iPicID $id: tImage_features not valid json";
            continue;
        }

        // attempt to find the best features object (analysis, structured, structured_features)
        $candidate = null;
        if (isset($decoded['analysis']) && is_array($decoded['analysis'])) $candidate = $decoded['analysis'];
        elseif (isset($decoded['structured']) && is_array($decoded['structured'])) $candidate = $decoded['structured'];
        else $candidate = $decoded; // fallback to root

        $normalized = build_normalized_text($candidate);
        if (empty($normalized)) {
            // nothing to do
            continue;
        }

        // add into the JSON under key 'normalized_text'
        $decoded['normalized_text'] = $normalized;

        if ($apply) {
            $new_json = $connection->real_escape_string(json_encode($decoded, JSON_UNESCAPED_UNICODE));
            $upd = $connection->query("UPDATE inspection_pics SET tImage_features = '" . $new_json . "' WHERE iPicID = " . intval($id));
            if ($upd) $rows_updated++; else $errors[] = "iPicID $id: update failed: " . $connection->error;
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

$connection->close();
?>
