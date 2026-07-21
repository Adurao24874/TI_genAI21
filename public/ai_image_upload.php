<?php
// Simple UI to upload an image and run structured analysis (Gemini) for a given property
// Posts the uploaded image server-side to the internal API so the IMAGE_API_KEY is not exposed to clients.

require_once __DIR__ . '/includes/common.php';
header('Content-Type: text/html; charset=utf-8');

// Load IMAGE_API_KEY for internal API call
// Some environments populate credentials into $_ENV via includes/config.inc.php; fall back to that if getenv() misses it
$imageApiKey = getenv('IMAGE_API_KEY') ?: (isset($_ENV['IMAGE_API_KEY']) ? $_ENV['IMAGE_API_KEY'] : '');
$imageApiKey_source = '';
if (!empty(getenv('IMAGE_API_KEY'))) {
    $imageApiKey_source = 'getenv';
} elseif (!empty($_ENV['IMAGE_API_KEY'])) {
    $imageApiKey_source = '_ENV';
} else {
    // Try to parse credentials.env directly as a last-resort fallback
    $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'credentials.env';
    if (is_file($envPath) && is_readable($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $ln) {
            $raw = trim($ln);
            if ($raw === '' || strpos($raw, '#') === 0 || strpos($raw, '=') === false) continue;
            list($k, $v) = array_map('trim', explode('=', $raw, 2));
            $v = trim($v, "\"' ");
            if ($k === 'IMAGE_API_KEY' && $v !== '') {
                $imageApiKey = $v;
                $imageApiKey_source = 'credentials.env';
                break;
            }
        }
    }
}

$notice = '';
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $propertyId = intval($_POST['property_id'] ?? 0);
    $detail = in_array($_POST['detail'] ?? 'full', ['short','full']) ? $_POST['detail'] : 'full';

    if ($propertyId <= 0) {
        $notice = 'Please provide a valid Property ID.';
    } elseif (!isset($_FILES['image']) || empty($_FILES['image']['name'])) {
        $notice = 'Please choose an image file to upload.';
    } elseif (empty($imageApiKey)) {
        $notice = 'Server is not configured with IMAGE_API_KEY. Ask an admin to set it in credentials.env.';
    } else {
        // Prepare a multipart POST to the internal API endpoint
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        // Use current script directory to build the correct API path even if document root isn't the public/ folder
        $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
        $apiUrl = $scheme . '://' . $host . $basePath . '/api/image_ai.php?action=analyze_structured&detail=' . urlencode($detail);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        // Don't verify SSL in dev machines (optional) - comment out in prod
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        // Attach file
        $cfile = curl_file_create($_FILES['image']['tmp_name'], $_FILES['image']['type'], $_FILES['image']['name']);
        $postFields = [
            'property_id' => $propertyId,
            'image' => $cfile,
            'api_key' => $imageApiKey // also send as POST param (server accepts it)
        ];
        // Include debug flag if requested
        if (!empty($_POST['debug'])) {
            $postFields['debug'] = '1';
        }
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);

        // Add API key header as well for robustness
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'X-API-KEY: ' . $imageApiKey
        ]);

        $resp = curl_exec($ch);
        $curlErr = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false || $curlErr) {
            $notice = 'Error calling internal API: ' . htmlspecialchars($curlErr) . ' (HTTP ' . intval($code) . ')';
        } else {
            // Try to decode JSON response
            $decoded = json_decode($resp, true);
            if ($decoded === null) {
                $notice = 'API did not return valid JSON (HTTP ' . intval($code) . '). API URL: ' . htmlspecialchars($apiUrl) . '. Raw response:<br><pre>' . htmlspecialchars($resp) . '</pre>';
            } else {
                $result = $decoded;
            }
        }
    }
}

// Fetch a small list of properties to help pick an ID (optional)
$properties = [];
$rs = @sql_query("SELECT iPropertyID, vComplexName, vLocation FROM property ORDER BY iPropertyID DESC LIMIT 200");
if ($rs) {
    while ($r = sql_fetch_assoc($rs)) {
        $properties[] = $r;
    }
}

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>AI Image Upload - Structured Analysis</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; margin: 20px; }
        .box { max-width: 900px; margin: 0 auto; }
        label { display:block; margin-top:12px; font-weight:600; }
        input[type=file] { margin-top:6px; }
        .notice { padding:10px; border-radius:4px; background:#fff6d6; margin-top:12px; }
        pre { background:#f5f5f5; padding:12px; overflow:auto; }
        .success { background:#e6ffed; border:1px solid #b7f0c9; padding:10px; border-radius:4px; }
    </style>
</head>
<body>
<div class="box">
    <h1>AI Image Upload (Structured Analysis)</h1>
    <p>Upload a property image and attach it to a <strong>Property ID</strong>. The image will be analyzed using Gemini (server-side) and stored along with generated embeddings linked to that property.</p>

    <?php if ($notice): ?>
        <div class="notice"><?= $notice ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <label for="property_id">Property ID</label>
        <input name="property_id" id="property_id" type="number" value="<?= isset($_POST['property_id']) ? intval($_POST['property_id']) : '' ?>" required>

        <label for="image">Image file</label>
        <input name="image" id="image" type="file" accept="image/*" required>

        <label for="detail">Detail level</label>
        <select name="detail" id="detail">
            <option value="full" <?= (isset($_POST['detail']) && $_POST['detail']=='full') ? 'selected' : '' ?>>Full (detailed)</option>
            <option value="short" <?= (isset($_POST['detail']) && $_POST['detail']=='short') ? 'selected' : '' ?>>Short (brief)</option>
        </select>

        <label for="debug" style="margin-top:8px; font-weight:600;">Enable debug</label>
        <input type="checkbox" name="debug" id="debug" value="1" <?= (isset($_POST['debug']) && $_POST['debug']) ? 'checked' : '' ?>>

        <div style="margin-top:12px;">
            <button type="submit">Analyze Image</button>
        </div>
    </form>

    <?php if (!empty($properties)): ?>
        <h3>Recent properties (helpful IDs)</h3>
        <ul>
            <?php foreach ($properties as $p): ?>
                <li><?= intval($p['iPropertyID']) ?> - <?= htmlspecialchars($p['vComplexName'] ?: $p['vLocation']) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($result !== null): ?>
        <h2>API Response</h2>
        <?php if (isset($result['status']) && $result['status'] === 'success'): ?>
            <div class="success">
                <p><strong>Analysis Successful</strong></p>
                <p>Property: <?= intval($result['property_id'] ?? 0) ?> &nbsp;&nbsp; File: <?= htmlspecialchars($result['file'] ?? '') ?> &nbsp;&nbsp; Pic ID: <?= intval($result['pic_id'] ?? 0) ?></p>
            </div>
            <h3>Feature Summary / Structured</h3>
            <pre><?= htmlspecialchars(json_encode($result['structured'] ?? $result, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)) ?></pre>
            <?php if (!empty($result['feature_summary'])): ?>
                <h3>Feature Summary (normalized)</h3>
                <pre><?= htmlspecialchars($result['feature_summary']) ?></pre>
            <?php endif; ?>
            <h3>Embedding Status</h3>
            <pre><?= htmlspecialchars(json_encode($result['embeddings_generated'] ?? [], JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)) ?></pre>
        <?php else: ?>
            <div class="notice">
                <strong>Error:</strong>
                <pre><?= htmlspecialchars(json_encode($result, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)) ?></pre>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <hr>
    <p style="font-size:0.9em;color:#666">Note: This page posts the image to the server-side internal API so your IMAGE_API_KEY is not exposed to the browser.</p>
</div>
</body>
</html>
