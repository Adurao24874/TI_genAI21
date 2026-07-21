<?php
/**
 * Unified Image AI API (ported from Python imgapp.py)
 * 
 * This API provides image analysis capabilities for property management:
 * - Analyzes uploaded property images using AI/ML models
 * - Stores analysis results in database
 * - Generates feature summaries for properties
 * - Supports both simple and structured analysis modes
 * 
 * Endpoints via ?action=... or POST JSON {action: ...}
 * Requires GEMINI_API_KEY and IMAGE_API_KEY environment variables
 * 
 * Available Actions:
 * - analyze_structured: Detailed structured analysis (Gemini-only)
 * - list_properties: Get all properties
 * - property_detail: Get specific property details
 * - property_analysis: Get property analysis data
 * - rebuild_feature_summary: Rebuild feature summary from existing data
 * - batch_analyze_images: Analyze multiple images at once
 * - mobile_analyze: Mobile-friendly image analysis
 */

// Include database helpers and common functions
$includesPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'common.php';
if (file_exists($includesPath)) {
    require_once $includesPath; 
} else {
    // Fallback for different working directories
    require_once "../includes/common.php"; 
}

// Set JSON response header for all API responses
header('Content-Type: application/json');

// Initialize $jsonIn early so static analyzers and functions can reference it safely
$jsonIn = null;

// ===============================
// ENVIRONMENT SETUP & CONFIGURATION
// ===============================

// Polyfill for str_contains function (PHP < 8.0 compatibility)
if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle){ return $needle !== '' && strpos($haystack, $needle) !== false; }
}

// Load GEMINI_API_KEY from credentials.env if not already set in environment
if (!getenv('GEMINI_API_KEY')) {
    $envPath = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'credentials.env'; // project root
    if (is_file($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $ln) {
            if (strpos(ltrim($ln), '#') === 0) continue; // skip comment lines
            if (!str_contains($ln, '=')) continue; // skip malformed lines
            list($k, $v) = array_map('trim', explode('=', $ln, 2));
            if ($k === '') continue; // skip empty keys
            $v = trim($v, "\"' "); // remove quotes and whitespace
            if ($k === 'AWS_SUPPRESS_PHP_DEPRECATION_WARNING') continue; // skip malformed example line
            if (!getenv($k)) { putenv($k.'='.$v); $_ENV[$k]=$v; } // set if not already defined
        }
    }
}

// Load IMAGE_API_KEY from credentials.env if not already set in environment
// This key is required for API authentication
if (!getenv('IMAGE_API_KEY')) {
    $envPath = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'credentials.env';
    if (is_file($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $ln) {
            if (strpos(ltrim($ln), '#') === 0) continue; // skip comment lines
            if (!str_contains($ln, '=')) continue; // skip malformed lines
            list($k, $v) = array_map('trim', explode('=', $ln, 2));
            if ($k === '') continue; // skip empty keys
            $v = trim($v, "\"' "); // remove quotes and whitespace
            if ($k === 'IMAGE_API_KEY') { putenv($k.'='.$v); $_ENV[$k]=$v; } // set IMAGE_API_KEY specifically
        }
    }
}

// Define path constants for image storage
// INSPECTION_IMAGE_PATH: Final storage location for processed inspection images
if (!defined('INSPECTION_IMAGE_PATH')) {
    define('INSPECTION_IMAGE_PATH', rtrim(dirname(__DIR__), "\/\\") . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'inspection_images' . DIRECTORY_SEPARATOR);
}
if (!is_dir(INSPECTION_IMAGE_PATH)) @mkdir(INSPECTION_IMAGE_PATH, 0755, true);

// IMG_UPLOAD_PATH: Temporary staging area for incoming image uploads
if (!defined('IMG_UPLOAD_PATH')) {
    define('IMG_UPLOAD_PATH', rtrim(dirname(__DIR__), "\/\\") . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'img_upload' . DIRECTORY_SEPARATOR);
}
if (!is_dir(IMG_UPLOAD_PATH)) @mkdir(IMG_UPLOAD_PATH, 0755, true);

// ===============================
// UTILITY HELPER FUNCTIONS
// ===============================

/**
 * Get environment variable with default fallback
 * @param string $k Environment variable key
 * @param string $d Default value if not found
 * @return string Environment variable value or default
 */
function envv($k, $d=''){ $v=getenv($k); return ($v!==false && $v!=='')?$v:$d; }

/**
 * Exit with JSON response and HTTP status code
 * @param array $arr Response data array
 * @param int $code HTTP status code (default: 200)
 */
function json_exit($arr, $code=200){ http_response_code($code); echo json_encode($arr, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE); exit; }

/**
 * JSON-safe database input function that escapes SQL without HTML entities
 * Use this for JSON data to avoid corrupting quotes with htmlspecialchars
 * @param string $string Input string
 * @return string SQL-escaped string without HTML entity conversion
 */
function db_input_json($string) {
    // Apply XSS protection but don't convert HTML entities for JSON
    $string = CheckForXSS($string);
    // Only escape SQL characters, don't use htmlspecialchars for JSON
    return addslashes($string);
}

// ===============================
// API AUTHENTICATION
// ===============================

/**
 * Require valid API key for secure access
 * Validates IMAGE_API_KEY from multiple sources:
 * - HTTP header: X-API-KEY
 * - Query parameter: api_key
 * - POST form field: api_key  
 * - JSON payload: api_key
 * 
 * Exits with 401 error if invalid or missing
 */
function require_api_key(){
    global $jsonIn;
    $expected = envv('IMAGE_API_KEY');
    
    // Check if server-side API key is configured
    if($expected === ''){
        json_exit(['status'=>'error','error'=>'Server IMAGE_API_KEY not configured. Set IMAGE_API_KEY in credentials.env or environment.'],500);
    }
    
    // Try to get client API key from various sources
    $client = null;
    $source = 'none';
    
    if(isset($_SERVER['HTTP_X_API_KEY'])) { 
        $client = trim($_SERVER['HTTP_X_API_KEY']); 
        $source = 'HTTP_X_API_KEY header';
    }
    if(!$client && isset($_GET['api_key'])) { 
        $client = trim($_GET['api_key']); 
        $source = 'GET parameter';
    }
    if(!$client && isset($_POST['api_key'])) { 
        $client = trim($_POST['api_key']); 
        $source = 'POST field';
    }
    if(!$client && is_array($jsonIn) && isset($jsonIn['api_key'])) { 
        $client = trim($jsonIn['api_key']); 
        $source = 'JSON payload';
    }
    
    // Debug information for troubleshooting
    if($client === null || $client === '' || $client !== $expected){
        $debug_info = [
            'expected_key' => $expected,
            'received_key' => $client,
            'source' => $source,
            'available_headers' => [],
            'available_get' => array_keys($_GET),
            'available_post' => array_keys($_POST)
        ];
        
        // Add header information for debugging
        foreach($_SERVER as $key => $value) {
            if(strpos($key, 'HTTP_') === 0) {
                $debug_info['available_headers'][$key] = $value;
            }
        }
        
        json_exit([
            'status'=>'error',
            'error'=>'Invalid or missing API key',
            'debug' => $debug_info
        ], 401);
    }
    return true;
}

// ===============================
// EMBEDDING WORKER MANAGEMENT
// ===============================

/**
 * Check if embedding worker is running and start if needed
 * @return bool True if worker is running or successfully started
 */
function ensure_embedding_worker_running() {
    $toolsDir = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'tools';
    $lockFile = $toolsDir . DIRECTORY_SEPARATOR . 'worker.lock';
    $pidFile = $toolsDir . DIRECTORY_SEPARATOR . 'worker.pid';
    
    error_log("Checking if embedding worker is running...");
    
    // Check if worker is already running via lock file
    if (file_exists($lockFile) && file_exists($pidFile)) {
        $pid = trim(file_get_contents($pidFile));
        if ($pid && is_numeric($pid)) {
            // Check if process is actually running (Windows)
            $output = shell_exec("tasklist /FI \"PID eq $pid\" 2>NUL");
            if ($output && strpos($output, $pid) !== false) {
                error_log("Worker already running with PID: $pid");
                return true; // Worker is running
            } else {
                // Stale lock files, clean them up
                error_log("Cleaning up stale lock files for PID: $pid");
                @unlink($lockFile);
                @unlink($pidFile);
            }
        }
    }
    
    // No worker running, start the managed worker
    error_log("No worker running, starting new worker...");
    $workerScript = $toolsDir . DIRECTORY_SEPARATOR . 'embed_queue_worker_managed.php';
    if (!file_exists($workerScript)) {
        error_log("Managed worker script not found: " . $workerScript);
        // Fallback to standalone worker
        $workerScript = $toolsDir . DIRECTORY_SEPARATOR . 'embed_queue_worker_standalone.php';
        if (!file_exists($workerScript)) {
            error_log("No worker script found");
            return false;
        }
    }
    
    // Start worker in background (Windows)
    $cmd = 'start /B php "' . $workerScript . '"';
    error_log("Executing command: $cmd");
    pclose(popen($cmd, 'r'));
    
    error_log("Started embedding worker: " . basename($workerScript));
    return true;
}

/**
 * Check if any embedding worker is currently running
 * @return bool
 */
function is_worker_running() {
    // Quick check for any PHP processes that might be workers
    $output = shell_exec('tasklist /FI "IMAGENAME eq php.exe" 2>NUL');
    if ($output && strpos($output, 'php.exe') !== false) {
        // Additional check for lock files
        $toolsDir = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'tools';
        $lockFile = $toolsDir . DIRECTORY_SEPARATOR . 'worker.lock';
        if (file_exists($lockFile)) {
            return true;
        }
        // If PHP processes exist but no lock file, assume something is running
        return true;
    }
    return false;
}

/**
 * Process embedding inline as a failsafe
 * @param int $iPicID
 * @param string $text
 * @return bool
 */
function process_embedding_inline($iPicID, $text) {
    try {
        error_log("Processing embedding inline for iPicID: $iPicID");
        
        // Call Python script directly
        $pythonScript = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'compute_clip_text_embedding.py';
        $cmd = 'python "' . $pythonScript . '"';
        
        $descriptorspec = array(
            0 => array("pipe", "r"),
            1 => array("pipe", "w"),
            2 => array("pipe", "w")
        );
        
        $process = proc_open($cmd, $descriptorspec, $pipes);
        
        if (is_resource($process)) {
            fwrite($pipes[0], $text);
            fclose($pipes[0]);
            
            $embedding_output = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            
            $return_value = proc_close($process);
            
            if ($return_value === 0 && !empty($embedding_output)) {
                $embedding_data = json_decode($embedding_output, true);
                if ($embedding_data && isset($embedding_data['embedding'])) {
                    $embedding_blob = json_encode($embedding_data['embedding']);
                    
                    // Update database directly
                    $sql = "UPDATE inspection_pics SET bImage_embedding = '" . db_input_json($embedding_blob) . "' WHERE iPicID = " . intval($iPicID);
                    safe_sql($sql);
                    
                    error_log("Successfully processed embedding inline for iPicID: $iPicID");
                    return true;
                }
            }
        }
        
        error_log("Failed to process embedding inline for iPicID: $iPicID");
        return false;
        
    } catch (Exception $e) {
        error_log("Exception in inline embedding processing: " . $e->getMessage());
        return false;
    }
}

/**
 * Trigger worker startup when job files are created
 * @param string $queueDir Directory containing job files
 */
function trigger_worker_on_job_creation($queueDir) {
    // Use a simple, reliable approach - just run the worker
    error_log("Auto-starting embedding worker for new job files...");
    
    $toolsDir = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'tools';
    $workerScript = $toolsDir . DIRECTORY_SEPARATOR . 'embed_queue_worker_simple.php';
    
    if (file_exists($workerScript)) {
        // Run the simple worker directly - it will process jobs and exit
        $cmd = 'php "' . $workerScript . '"';
        error_log("Running worker: $cmd");
        
        // Run in background
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Windows
            pclose(popen('start /B ' . $cmd, 'r'));
        } else {
            // Unix/Linux
            exec($cmd . ' > /dev/null 2>&1 &');
        }
        
        error_log("Simple worker started");
    } else {
        error_log("Simple worker script not found: $workerScript");
    }
}

// ===============================
// DATABASE HELPER FUNCTIONS
// ===============================

/**
 * Execute SQL query with error handling and logging
 * Uses existing UpdateLog function if available for error tracking
 * @param string $sql SQL query to execute
 * @return resource|bool Query result or false on failure
 */
function safe_sql($sql){
    global $CON;
    
    // Execute query with exception handling
    try {
        $res = mysqli_query($CON, $sql);
    } catch (mysqli_sql_exception $e) {
        // Log exception if UpdateLog function is available
        if(function_exists('UpdateLog')){
            UpdateLog('sql_errors.txt', date('c').",".$_SERVER['PHP_SELF'].",\"".str_replace("\n","\\n",$sql)."\" Exception: ". $e->getMessage() ."\n");
        }
        return false;
    }

    // Check for query execution errors
    if($res === false){
        // Log MySQL errors if UpdateLog function is available
        if(function_exists('UpdateLog')){
            UpdateLog('sql_errors.txt', date('c').",".$_SERVER['PHP_SELF'].",\"".str_replace("\n","\\n",$sql)."\" Error: ".mysqli_error($CON)."\n");
        }
        return false;
    }
    return $res;
}

/**
 * Database transaction management functions
 * Provides atomic operations for data consistency
 */
function db_begin(){ global $CON; @mysqli_query($CON,'START TRANSACTION'); }
function db_commit(){ global $CON; @mysqli_query($CON,'COMMIT'); }
function db_rollback(){ global $CON; @mysqli_query($CON,'ROLLBACK'); }

/**
 * Extract first complete JSON object from text
 * Useful for parsing AI responses that may contain extra text
 * @param string $text Input text containing JSON
 * @return string|null First JSON object found or null if none
 */
function extract_first_json_block($text){
    $start=strpos($text,'{');
    if($start===false) return null;
    
    $depth=0;
    $len=strlen($text);
    
    // Parse character by character to find matching braces
    for($i=$start;$i<$len;$i++){
        $c=$text[$i];
        if($c=='{') $depth++;
        elseif($c=='}'){
            $depth--;
            if($depth===0) return substr($text,$start,$i-$start+1); // Complete JSON found
        }
    }
    return null; // Unclosed JSON
}

/**
 * Clean model stdout and format into a human-readable feature block.
 * Removes common noise (python-dotenv warnings, code fences), attempts to
 * parse JSON or Python-style lists, and falls back to simple line/CSV
 * splitting. Returns a plain text block with headers and bulleted items.
 *
 * @param string $text Raw model stdout
 * @return string Formatted human-readable feature block
 */
function clean_and_format_model_output($text){
    if(!is_string($text) || trim($text)==='') return '';
    $s = $text;

    // Remove any python-dotenv single-line warnings more robustly
    $s = preg_replace('/^python-dotenv.*(?:\r?\n)?/mi','', $s);

    // Strip common noise lines (warnings, env prints, empty lines)
    $lines = preg_split('/\r?\n/', trim($s));
    $cleanLines = [];
    foreach($lines as $ln){
        $t = trim($ln);
        if($t==='' ) continue;
        // skip lines that obviously look like warnings or stack traces
        if(preg_match('/^(warning:|traceback|error:|\[\d+m)/mi',$t)) continue;
        $cleanLines[] = $t;
    }
    $s = implode("\n", $cleanLines);

    // Remove markdown code fences
    $s = preg_replace('/^```(?:json)?\s*/i','',$s);
    $s = preg_replace('/\s*```\s*$/','',$s);

    // If output appears to contain JSON, try to decode and use existing JSON path
    $trim = trim($s);
    if($trim!=='' && ($trim[0]=='{' || $trim[0]=='[')){
        $decoded = json_decode($trim, true);
        if(json_last_error() === JSON_ERROR_NONE){
            // reuse earlier JSON handling for structured objects
            $outLines = [];
            $isAssoc = array_keys($decoded) !== range(0, count($decoded)-1);
            if($isAssoc){
                foreach($decoded as $k=>$v){
                    $k2 = strtoupper($k);
                    if(is_array($v)){
                        $outLines[] = $k2.':';
                        foreach($v as $it) $outLines[] = '- '.trim(is_string($it)?$it:json_encode($it));
                    } else {
                        $vstr = trim(is_string($v)?$v:json_encode($v));
                        if($vstr!=='') $outLines[] = $k2.': '.$vstr;
                    }
                }
            } else {
                $outLines[] = 'FEATURES DETECTED:';
                foreach($decoded as $it) $outLines[] = '- '.trim(is_string($it)?$it:json_encode($it));
            }
            $out = implode("\n", $outLines);
            if(strlen($out)>14000) $out = substr($out,0,13997).'...';
            return $out;
        }
        // fall through if JSON decode failed
    }

    // Parse by section headers. Keep order as seen.
    $lines = preg_split('/\r?\n/', $s);
    $sections = [];
    $current = 'GENERAL';
    foreach($lines as $ln){
        $ln = trim($ln);
        if($ln==='') continue;

        // Remove any leading bullets/hyphens (including nested '- -')
        $lnNoBullet = preg_replace('/^[\-\*\s]+/','',$ln);

        // If line looks like a header only (ALL CAPS with trailing colon or known header keywords)
        if(preg_match('/^([A-Z0-9 \/\-]+):\s*$/', $ln) || preg_match('/^(ROOM TYPE|FEATURES DETECTED|OBJECTS|OBJECTS\/FURNITURE|MATERIALS|CONDITION|QUALITY|LIGHTING|SIZE|NOTABLE DETAILS|VIEWS|SURROUNDINGS|NATURE|ANIMALS|NOTABLE|VIEWS \/ SURROUNDINGS)\b/i',$ln)){
            $hdr = strtoupper(rtrim($ln, ': '));
            $current = $hdr;
            if(!isset($sections[$current])) $sections[$current]=[];
            continue;
        }

        // If line is KEY: VALUE form, map key into a header and value as its item
        if(preg_match('/^([A-Za-z0-9 \/\-]+):\s*(.+)$/', $lnNoBullet, $m)){
            $key = strtoupper(trim($m[1]));
            $val = trim($m[2]);
            // Normalize some keys to preferred section names
            $map = [
                'ROOM TYPE' => 'ROOM TYPE',
                'OBJECTS' => 'OBJECTS/FURNITURE',
                'FURNITURE' => 'OBJECTS/FURNITURE',
                'MATERIALS' => 'MATERIALS',
                'NOTABLE DETAILS' => 'NOTABLE DETAILS',
                'VIEWS / SURROUNDINGS' => 'VIEWS / SURROUNDINGS',
                'VIEWS' => 'VIEWS / SURROUNDINGS',
                'NATURE / ANIMALS' => 'NATURE / ANIMALS',
                'NATURE' => 'NATURE / ANIMALS',
                'ANIMALS' => 'NATURE / ANIMALS',
            ];
            $hdr = isset($map[$key]) ? $map[$key] : $key;
            if(!isset($sections[$hdr])) $sections[$hdr] = [];
            if($val!=='') $sections[$hdr][] = $val;
            continue;
        }

        // Otherwise treat as an item under current section
        if(!isset($sections[$current])) $sections[$current]=[];
        $sections[$current][] = $lnNoBullet;
    }

    $linesOut = [];
    // If ROOM TYPE exists and is single-value, put it at top in compact form
    if(isset($sections['ROOM TYPE']) && count($sections['ROOM TYPE'])>0){
        $linesOut[] = 'ROOM TYPE: '.implode('; ', $sections['ROOM TYPE']);
        unset($sections['ROOM TYPE']);
    }

    // Preserve the order of sections as discovered
    foreach($sections as $sec=>$items){
        // Skip empty sections
        if(empty($items)) continue;
        $linesOut[] = $sec.':';
        foreach($items as $it){
            $it = trim($it);
            if($it==='') continue;
            $linesOut[] = '- '. $it;
        }
    }

    // If still empty (we couldn't parse anything), fall back to old newline/comma split
    if(empty($linesOut)){
        $cand = preg_split('/\r?\n/', $s);
        $items = [];
        foreach($cand as $c){
            $c = trim($c);
            if($c==='') continue;
            $items[] = $c;
            if(count($items)>=12) break;
        }
        if(empty($items)){
            $parts = preg_split('/,\s*/', $s);
            foreach($parts as $p){ $p=trim($p); if($p!=='') $items[]=$p; if(count($items)>=12) break; }
        }
        if($items){
            $linesOut[] = 'FEATURES DETECTED:';
            foreach($items as $it) $linesOut[] = '- '. $it;
        }
    }

    $out = implode("\n", $linesOut);
    if(strlen($out)>14000) $out = substr($out,0,13997).'...';
    return $out;
}

// ===============================
// FEATURE SUMMARY GENERATION
// ===============================
// These functions are essential for generating property.feature_summary
// They process AI analysis results into structured, readable summaries

/**
 * Build comprehensive feature summary from analysis objects
 * Converts raw AI analysis data into structured text summary for property listings
 * 
 * @param array $featureObjs Array of feature analysis objects from AI
 * @return string Formatted feature summary text (max 15000 chars)
 */
function build_feature_summary($featureObjs){
    if(!$featureObjs||!is_array($featureObjs)) return '';
    
    // Filter out subjective/uncertain language for cleaner summaries
    $subjective = ['likely','appears','appeared','appearing','seems','seemed','maybe','probably','possibly','apparently','potentially','roughly','approximately','around','somewhat','rather','quite','generally','overall'];
    
    // Define scalar field mappings (single values)
    $scalar_fields=[
        ['flooring','FLOORING'],
        ['walls','WALLS'],
        ['countertops','COUNTERTOPS'],
        ['cabinetry','CABINETRY'],
        ['design_style','STYLE'],
        ['color_scheme','COLOR SCHEME'],
        ['lighting','LIGHTING'],
        ['overall_condition','CONDITION'],
        ['maintenance_level','MAINTENANCE'],
        ['estimated_age','ESTIMATED AGE'],
        ['perceived_size','PERCEIVED SIZE'],
        ['layout_efficiency','LAYOUT EFFICIENCY']
    ];
    
    // Define list field mappings (array values)
    $list_map=[ 
        'property_features'=>'FEATURES DETECTED',
        'features'=>'FEATURES DETECTED',
        'objects_detected'=>'OBJECTS/FURNITURE',
        'objects'=>'OBJECTS/FURNITURE',
        'furniture'=>'OBJECTS/FURNITURE',
        'amenities'=>'AMENITIES',
        'architectural_features'=>'ARCHITECTURAL FEATURES',
        'value_indicators'=>'VALUE INDICATORS',
        'views_surroundings'=>'VIEWS / SURROUNDINGS',
        'nature_greenery_animals'=>'NATURE / GREENERY / ANIMALS',
        'notable_details'=>'NOTABLE DETAILS',
        'exterior_features'=>'EXTERIOR FEATURES'
    ];
    
    // Fields to exclude from summary
    $excluded=['overall_assessment','assessment','conclusion'];
    
    $lines=[];
    
    // Process each feature object
    foreach($featureObjs as $feat){
        if(!is_array($feat)) continue;
        
        $block=[];
        $flat=$feat;
        
        // Flatten nested objects (materials_finishes, style_design, etc.)
        foreach(['materials_finishes','style_design','condition_assessment','size_layout'] as $nk){
            if(isset($feat[$nk]) && is_array($feat[$nk])){
                foreach($feat[$nk] as $k=>$v){
                    if(!isset($flat[$k])) $flat[$k]=$v;
                }
            }
        }
        
        // Add room type if available
        $rt= isset($flat['room_type'])?$flat['room_type']: (isset($flat['room'])?$flat['room']:'');
        if(is_string($rt)&&trim($rt)!=='') $block[]='ROOM TYPE: '.trim($rt);
        
        // Process scalar fields (single values)
        foreach($scalar_fields as $sf){
            list($k,$lab)=$sf;
            if(isset($flat[$k]) && (is_string($flat[$k])||is_numeric($flat[$k]))){
                $val=trim(strval($flat[$k]));
                if($val!==''){
                    // Split on sentence endings and filter out subjective language
                    $sentences=preg_split('/[.;!]/',$val);
                    $allParts=[];
                    foreach($sentences as $sentence){
                        $parts=preg_split('/\s+/',trim($sentence));
                        $allParts=array_merge($allParts,$parts);
                    }
                    $filtered=[];
                    foreach($allParts as $p){
                        $pl=strtolower(trim($p,',.'));
                        if($pl!=='' && !in_array($pl,$subjective)) $filtered[]=$p;
                    }
                    if(count($filtered)>6) $filtered=array_slice($filtered,0,6); // Limit length
                    $sv=trim(implode(' ',$filtered),',;:');
                    if($sv!=='') $block[]="$lab: $sv";
                }
            }
        }
        
        // Process list fields (arrays)
        foreach($list_map as $k=>$header){
            if(in_array($k,$excluded)) continue;
            if(!isset($feat[$k])) continue;
            
            $val=$feat[$k];
            $items=[];
            
            if(is_array($val)){
                foreach($val as $it){
                    if((is_string($it)||is_numeric($it)) && trim($it)!=='') $items[]=trim((string)$it);
                }
            } elseif(is_string($val)&&trim($val)!==''){ 
                $items[]=trim($val); 
            }
            
            if($items){
                $block[]=$header.':';
                foreach($items as $it) $block[]='- '.$it;
            }
        }
        
        // Add this feature block to overall summary
        if($block){ 
            $lines=array_merge($lines,$block,['']); // Add empty line separator
        }
    }
    
    // Combine all lines and limit total length
    $summary=trim(implode("\n",$lines));
    if(strlen($summary)>15000) $summary=substr($summary,0,14997).'...';
    
    return $summary;
}

/**
 * Parse legacy text-based analysis results into structured format
 * Converts older plain text analysis into standardized array structure
 * 
 * @param string $text Plain text analysis result
 * @return array Structured analysis data
 */
function parse_legacy_text_analysis($text){
    // Initialize sections for structured data
    $sections=['room_type'=>null,'property_features'=>[],'objects_detected'=>[],'amenities'=>[],'notable_details'=>[],'views_surroundings'=>[],'nature_greenery_animals'=>[]];
    $current=null;
    $lines=preg_split('/\r?\n/',$text);
    
    // Map text headers to array keys
    $map=['ROOM TYPE'=>'room_type','FEATURES DETECTED'=>'property_features','OBJECTS/FURNITURE'=>'objects_detected','AMENITIES'=>'amenities','NOTABLE DETAILS'=>'notable_details','VIEWS / SURROUNDINGS'=>'views_surroundings','NATURE / GREENERY / ANIMALS'=>'nature_greenery_animals'];
    
    foreach($lines as $raw){
        $line=trim($raw);
        if($line==='') continue;
        
        $upper=strtoupper($line);
        
        // Check for section headers (lines with colons)
        if(strpos($line,':')!==false){
            $prefix=strtoupper(trim(strtok($line,':')));
            if(isset($map[$prefix])){
                $current=$map[$prefix];
                if($current==='room_type'){
                    // Extract room type value after colon
                    $val=trim(substr($line,strlen($prefix)+1));
                    if($val!=='') $sections['room_type']=strtolower($val);
                }
                continue;
            }
        }
        
        // Process content under current section
        if($current){
            if(strpos($line,'-')===0){
                // Handle bulleted list items
                $item=trim(ltrim($line,'- '));
                if($item!==''){
                    if(is_array($sections[$current])) $sections[$current][]=$item;
                    elseif($current==='room_type' && !$sections['room_type']) $sections['room_type']=strtolower($item);
                }
            } else {
                // Handle plain text items
                if(is_array($sections[$current])) $sections[$current][]=$line;
                elseif($current==='room_type' && !$sections['room_type']) $sections['room_type']=strtolower($line);
            }
        }
    }
    
    // Limit array sizes to prevent oversized results
    foreach($sections as $k=>$v){
        if(is_array($v) && count($v)>50) $sections[$k]=array_slice($v,0,50);
    }
    
    return $sections;
}

/**
 * Normalize analysis results to consistent structure
 * Handles both new structured results and legacy text-based results
 * 
 * @param mixed $res Analysis result (array or string)
 * @return array Normalized structured analysis data
 */
function normalize_analysis_result($res){
    if(is_array($res)){
        // If already structured but has raw_text, parse that too
        if(isset($res['raw_text']) && is_string($res['raw_text'])){
            $parsed=parse_legacy_text_analysis($res['raw_text']);
            return $parsed + ['raw_text'=>$res['raw_text']]; // Merge parsed data with original
        }
        return $res; // Already structured
    }
    
    // Handle string/text results
    if(is_string($res)) return parse_legacy_text_analysis($res);
    
    // Fallback for other types
    return ['raw_text'=>strval($res)];
}

/**
 * Append new feature analysis to existing property summary
 * Updates the property.feature_summary field with new analysis data
 * 
 * @param int $propertyId Property ID to update
 * @param array $newObjs Array of new analysis objects to append
 * @return string Updated combined feature summary
 */
function append_feature_summary($propertyId, $newObjs){
    if(!$propertyId) return '';
    
    // Generate summary block from new analysis objects
    $newBlock=build_feature_summary($newObjs);
    if($newBlock==='') return '';
    
    $propertyId=intval($propertyId);
    $existing='';
    
    // Get existing feature summary from database
    $rs=sql_query("SELECT feature_summary FROM property WHERE iPropertyID=".$propertyId." LIMIT 1");
    if($rs && $r=sql_fetch_assoc($rs)){
        $existing=$r['feature_summary']??'';
    }
    
    // Combine existing and new content
    $combined=$existing? rtrim($existing)."\n\n".$newBlock : $newBlock;

    // Limit total length to prevent database issues
    if(strlen($combined)>15000) $combined=substr($combined,0,14997).'...';

    // Upsert into property_inspection_speech_clubbed.feature_summary
    global $CON;
    db_begin();
    $escaped_summary = mysqli_real_escape_string($CON, $combined);
    // Check if a row already exists for this property
    $check = sql_query("SELECT iClubID, feature_summary FROM property_inspection_speech_clubbed WHERE iPropertyID=".$propertyId." LIMIT 1");
    if($check && $row = sql_fetch_assoc($check)){
        $clubId = intval($row['iClubID']);
        $existing_text = $row['feature_summary'] ?? '';
        $new_text = $existing_text ? rtrim($existing_text)."\n\n".$escaped_summary : $escaped_summary;
        $ok = safe_sql("UPDATE property_inspection_speech_clubbed SET feature_summary='".mysqli_real_escape_string($CON,$new_text)."' WHERE iClubID=".$clubId);
        if($ok) db_commit(); else { db_rollback(); }
    } else {
        // Insert new row
        $ins = safe_sql("INSERT INTO property_inspection_speech_clubbed (iPropertyID, feature_summary, last_embedding_update, cStatus) VALUES (".$propertyId.", '".$escaped_summary."', NOW(), 'A')");
        if($ins) db_commit(); else { db_rollback(); }
    }

    return $combined;
}

// ===============================
// AI ANALYSIS FUNCTIONS  
// ===============================

/**
 * Generate CLIP embedding for an image
 * Calls Python script to compute CLIP embedding vector
 * 
 * @param string $imagePath Full path to image file
 * @return array|null Embedding array or null on failure
 */
function generate_clip_embedding($imagePath){
    // Locate the Python embedding script
    $pythonScript = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'compute_image_embedding.py';
    if (!file_exists($pythonScript)) {
        error_log("CLIP embedding script not found at: $pythonScript");
        return null;
    }

    // Locate virtual environment Python
    $venvPython = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . '.venv' . DIRECTORY_SEPARATOR . 'Scripts' . DIRECTORY_SEPARATOR . 'python.exe';
    $pythonExe = file_exists($venvPython) ? $venvPython : 'python';

    // Prepare shell command with escaped arguments
    $escapedImagePath = escapeshellarg($imagePath);
    $escapedScript = escapeshellarg($pythonScript);
    $escapedPython = escapeshellarg($pythonExe);

    // Execute Python script - redirect stderr to null to avoid mixing with JSON output
    $command = "$escapedPython $escapedScript $escapedImagePath 2>nul";
    $output = shell_exec($command);

    if ($output === null || trim($output) === '') {
        error_log("Failed to execute CLIP embedding script or got empty output");
        return null;
    }

    // Extract JSON from output (in case there are any stray characters)
    $output = trim($output);
    
    // Find the first { and last } to extract JSON
    $jsonStart = strpos($output, '{');
    $jsonEnd = strrpos($output, '}');
    
    if ($jsonStart !== false && $jsonEnd !== false && $jsonEnd > $jsonStart) {
        $jsonStr = substr($output, $jsonStart, $jsonEnd - $jsonStart + 1);
    } else {
        $jsonStr = $output;
    }

    // Parse JSON response from Python script
    $result = json_decode($jsonStr, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("CLIP embedding script output was not valid JSON: " . substr($output, 0, 200));
        return null;
    }

    return $result;
}

/**
 * Append CLIP embedding to property's embedding_club field
 * Maintains a JSON array of all CLIP embeddings for the property
 * 
 * @param int $propertyId Property ID
 * @param array $embedding CLIP embedding vector (512-dimensional array)
 * @return bool Success status
 */
function append_to_embedding_club($propertyId, $embedding){
    $propertyId = intval($propertyId);
    if(!$propertyId || !is_array($embedding)) return false;

    // Fetch existing embedding_club data
    $clubRs = sql_query("SELECT iClubID, embedding_club FROM property_inspection_speech_clubbed WHERE iPropertyID=$propertyId LIMIT 1");
    
    if($clubRs && $clubRow = sql_fetch_assoc($clubRs)){
        // Update existing record
        $clubId = intval($clubRow['iClubID']);
        $existing = $clubRow['embedding_club'];
        $arr = [];
        
        // Parse existing embeddings
        if($existing && $existing!='' && $existing!='NULL'){
            $tmp = json_decode($existing, true);
            if(is_array($tmp)) $arr = $tmp;
        }
        
        // Append new embedding
        $arr[] = $embedding;
        $newClub = db_input_json(json_encode($arr));
        safe_sql("UPDATE property_inspection_speech_clubbed SET embedding_club='".$newClub."', last_embedding_update=NOW() WHERE iClubID=".$clubId);
    } else {
        // Create new record
        $arr = [$embedding];
        $newClub = db_input_json(json_encode($arr));
        safe_sql("INSERT INTO property_inspection_speech_clubbed (iPropertyID, embedding_club, last_embedding_update, cStatus) VALUES (".$propertyId.", '".$newClub."', NOW(), 'A')");
    }
    
    return true;
}

/**
 * Append CLIP embedding to property's embedding_club_new field
 * This ensures the RAG search index stays up to date with new images
 * 
 * @param int $propertyId Property ID
 * @param array $embedding CLIP embedding vector (512-dimensional array)
 * @return bool Success status
 */
function append_to_embedding_club_new($propertyId, $embedding){
    $propertyId = intval($propertyId);
    if(!$propertyId || !is_array($embedding)) return false;

    // Fetch existing embedding_club_new data
    $clubRs = sql_query("SELECT iClubID, embedding_club_new FROM property_inspection_speech_clubbed WHERE iPropertyID=$propertyId AND cStatus='A' LIMIT 1");
    
    if($clubRs && $clubRow = sql_fetch_assoc($clubRs)){
        // Update existing record
        $clubId = intval($clubRow['iClubID']);
        $existing = $clubRow['embedding_club_new'];
        $arr = [];
        
        // Parse existing embeddings
        if($existing && $existing!='' && $existing!='NULL'){
            $tmp = json_decode($existing, true);
            if(is_array($tmp)) $arr = $tmp;
        }
        
        // Append new embedding
        $arr[] = $embedding;
        $newClub = db_input_json(json_encode($arr));
        safe_sql("UPDATE property_inspection_speech_clubbed SET embedding_club_new='".$newClub."', last_embedding_update=NOW() WHERE iClubID=".$clubId);
        error_log("Appended CLIP embedding to embedding_club_new for property $propertyId (total: " . count($arr) . " embeddings)");
    } else {
        // Create new record with this embedding
        $arr = [$embedding];
        $newClub = db_input_json(json_encode($arr));
        safe_sql("INSERT INTO property_inspection_speech_clubbed (iPropertyID, embedding_club_new, last_embedding_update, cStatus) VALUES (".$propertyId.", '".$newClub."', NOW(), 'A')");
        error_log("Created embedding_club_new for property $propertyId with initial CLIP embedding");
    }
    
    return true;
}

/**
 * Run structured image analysis using Python microservice
 * Calls external Python script for detailed AI-powered image analysis
 * 
 * @param string $imagePath Full path to image file
 * @param int $propertyId Property ID for context
 * @return array Analysis result with structured data or error
 */
function run_structured_analysis($imagePath, $propertyId, $detail='full'){
    // Make parsed JSON payload available in this function
    global $jsonIn;

    // Locate the Python analysis script
    $pythonScript = __DIR__ . DIRECTORY_SEPARATOR . 'analyze_image.py';
    if (!file_exists($pythonScript)) {
        return ['error' => 'Python analysis script not found'];
    }

    // Prepare shell command with escaped arguments
    $escapedImagePath = escapeshellarg($imagePath);
    $escapedPropertyId = escapeshellarg($propertyId);
    $escapedAction = escapeshellarg('structured');
    $escapedDetail = escapeshellarg($detail);

    // Pass debug flag from request to Python script if present
    $debugFlag = false;
    if ((isset($_GET['debug']) && $_GET['debug']=='1') || (isset($_POST['debug']) && $_POST['debug']) || (is_array($jsonIn) && !empty($jsonIn['debug']))) {
        $debugFlag = true;
        $escapedDebug = escapeshellarg('--debug');
    } else {
        $escapedDebug = '';
    }

    // Execute Python script with error capture; pass detail flag for prompt selection
    $command = "python \"$pythonScript\" $escapedImagePath $escapedPropertyId $escapedAction --detail=$escapedDetail";
    if ($escapedDebug !== '') $command .= ' ' . $escapedDebug;
    $command .= ' 2>&1';

    $output = shell_exec($command);

    if ($output === null) {
        return ['error' => 'Failed to execute Python analysis script'];
    }

    // Clean output by removing python-dotenv warnings and other stderr noise if present
    $cleanOutput = trim($output);
    // Remove known noisy lines emitted to stderr that may precede the actual JSON/text
    $cleanOutput = preg_replace('/^\[load_credentials\].*$/mi', '', $cleanOutput);
    $cleanOutput = preg_replace('/^python-dotenv could not parse.*$/mi', '', $cleanOutput);
    $cleanOutput = preg_replace('/^WARNING:.*$/mi', '', $cleanOutput);
    // If the output contains a JSON object later in the stream, try to extract it
    $jsonStart = strpos($cleanOutput, '{');
    if ($jsonStart !== false && $jsonStart > 0) {
        // If there is noise before JSON, take substring starting at JSON
        $maybeJson = substr($cleanOutput, $jsonStart);
        // Quick check if it's likely JSON (contains "status" or "error" or "structured")
        if (preg_match('/\\{.*\"(status|error|structured)\"/s', $maybeJson)) {
            $cleanOutput = $maybeJson;
        }
    }
    
    // Remove markdown code block markers if present (GPT models sometimes add these)
    $cleanOutput = preg_replace('/^```json\s*/', '', $cleanOutput);
    $cleanOutput = preg_replace('/\s*```\s*$/', '', $cleanOutput);
    $cleanOutput = trim($cleanOutput);

    // Parse JSON response from Python script
    $result = null;
    try {
        $decoded = json_decode(trim($cleanOutput), true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $result = $decoded;
        }
    } catch (Exception $e) {
        $result = null;
    }

    // If we have a parsed object, detect structured error payloads produced by Python
    if (is_array($result)) {
        // If Python returned an error structure, pass it back up (do not save image)
        if (isset($result['error']) || (isset($result['status_code']) && intval($result['status_code']) >= 400)) {
            // Log the raw output for debugging
            @file_put_contents(dirname(__DIR__) . '/debug_api_calls.log', date('c') . " PYTHON_ANALYSIS_ERROR: " . substr($cleanOutput,0,2000) . PHP_EOL, FILE_APPEND | LOCK_EX);
            return ['error' => 'ai_service_error', 'detail' => $result, 'raw' => $cleanOutput];
        }
        // Valid JSON structured response
        return $result;
    }

    // If output isn't valid JSON, assume the Python analyzer emitted a plain
    // human-readable feature summary (user requested plain text output).
    // Clean and format the model stdout into a normalized plain text block
    error_log("Python script output was not valid JSON; cleaning and formatting plain text: " . substr($cleanOutput,0,1000));
    // Also write to debug log for easier inspection
    @file_put_contents(dirname(__DIR__) . '/debug_api_calls.log', date('c') . " PYTHON_ANALYSIS_RAW: " . substr($cleanOutput,0,2000) . PHP_EOL, FILE_APPEND | LOCK_EX);
    $formatted = clean_and_format_model_output($cleanOutput);
    return ['structured' => $formatted, 'raw' => $cleanOutput];
}

/**
 * Handle simple image analysis using Python microservice  
 * Calls external Python script for basic AI-powered image analysis
 * 
 * @param int $propertyId Property ID for context
 * @param string $imagePath Full path to image file
 * @return array Analysis result with basic data or error
 */
function handle_analyze_simple($propertyId, $imagePath){
    // Locate the Python analysis script
    $pythonScript = __DIR__ . DIRECTORY_SEPARATOR . 'analyze_image.py';
    if (!file_exists($pythonScript)) {
        return ['error' => 'Python analysis script not found'];
    }

    // Prepare shell command with escaped arguments
    $escapedImagePath = escapeshellarg($imagePath);
    $escapedPropertyId = escapeshellarg($propertyId);
    $escapedAction = escapeshellarg('simple');

    // Execute Python script with error capture
    $command = "python \"$pythonScript\" $escapedImagePath $escapedPropertyId $escapedAction 2>&1";
    $output = shell_exec($command);

    if ($output === null) {
        return ['error' => 'Failed to execute Python analysis script'];
    }

    // Clean output by removing python-dotenv warnings and other stderr noise if present
    $cleanOutput = trim($output);
    // Remove known noisy lines emitted to stderr that may precede the actual JSON/text
    $cleanOutput = preg_replace('/^\[load_credentials\].*$/mi', '', $cleanOutput);
    $cleanOutput = preg_replace('/^python-dotenv could not parse.*$/mi', '', $cleanOutput);
    $cleanOutput = preg_replace('/^WARNING:.*$/mi', '', $cleanOutput);
    // If the output contains a JSON object later in the stream, try to extract it
    $jsonStart = strpos($cleanOutput, '{');
    if ($jsonStart !== false && $jsonStart > 0) {
        // If there is noise before JSON, take substring starting at JSON
        $maybeJson = substr($cleanOutput, $jsonStart);
        // Quick check if it's likely JSON (contains "status" or "error" or "structured")
        if (preg_match('/\\{.*\"(status|error|structured)\"/s', $maybeJson)) {
            $cleanOutput = $maybeJson;
        }
    }

    // Remove markdown code block markers if present (GPT models sometimes add these)
    $cleanOutput = preg_replace('/^```json\s*/mi', '', $cleanOutput);
    $cleanOutput = preg_replace('/\s*```\s*$/mi', '', $cleanOutput);
    $cleanOutput = trim($cleanOutput);

    // If the cleaned output looks like a known error message, treat it as an error
    // New: detect other failure phrases (ANALYSIS FAILED, Analysis failed, Connection error) to avoid persisting failure text
    if (
        stripos($cleanOutput, 'gemini_api_error') !== false ||
        stripos($cleanOutput, 'api key expired') !== false ||
        stripos($cleanOutput, 'INVALID_ARGUMENT') !== false ||
        preg_match('/\"error\"\s*:/i', $cleanOutput) ||
        stripos($cleanOutput, 'ANALYSIS ERROR') !== false ||
        stripos($cleanOutput, 'ANALYSIS FAILED') !== false ||
        stripos($cleanOutput, 'Analysis failed') !== false ||
        stripos($cleanOutput, 'Connection error') !== false ||
        preg_match('/^\s*ANALYSIS\s+(ERROR|FAILED)\b/i', $cleanOutput)
    ) {
        @file_put_contents(dirname(__DIR__) . '/debug_api_calls.log', date('c') . " PYTHON_ANALYSIS_ERROR: " . substr($cleanOutput,0,2000) . PHP_EOL, FILE_APPEND | LOCK_EX);
        return ['error' => 'ai_service_error', 'detail' => $cleanOutput];
    }

    // Parse JSON response from Python script
    $result = json_decode(trim($cleanOutput), true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        // If output isn't valid JSON, check for known error patterns and handle as errors
        if (
            stripos($cleanOutput, 'gemini_api_error') !== false ||
            stripos($cleanOutput, 'api key expired') !== false ||
            stripos($cleanOutput, 'INVALID_ARGUMENT') !== false ||
            preg_match('/\"error\"\s*:/i', $cleanOutput) ||
            stripos($cleanOutput, 'ANALYSIS ERROR') !== false ||
            stripos($cleanOutput, 'ANALYSIS FAILED') !== false ||
            stripos($cleanOutput, 'Analysis failed') !== false ||
            stripos($cleanOutput, 'Connection error') !== false ||
            preg_match('/^\s*ANALYSIS\s+(ERROR|FAILED)\b/i', $cleanOutput)
        ) {
            @file_put_contents(dirname(__DIR__) . '/debug_api_calls.log', date('c') . " PYTHON_ANALYSIS_ERROR: " . substr($cleanOutput,0,2000) . PHP_EOL, FILE_APPEND | LOCK_EX);
            return ['error' => 'ai_service_error', 'detail' => $cleanOutput];
        }

    error_log("Python script output was not valid JSON for simple analysis; cleaning and formatting: " . substr($cleanOutput,0,1000));
    $formatted = clean_and_format_model_output($cleanOutput);
    return ['analysis' => $formatted, 'raw' => $cleanOutput];
    }

    return $result;
}

// ===============================
// DATABASE STORAGE FUNCTIONS
// ===============================

/**
 * Save inspection picture with analysis data using prepared statements
 * More robust insertion method with blob handling for large data
 * 
 * @param int $propertyId Property ID to associate with
 * @param string $filename Image filename  
 * @param array $analysisArr Analysis data to store
 * @return int|null Inserted picture ID or null on failure
 */
function save_inspection_pic($propertyId,$filename,$analysisArr){
    global $CON;
    $tbl = 'inspection_pics';
    $propertyId = intval($propertyId);
    $json = json_encode($analysisArr, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);

    // Build plain text feature block (human-readable) from analysis for direct storage
    $plainText = '';
    try {
        $normForPlain = normalize_analysis_result($analysisArr);
        $plainText = build_feature_summary([$normForPlain]);
    } catch (Exception $e) {
        $plainText = '';
    }

    // Ensure inspection_pics table exists
    $has = sql_query("SHOW TABLES LIKE 'inspection_pics'");
    if(!$has || sql_num_rows($has) == 0) return null;

    // Discover available table columns to handle schema variations
    $rs = sql_query("SHOW COLUMNS FROM inspection_pics");
    $cols = [];
    while($rs && $c = sql_fetch_assoc($rs)) $cols[$c['Field']] = $c;

    // Determine column names for features and embeddings (may vary by schema)
    $featCol = isset($cols['tImage_features']) ? 'tImage_features' : (isset($cols['image_features']) ? 'image_features' : null);
    $embedCol = isset($cols['bImage_embedding']) ? 'bImage_embedding' : (isset($cols['image_embedding']) ? 'image_embedding' : null);
    $pk = 'iPPicID';
    $auto = isset($cols[$pk]) && strpos(strtolower($cols[$pk]['Extra'] ?? ''),'auto_increment') !== false;

    // Compute ID if table doesn't use auto-increment
    $idVal = null;
    if(!$auto && isset($cols[$pk])){
        $rid = sql_fetch_assoc(sql_query("SELECT COALESCE(MAX($pk),0)+1 AS nid FROM $tbl"));
        $idVal = intval($rid['nid']);
    }

    // Build field list and parameter array for prepared statement
    $fields = [];
    $params = [];
    $types = '';

    if($idVal !== null){ $fields[] = $pk; $params[] = $idVal; $types .= 'i'; }
    if(isset($cols['iPropertyID'])){ $fields[] = 'iPropertyID'; $params[] = $propertyId; $types .= 'i'; }
    if(isset($cols['vName'])){ $fields[] = 'vName'; $params[] = $filename; $types .= 's'; }
    if(isset($cols['vPic'])){ $fields[] = 'vPic'; $params[] = $filename; $types .= 's'; }
    if(isset($cols['iRank'])){ $fields[] = 'iRank'; $params[] = 0; $types .= 'i'; }
    if(isset($cols['cStatus'])){ $fields[] = 'cStatus'; $params[] = 'A'; $types .= 's'; }
    if($featCol){ 
        $fields[] = $featCol; 
        // If the DB column is the canonical tImage_features, store the plain text block (replace JSON)
        if ($featCol === 'tImage_features') {
            $params[] = $plainText !== '' ? $plainText : $json; 
        } else {
            $params[] = $json;
        }
        $types .= 's'; 
    }
    // If DB has a dedicated plain-text features column, populate it with a human-readable block
    if (isset($cols['tImage_features_text'])) {
        // Build a plain text features block using existing summary builder
        // Use the optimized analysis array (without embedding) where possible
        $plainText = '';
        try {
            // normalize analysisArr to structured data then build summary block
            $norm = normalize_analysis_result($analysisArr);
            $plainText = build_feature_summary([$norm]);
        } catch (Exception $e) {
            $plainText = '';
        }
        $fields[] = 'tImage_features_text';
        $params[] = $plainText !== '' ? $plainText : null;
        $types .= 's';
    }
    if($embedCol){
        // Store embedding as base64-encoded JSON for blob compatibility
        $fields[] = $embedCol;
        $embedData = base64_encode($json);
        $params[] = $embedData;
        $types .= 'b'; // blob type
    }

    if(!$fields) return null;

    // Prepare INSERT statement with placeholders
    $placeholders = implode(',', array_fill(0, count($fields), '?'));
    $sql = "INSERT INTO $tbl (" . implode(',', $fields) . ") VALUES ($placeholders)";

    db_begin();
    $stmt = mysqli_prepare($CON, $sql);
    if(!$stmt){ db_rollback(); error_log('Prepare failed: '.mysqli_error($CON)); return null; }

    // Find blob parameter index for special handling
    $blobIndex = ($embedCol) ? array_search($embedCol, $fields, true) : false;

    // Bind parameters (mysqli requires references)
    $bindVars = [];
    $bindVars[] = &$types;
    $placeholdersRefs = [];
    foreach($params as $i => $p){
        if($embedCol && $blobIndex !== false && $i === $blobIndex){
            // Blob parameters need special handling
            $placeholdersRefs[$i] = null;
            $bindVars[] = &$placeholdersRefs[$i];
        } else {
            $placeholdersRefs[$i] = $params[$i];
            $bindVars[] = &$placeholdersRefs[$i];
        }
    }

    if(!call_user_func_array([$stmt, 'bind_param'], $bindVars)){
        error_log('bind_param failed: '.mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        db_rollback();
        return null;
    }

    // Send blob data if present
    if($embedCol && $blobIndex !== false){
        mysqli_stmt_send_long_data($stmt, $blobIndex, $params[$blobIndex]);
    }

    // Execute the prepared statement
    $execOk = mysqli_stmt_execute($stmt);
    if($execOk){
        $picId = $idVal !== null ? $idVal : intval(mysqli_insert_id($CON));
        // Set analysis date if column exists
        if(isset($cols['dAnalysis_date'])){ safe_sql("UPDATE $tbl SET dAnalysis_date=NOW() WHERE $pk=".intval($picId)); }
        elseif(isset($cols['analysis_date'])){ safe_sql("UPDATE $tbl SET analysis_date=NOW() WHERE $pk=".intval($picId)); }
        db_commit();
    } else {
        error_log('Execute failed: '.mysqli_stmt_error($stmt));
        db_rollback();
        $picId = $idVal !== null ? $idVal : intval(mysqli_insert_id($CON));
    }

    mysqli_stmt_close($stmt);
    return $picId;
}

/**
 * Legacy SQL-style insertion for inspection pictures
 * Compatible with existing audio insert pattern, handles schema variations
 * 
 * @param int $propertyId Property ID to associate with
 * @param string $filename Image filename
 * @param array $analysisArr Analysis data to store  
 * @return int|null Inserted picture ID or null on failure
 */
function save_inspection_pic_sql($propertyId, $filename, $analysisArr){
    global $CON;
    $tbl = 'inspection_pics';
    $propertyId = intval($propertyId);
    
    // Create optimized analysis data for tImage_features (exclude large embedding array)
    $optimizedAnalysis = $analysisArr;
    if (isset($optimizedAnalysis['embedding'])) {
        // Remove the large embedding array from tImage_features to save space
        // The embedding will be stored separately in bImage_embedding field
        unset($optimizedAnalysis['embedding']);
    }
    
    // Convert optimized analysis array to JSON string
    $analysisJson = $optimizedAnalysis ? json_encode($optimizedAnalysis, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) : '';

    // Detect available columns to support different schema versions
    $colsRs = @sql_query("SHOW COLUMNS FROM $tbl");
    $cols = [];
    if ($colsRs) {
        while ($c = sql_fetch_assoc($colsRs)) {
            if (isset($c['Field'])) $cols[$c['Field']] = $c;
        }
    }

    // Build INSERT statement based on available columns
    $fields = [];
    $values = [];

    // Handle primary key (only if not auto-increment)
    if (isset($cols['iPPicID'])){
        $auto = stripos($cols['iPPicID']['Extra'] ?? '', 'auto_increment') !== false;
        if (!$auto){
            $iPPicID = NextID('iPPicID', $tbl); // Use existing NextID function
            $fields[] = 'iPPicID';
            $values[] = db_input($iPPicID);
        }
    }

    // Add standard fields if they exist
    if (isset($cols['iPropertyID'])){ $fields[] = 'iPropertyID'; $values[] = db_input($propertyId); }
    if (isset($cols['vName'])){ $fields[] = 'vName'; $values[] = "'".db_input($filename)."'"; }
    if (isset($cols['vPic'])){ $fields[] = 'vPic'; $values[] = "'".db_input($filename)."'"; }
    if (isset($cols['iRank'])){ $fields[] = 'iRank'; $values[] = '0'; }
    if (isset($cols['cStatus'])){ $fields[] = 'cStatus'; $values[] = "'A'"; }

    // Add analysis features (handle multiple possible column names)
    if (isset($cols['tImage_features'])){ 
        $fields[] = 'tImage_features'; 
        // Prefer a short, human-readable plain text summary for tImage_features.
        $plain = '';

        // If the analyzer returned a 'structured' string (non-JSON plain text), use it
        if (is_array($optimizedAnalysis) && isset($optimizedAnalysis['structured'])) {
            // If structured is already a formatted block (our formatter) use it
            if (is_string($optimizedAnalysis['structured']) && trim($optimizedAnalysis['structured'])!=='') {
                $plain = $optimizedAnalysis['structured'];
            } elseif (is_array($optimizedAnalysis['structured'])) {
                $plain = build_feature_summary([$optimizedAnalysis['structured']]);
            }
        } elseif (is_string($optimizedAnalysis) && trim($optimizedAnalysis)!=='') {
            // If analyzer returned a plain string in other keys, try to clean and format it
            $plain = clean_and_format_model_output($optimizedAnalysis);
        } else {
            // Normalize and build a feature summary if possible
            $norm = normalize_analysis_result($optimizedAnalysis);
            if ($norm) {
                $plain = build_feature_summary([$norm]);
            }
        }

        $values[] = $plain !== '' ? "'".db_input_json($plain)."'" : ($analysisJson !== '' ? "'".db_input_json($analysisJson)."'" : 'NULL'); 
    }
    // Don't duplicate storage in tImage_features_text if we already replaced tImage_features
    if (isset($cols['tImage_features_text']) && !isset($cols['tImage_features'])) {
        $norm = normalize_analysis_result($optimizedAnalysis);
        $plain2 = $norm ? build_feature_summary([$norm]) : '';
        $fields[] = 'tImage_features_text';
        $values[] = $plain2 !== '' ? "'".db_input_json($plain2)."'" : 'NULL';
    }
    elseif (isset($cols['image_features'])){ 
        $fields[] = 'image_features'; 
        $values[] = $analysisJson !== '' ? "'".db_input_json($analysisJson)."'" : 'NULL'; 
    }

    // Add embedding data if column exists
    if (isset($cols['bImage_embedding'])){
        $embedVal = null;
        if (isset($analysisArr['embedding']) && $analysisArr['embedding'] !== null) {
            $embed = $analysisArr['embedding'];
            if (is_array($embed)) {
                // It's a numerical embedding array (from OpenAI), store as plain JSON text (no base64)
                $embedVal = json_encode($embed);
            } elseif (is_string($embed)) {
                // Check if it's already base64-encoded JSON by trying to decode it
                $testDecode = base64_decode($embed, true);
                if ($testDecode !== false && json_decode($testDecode) !== null) {
                    // It's already base64-encoded JSON, store as-is
                    $embedVal = $embed;
                } else {
                    // It's a string identifier, base64 encode it
                    $embedVal = base64_encode($embed);
                }
            } else {
                // If it's binary data or other, base64 encode it
                $embedVal = base64_encode(json_encode($embed));
            }
        }
        $fields[] = 'bImage_embedding';
        $values[] = $embedVal !== null ? "'".db_input_json($embedVal)."'" : 'NULL';
    } elseif (isset($cols['image_embedding'])){
        $embedVal = null;
        if (isset($analysisArr['embedding']) && $analysisArr['embedding'] !== null) {
            // For text embedding column, store the embedding data as-is
            $embed = $analysisArr['embedding'];
            if (is_array($embed)) {
                // It's a numerical embedding array, store as JSON
                $embedVal = json_encode($embed);
            } elseif (is_string($embed)) {
                $embedVal = $embed;
            } else {
                $embedVal = json_encode($embed);
            }
        }
        $fields[] = 'image_embedding';
        $values[] = $embedVal !== null ? "'".db_input_json($embedVal)."'" : 'NULL';
    }

    // Add timestamp fields if available
    if (isset($cols['dAdded'])){ $fields[] = 'dAdded'; $values[] = 'NOW()'; }
    elseif (isset($cols['dAnalysis_date'])){ $fields[] = 'dAnalysis_date'; $values[] = 'NOW()'; }
    elseif (isset($cols['analysis_date'])){ $fields[] = 'analysis_date'; $values[] = 'NOW()'; }

    if (empty($fields)) return null;

    // Execute INSERT statement
    $sql = "INSERT INTO $tbl (" . implode(',', $fields) . ") VALUES (" . implode(',', $values) . ")";

    $res = safe_sql($sql);
    if(!$res){
        error_log("Database insert failed: " . $sql);
        if (isset($CON) && $CON instanceof mysqli) {
            error_log("MySQL error: " . mysqli_error($CON));
        }
        return null;
    }

    // Return the inserted ID
    $insertedId = null;
    if (isset($iPPicID)) $insertedId = intval($iPPicID);
    if (function_exists('sql_insert_id')){
        $last = intval(sql_insert_id());
        if ($last > 0) $insertedId = $last;
    }
    // If we inserted successfully and have plain text in tImage_features, compute embedding and store it
    if($insertedId && isset($cols['tImage_features'])){
        // fetch the stored plain text
        $rs = sql_query("SELECT tImage_features FROM inspection_pics WHERE iPicID=".$insertedId." LIMIT 1");
        if($rs && $r = sql_fetch_assoc($rs)){
            $plainText = $r['tImage_features'];
            if($plainText && trim($plainText) !== ''){
                // Instead of attempting inline text-embedding generation synchronously,
                // always queue a job for the embed worker to process the plain text description.
                $queueDir = __DIR__ . '/../../tools/embed_queue';
                if (!is_dir($queueDir)) {
                    mkdir($queueDir, 0755, true);
                }

                $jobData = [
                    'iPicID' => $insertedId,
                    'iPropertyID' => $propertyId,
                    'text' => $plainText,
                    'timestamp' => date('Y-m-d H:i:s'),
                    'source' => 'analyze_structured_queued'
                ];

                $jobFile = $queueDir . '/job_' . $insertedId . '_' . time() . '.json';
                file_put_contents($jobFile, json_encode($jobData, JSON_PRETTY_PRINT));

                // Auto-start worker if needed (non-blocking)
                trigger_worker_on_job_creation($queueDir);

                // Note: embedding will be generated asynchronously by the worker
                error_log("Queued text embedding job for iPicID=$insertedId (file=" . basename($jobFile) . ")");
            }
        }
    }

    // CLIP image embedding generation:
    // Skip inline processing during upload (too slow, causes PHP timeouts)
    // Instead, create a job file for async processing by the embedding worker
    // The worker will generate bImage_embedding and update embedding_club_new
    if ($insertedId && $filename) {
        // Build the image path for the job file
        $possiblePaths = [];
        if (defined('IMG_UPLOAD_PATH')) {
            $possiblePaths[] = IMG_UPLOAD_PATH . 'TMP_' . $filename;
        }
        if (defined('INSPECTION_IMAGE_PATH')) {
            $possiblePaths[] = INSPECTION_IMAGE_PATH . 'TMP_' . $filename;
            $possiblePaths[] = INSPECTION_IMAGE_PATH . $filename;
        }
        
        $imagePath = null;
        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                $imagePath = $path;
                error_log("CLIP embedding job: found image at $path");
                break;
            }
        }
        
        // Create a CLIP embedding job file
        $queueDir = __DIR__ . '/../../tools/clip_embed_queue';
        if (!is_dir($queueDir)) {
            mkdir($queueDir, 0755, true);
        }
        
        // Prefer the final inspection image path (avoid race where TMP_ file is moved)
        $finalPath = INSPECTION_IMAGE_PATH . $filename;
        if (file_exists($finalPath)) {
            $imagePath = $finalPath;
        }

        // Provide multiple candidate paths to make worker resilient to races/moves
        $candidate_paths = [];
        if (defined('IMG_UPLOAD_PATH')) $candidate_paths[] = IMG_UPLOAD_PATH . 'TMP_' . $filename;
        if (defined('INSPECTION_IMAGE_PATH')) {
            $candidate_paths[] = INSPECTION_IMAGE_PATH . 'TMP_' . $filename;
            $candidate_paths[] = INSPECTION_IMAGE_PATH . $filename;
        }
        // Deduplicate and keep only existing entries for quick inspection (worker will still try DB fallback)
        $candidate_paths = array_values(array_unique($candidate_paths));

        $clipJobData = [
            'iPicID' => $insertedId,
            'iPropertyID' => $propertyId,
            'filename' => $filename,
            'imagePath' => $imagePath,
            'candidate_paths' => $candidate_paths,
            'timestamp' => date('Y-m-d H:i:s'),
            'source' => 'auto_upload'
        ];
        
        $clipJobFile = $queueDir . '/clip_' . $insertedId . '_' . time() . '.json';
        file_put_contents($clipJobFile, json_encode($clipJobData, JSON_PRETTY_PRINT));
        error_log("Created CLIP embedding job: " . basename($clipJobFile) . " for iPicID=$insertedId (candidates=" . implode(',', $candidate_paths) . ")");
    }

    // Additional fallback: Always create a job file for text embedding if we successfully inserted
    // This ensures embeddings are generated even if the inline processing failed or no plain text was available
    if ($insertedId) {
        $queueDir = __DIR__ . '/../../tools/embed_queue';
        if (!is_dir($queueDir)) {
            mkdir($queueDir, 0755, true);
        }
        
        // Always create job - let the worker handle embedding generation asynchronously
        $embResult = sql_query("SELECT bImage_embedding, tImage_features FROM inspection_pics WHERE iPicID=".$insertedId." LIMIT 1");
        if ($embResult && $embRow = sql_fetch_assoc($embResult)) {
            $textForEmbedding = $embRow['tImage_features'] ?: 'Image analysis data';

            $jobData = [
                'iPicID' => $insertedId,
                'iPropertyID' => $propertyId,
                'text' => $textForEmbedding,
                'timestamp' => date('Y-m-d H:i:s'),
                'source' => 'analyze_structured_always_queue'
            ];

            $jobFile = $queueDir . '/job_' . $insertedId . '_' . time() . '_always.json';
            file_put_contents($jobFile, json_encode($jobData, JSON_PRETTY_PRINT));
            error_log("Created embedding job file: " . basename($jobFile));

            // Do NOT attempt inline embedding generation here; worker will handle it.
            // Auto-start worker if needed (non-blocking)
            trigger_worker_on_job_creation($queueDir);
        }
    }

    // Post-insert: if tImage_features contains a bracketed list (Python-style), try to normalize it to a human-readable block
    if ($insertedId) {
        $rsf = sql_query("SELECT tImage_features FROM inspection_pics WHERE iPicID=".$insertedId." LIMIT 1");
        if ($rsf && $rf = sql_fetch_assoc($rsf)){
            $cur = $rf['tImage_features'];
            if ($cur && preg_match('/\[.*\]/s', $cur, $m)){
                $inner = $m[0];
                // attempt to json_decode (replace single quotes with double quotes to help python-list->json)
                $try = str_replace("'", '"', $inner);
                $decoded = @json_decode($try, true);
                if (!is_array($decoded)) {
                    // try more aggressive cleanup: remove trailing commas and weird chars
                    $try2 = preg_replace('/,\s*\]/', ']', $try);
                    $decoded = @json_decode($try2, true);
                }
                if (is_array($decoded) && !empty($decoded)){
                    // Build a simple human-readable feature block
                    $lines = [];
                    $lines[] = "FEATURES DETECTED:";
                    foreach($decoded as $it){
                        $it2 = trim(is_string($it)?$it:json_encode($it));
                        if ($it2 !== '') $lines[] = "- " . $it2;
                    }
                    $newPlain = implode("\n", $lines);
                    safe_sql("UPDATE inspection_pics SET tImage_features='".db_input_json($newPlain)."' WHERE iPicID=".$insertedId);
                }
            }
        }
    }

    return $insertedId;
}

/**
 * Update property with image analysis embeddings
 * Stores analysis results in property.image_features field
 * 
 * @param int $propertyId Property ID to update
 * @param array $embeds Array of embedding data
 */
function update_property_embeddings($propertyId,$embeds){
    $propertyId = intval($propertyId);
    if(!$propertyId) return;

    // store embeddings and update timestamp in property_inspection_speech_clubbed
    global $CON;
    $json = db_input_json(json_encode($embeds));

    db_begin();
    // Check for existing row
    $check = sql_query("SELECT iClubID FROM property_inspection_speech_clubbed WHERE iPropertyID=".$propertyId." LIMIT 1");
    if($check && $r = sql_fetch_assoc($check)){
        $clubId = intval($r['iClubID']);
        $ok = safe_sql("UPDATE property_inspection_speech_clubbed SET vKeywordEmbedding='".$json."', last_embedding_update=NOW() WHERE iClubID=".$clubId);
        if($ok) db_commit(); else { db_rollback(); }
    } else {
        $ok = safe_sql("INSERT INTO property_inspection_speech_clubbed (iPropertyID, vKeywordEmbedding, last_embedding_update, cStatus) VALUES (".$propertyId.", '".$json."', NOW(), 'A')");
        if($ok) db_commit(); else { db_rollback(); }
    }
}

// ===============================
// REQUEST PARSING & ROUTING
// ===============================

// Parse incoming request data from various sources
$rawIn = file_get_contents('php://input');
$jsonIn = null;

// Detect JSON content type and parse accordingly
if(isset($_SERVER['CONTENT_TYPE']) && stripos($_SERVER['CONTENT_TYPE'],'application/json')!==false){
    $jsonIn = json_decode($rawIn,true);
}

// Extract action from multiple possible sources (GET, POST, JSON)
$action = $_GET['action'] ?? ($jsonIn['action'] ?? ($_POST['action'] ?? ''));

// Extract property_id from multiple possible sources and normalize
$propertyId = isset($_POST['property_id'])?intval($_POST['property_id']):0;
if(!$propertyId && isset($_GET['property_id'])) $propertyId=intval($_GET['property_id']);
if(!$propertyId && $jsonIn && isset($jsonIn['property_id'])) $propertyId=intval($jsonIn['property_id']);
if(!$propertyId && isset($_POST['iPropertyID'])) $propertyId=intval($_POST['iPropertyID']);
if(!$propertyId && isset($_GET['iPropertyID'])) $propertyId=intval($_GET['iPropertyID']);
if(!$propertyId && $jsonIn && isset($jsonIn['iPropertyID'])) $propertyId=intval($jsonIn['iPropertyID']);

// Return API help/index if no action specified
if($action===''){
    json_exit([
        'status'=>'ok',
        'message'=>'Image AI API',
        'endpoints'=>[
            '?action=analyze_structured', 
            '?action=list_properties',
            '?action=property_detail',
            '?action=property_analysis',
            '?action=rebuild_feature_summary',
            '?action=batch_analyze_images',
            '?action=mobile_analyze',
            '?action=debug_headers'
        ]
    ]);
}

// Debug endpoint to check headers and API key (no auth required)
if($action === 'debug_headers'){
    $expected = envv('IMAGE_API_KEY');
    $debug_info = [
        'expected_api_key' => $expected,
        'request_method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
        'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'not set',
        'received_headers' => [],
        'received_get' => $_GET,
        'received_post' => array_keys($_POST),
        'json_data' => $jsonIn,
        'raw_input_length' => strlen($rawIn)
    ];
    
    // Collect all HTTP headers
    foreach($_SERVER as $key => $value) {
        if(strpos($key, 'HTTP_') === 0) {
            $debug_info['received_headers'][$key] = $value;
        }
    }
    
    // Check API key sources
    $api_key_sources = [
        'HTTP_X_API_KEY' => $_SERVER['HTTP_X_API_KEY'] ?? null,
        'GET_api_key' => $_GET['api_key'] ?? null,
        'POST_api_key' => $_POST['api_key'] ?? null,
        'JSON_api_key' => is_array($jsonIn) ? ($jsonIn['api_key'] ?? null) : null
    ];
    
    $debug_info['api_key_sources'] = $api_key_sources;
    
    json_exit([
        'status' => 'debug',
        'message' => 'Header and API key debug information',
        'debug' => $debug_info
    ]);
}

// Enforce API key authentication for protected endpoints
$whitelist = ['','ping','debug_headers']; // Actions that don't require authentication
if(!in_array($action, $whitelist)){
    require_api_key();
}

// ===============================
// IMAGE UPLOAD HANDLING
// ===============================

/**
 * Load uploaded image to temporary file path
 * Handles both multipart file uploads and base64 JSON data
 * Validates file types and creates secure temporary files
 * 
 * @param string &$imageName Reference to store generated filename
 * @return string Full path to temporary image file
 * @throws Exits with JSON error if invalid upload
 */
function load_image_to_path(&$imageName){
    global $jsonIn,$propertyId, $UPLOAD_TYPE;
    $allowed=['jpg','jpeg','png','gif','webp']; // Supported image formats

    // Determine upload path (prefer system-configured path if available)
    $imageUploadPath = IMG_UPLOAD_PATH;
    if(defined('DOCROOT') && isset($UPLOAD_TYPE) && is_array($UPLOAD_TYPE) && !empty($UPLOAD_TYPE['INSPECTION_IMAGE'])){
        $imageUploadPath = rtrim(DOCROOT, "\/\\") . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $UPLOAD_TYPE['INSPECTION_IMAGE'] . DIRECTORY_SEPARATOR;
    }

    // Handle multipart file upload
    if(isset($_FILES['image']) && !empty($_FILES['image']['name'])){
        $tmp=$_FILES['image']['tmp_name'];
        if(!is_uploaded_file($tmp)) json_exit(['status'=>'error','error'=>'Upload failed']);
        
        // Validate file extension
        $ext=strtolower(pathinfo($_FILES['image']['name'],PATHINFO_EXTENSION));
        if(!in_array($ext,$allowed)) json_exit(['status'=>'error','error'=>'Unsupported type']);
        
        // Generate unique filename
        $imageName='insp_prop'.$propertyId.'_'.time().'.'.$ext;
        $dest=$imageUploadPath.'TMP_'.$imageName;
        
        // Ensure upload directory exists
        if(!is_dir($imageUploadPath)) {
            if(!@mkdir($imageUploadPath,0755,true)) json_exit(['status'=>'error','error'=>'Failed to create upload dir']);
        }
        
        // Move uploaded file to destination
        if(!move_uploaded_file($tmp,$dest)) json_exit(['status'=>'error','error'=>'Move failed']);
        return $dest;
    }

    // Handle base64 encoded image in JSON
    if($jsonIn && !empty($jsonIn['image_base64'])){
        $b64=$jsonIn['image_base64'];
        
        // Remove data URI prefix if present
        if(strpos($b64,'data:')===0){ $b64=explode(',',$b64,2)[1]??''; }
        
        // Decode base64 data
        $bin=base64_decode($b64);
        if($bin===false) json_exit(['status'=>'error','error'=>'Invalid base64']);
        if(strlen($bin)>10*1024*1024) json_exit(['status'=>'error','error'=>'Image too large']);
        
        // Determine file extension
        $ext='jpg'; // default
        if(!empty($jsonIn['filename'])){
            $extCandidate=strtolower(pathinfo($jsonIn['filename'],PATHINFO_EXTENSION));
            if(in_array($extCandidate,$allowed)) $ext=$extCandidate;
        }
        
        // Generate unique filename
        $imageName='insp_prop'.$propertyId.'_'.time().'.'.$ext;
        $dest=$imageUploadPath.'TMP_'.$imageName;
        
        // Ensure upload directory exists
        if(!is_dir($imageUploadPath)) {
            if(!@mkdir($imageUploadPath,0755,true)) json_exit(['status'=>'error','error'=>'Failed to create upload dir']);
        }
        
        // Write binary data to file
        if(file_put_contents($dest,$bin)===false) json_exit(['status'=>'error','error'=>'Write failed']);
        return $dest;
    }

    json_exit(['status'=>'error','error'=>'No image provided']);
}

// ===============================
// API ENDPOINT HANDLERS
// ===============================

switch($action){
    case 'analyze_simple':
        // Deprecated: simple analysis removed. Use analyze_structured (detail=short) instead.
        json_exit(['status'=>'error','error'=>'analyze_simple deprecated. Use action=analyze_structured with --detail=short or detail=short in the request.'], 400);
        break;

    case 'analyze_structured':
        /**
         * Structured image analysis endpoint  
         * Performs detailed AI analysis with structured output
         * Requirements: property_id, image file (multipart or base64)
         * Returns: structured analysis data, pic_id, feature_summary, embeddings status
         */
        if($propertyId<=0) json_exit(['status'=>'error','error'=>'property_id required']);
        
        $imageName='';
        $tmp=load_image_to_path($imageName); // Load and validate image
$res = run_structured_analysis($tmp, $propertyId); // Call AI analysis

        // If analysis returned an error structure, return early and do not save
        if (is_array($res) && isset($res['error'])) {
            @unlink($tmp);
            error_log('Structured analysis failed: ' . substr(json_encode($res),0,1000));
            json_exit(['status' => 'error', 'error' => 'ai_analysis_failed', 'detail' => $res], 500);
        }

        // Store image and analysis in database
        $picId = save_inspection_pic_sql($propertyId, $imageName, $res);
        
        // Extract the structured analysis data for feature processing
        $structuredData = $res['structured'] ?? $res ?? '';

        // Generate feature summary
        $norm = normalize_analysis_result($structuredData);
        $summary = append_feature_summary($propertyId, [$norm]);
        
        // Update property embeddings
        update_property_embeddings($propertyId, [json_encode($structuredData)]);
        
        // Move temp file to final location
        @rename($tmp, INSPECTION_IMAGE_PATH.$imageName);
        
        $response = [
            'status' => 'success',
            'property_id' => $propertyId,
            'file' => $imageName,
            'structured' => $res,
            'pic_id' => $picId,
            'feature_summary' => $summary ?? null,
            'embeddings_generated' => [
                'structured' => (isset($res['embedding']) && $res['embedding'] !== null) ? true : false
            ]
        ];
        echo json_encode($response, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
        exit;
        break;

    case 'list_properties':
        /**
         * List all properties endpoint
         * Returns formatted list of properties with key details
         * No requirements - public endpoint
         * Returns: array of properties with ID, label, location, price, etc.
         */
        $rows = [];
        
        // Dynamically detect available columns to handle schema variations
        $availCols = [];
        $colRs = @sql_query("SHOW COLUMNS FROM property");
        if ($colRs) {
            while ($c = sql_fetch_assoc($colRs)) {
                if (isset($c['Field'])) $availCols[$c['Field']] = true;
            }
        }

        // Define desired columns and filter by availability
        $wanted = ['iPropertyID','vComplexName','vLocation','cCode','fPrice','vPriceDisplay','iPriceListed','vView','vShortDescription','vOverview','vDescription','feature_summary'];
        $select = [];
        foreach ($wanted as $w) {
            if (isset($availCols[$w])) $select[] = $w;
        }
        if (empty($select)) $select = ['iPropertyID']; // Fallback to ID only

        // Execute query with available columns
        $sql = "SELECT " . implode(', ', $select) . " FROM property ORDER BY iPropertyID LIMIT 1000";
        $rs = sql_query($sql);
        
    while ($rs && $r = sql_fetch_assoc($rs)) {
            // Generate display label (prefer complex name, then location, then ID)
            $label = ($r['vComplexName'] ?? '') ?: (($r['vLocation'] ?? '') ?: ($r['iPropertyID'] ?? null));
            
            // Get price (prefer display format, then numeric values)
            $price = ($r['vPriceDisplay'] ?? '') ?: (array_key_exists('fPrice', $r) && $r['fPrice'] !== null ? $r['fPrice'] : ($r['iPriceListed'] ?? null));
            
            // Get description (prefer short, then overview, then full description)
            $short = ($r['vShortDescription'] ?? '') ?: (($r['vOverview'] ?? '') ?: ($r['vDescription'] ?? ''));
            
            // prefer feature_summary from property_inspection_speech_clubbed
            $fs = null;
            $fsRs = sql_query("SELECT feature_summary FROM property_inspection_speech_clubbed WHERE iPropertyID=" . intval($r['iPropertyID']) . " LIMIT 1");
            if($fsRs && $fsRow = sql_fetch_assoc($fsRs)) $fs = $fsRow['feature_summary'];

            $rows[] = [
                'iPropertyID' => $r['iPropertyID'] ?? null,
                'label' => $label,
                'location' => $r['vLocation'] ?? null,
                'cCode' => $r['cCode'] ?? null,
                'price' => $price,
                'view' => $r['vView'] ?? null,
                'voverview' => $short ?: null,
                'feature_summary' => $fs ?: (!empty($r['feature_summary']) ? $r['feature_summary'] : null)
            ];
        }

        json_exit(['status' => 'success', 'properties' => $rows]);
        break;

    case 'property_detail':
        /**
         * Get detailed information for specific property
         * Requirements: property_id
         * Returns: comprehensive property data including AI analysis date
         */
        if($propertyId<=0) json_exit(['status'=>'error','error'=>'property_id required']);
        
        // Query property details
    $rs=sql_query("SELECT iPropertyID, vComplexName, vLocation, cCode, fPrice, vPriceDisplay, iPriceListed, vView, vShortDescription, vOverview, vDescription, image_features, feature_summary, ai_analysis_date FROM property WHERE iPropertyID=".$propertyId." LIMIT 1");
        $r=$rs?sql_fetch_assoc($rs):null;
        if(!$r) json_exit(['status'=>'error','error'=>'Not found'],404);
        
        // Format property data for response
        $label=$r['vComplexName']?:($r['vLocation']?:$r['iPropertyID']);
        $price_display=$r['vPriceDisplay']?:($r['fPrice']!==null?$r['fPrice']:$r['iPriceListed']);
        $overview=$r['vShortDescription']?:($r['vOverview']?:$r['vDescription']);
        $price_number=parse_price_to_number($price_display);
        
        // prefer feature_summary from property_inspection_speech_clubbed
        $fs = null;
        $fsRs = sql_query("SELECT feature_summary FROM property_inspection_speech_clubbed WHERE iPropertyID=" . intval($r['iPropertyID']) . " LIMIT 1");
        if($fsRs && $fsRow = sql_fetch_assoc($fsRs)) $fs = $fsRow['feature_summary'];

        $prop=[
            'id'=>$r['iPropertyID'],
            'label'=>$label,
            'title'=>$label,
            'cCode'=>$r['cCode'],
            'location'=>$r['vLocation'],
            'price'=>$price_number,
            'price_display'=>$price_display,
            'view'=>$r['vView'],
            'overview'=>$overview,
            'description'=>$overview,
            'feature_summary'=>$fs?:($r['feature_summary']?:null),
            'ai_analysis_date'=>$r['ai_analysis_date']
        ];
        json_exit(['status'=>'success','property'=>$prop]);
        break;

    case 'property_analysis':
        /**
         * Get AI analysis data for specific property
         * Requirements: property_id
         * Returns: property analysis data and associated inspection images
         */
        if($propertyId<=0) json_exit(['status'=>'error','error'=>'property_id required']);
        
        // Get property analysis data (use basic columns)
        $prop=null;
    // prefer feature_summary from property_inspection_speech_clubbed
    $prop=null;
    $rs=sql_query("SELECT feature_summary FROM property_inspection_speech_clubbed WHERE iPropertyID=$propertyId LIMIT 1");
    if($rs && $r=sql_fetch_assoc($rs)) $prop=$r;
        
        // Get associated inspection images (use basic columns)
        $imgs=[];
        $rs2=sql_query("SHOW TABLES LIKE 'inspection_pics'");
        if($rs2 && sql_num_rows($rs2)>0){
            $rs3=sql_query("SELECT iPPicID, iPropertyID, vName, vPic, tImage_features, bImage_embedding FROM inspection_pics WHERE iPropertyID=$propertyId ORDER BY iPPicID DESC LIMIT 50");
            while($rs3 && $row=sql_fetch_assoc($rs3)){
                $imgs[]=[
                    'iPPicID'=>$row['iPPicID'],
                    'vName'=>$row['vName'],
                    'vPic'=>$row['vPic'], 
                    'tImage_features'=>$row['tImage_features'],
                    'bImage_embedding'=>$row['bImage_embedding']
                ];
            }
        }
        json_exit(['status'=>'success','property'=>$prop,'images'=>$imgs]);
        break;

    case 'rebuild_feature_summary':
        /**
         * Rebuild feature summary from existing analysis data
         * Requirements: property_id
         * Processes all stored inspection image analyses to regenerate summary
         * Returns: rebuilt feature summary and image count
         */
        if($propertyId<=0) json_exit(['status'=>'error','error'=>'property_id required']);
        
        // Collect existing analysis data
        $ag=[];
        $plainTexts = [];
        $rs=sql_query("SHOW TABLES LIKE 'inspection_pics'");
        if($rs && sql_num_rows($rs)>0){
            $rs2=sql_query("SELECT tImage_features FROM inspection_pics WHERE iPropertyID=$propertyId ORDER BY iPicID ASC");
            while($rs2 && $row=sql_fetch_assoc($rs2)){
                $blob=$row['tImage_features']??'';
                if(!$blob) continue;
                
                // Try JSON first
                $data=json_decode($blob,true);
                if($data) {
                    $ag[]=normalize_analysis_result($data);
                } else {
                    // If not JSON, treat as plain text and collect
                    $plainTexts[] = trim($blob);
                }
            }
        }
        
        // Rebuild summary from collected data
        $summary = '';
        if($ag){
            $summary = build_feature_summary($ag);
        } elseif($plainTexts){
            // If we only have plain text features, combine them
            $summary = implode("\n\n---\n\n", $plainTexts);
        }
        
        if($summary!==''){
            db_begin();
            $ok = safe_sql("UPDATE property SET feature_summary='".db_input_json($summary)."' WHERE iPropertyID=$propertyId");
            if($ok) db_commit(); else { db_rollback(); }
        }
        json_exit(['status'=>'success','feature_summary'=>$summary,'images_count'=>count($ag) + count($plainTexts)]);
        break;

    case 'queue_clip_embeddings':
        /**
         * Queue CLIP embeddings for all images of a property (async)
         * Requirements: property_id
         * Creates job files for the CLIP worker to process
         * Returns: count of jobs created
         */
        if($propertyId<=0) json_exit(['status'=>'error','error'=>'property_id required']);
        
        // Get all images for this property that don't have embeddings
        $rs = sql_query("SELECT iPicID, vName FROM inspection_pics WHERE iPropertyID=$propertyId AND cStatus='A' AND (bImage_embedding IS NULL OR bImage_embedding='') ORDER BY iPicID ASC");
        $queued = 0;
        
        $queueDir = __DIR__ . '/../../tools/clip_embed_queue';
        if (!is_dir($queueDir)) {
            mkdir($queueDir, 0755, true);
        }
        
        while($rs && $row = sql_fetch_assoc($rs)){
            $picId = intval($row['iPicID']);
            $imageName = $row['vName'];
            
            // Find the image
            $imagePath = null;
            $possiblePaths = [];
            if (defined('IMG_UPLOAD_PATH')) {
                $possiblePaths[] = IMG_UPLOAD_PATH . 'TMP_' . $imageName;
            }
            if (defined('INSPECTION_IMAGE_PATH')) {
                $possiblePaths[] = INSPECTION_IMAGE_PATH . 'TMP_' . $imageName;
                $possiblePaths[] = INSPECTION_IMAGE_PATH . $imageName;
            }
            
            foreach ($possiblePaths as $path) {
                if (file_exists($path)) {
                    $imagePath = $path;
                    break;
                }
            }
            
            // Create job file
            $jobData = [
                'iPicID' => $picId,
                'iPropertyID' => $propertyId,
                'filename' => $imageName,
                'imagePath' => $imagePath,
                'timestamp' => date('Y-m-d H:i:s'),
                'source' => 'queue_clip_embeddings'
            ];
            
            $jobFile = $queueDir . '/clip_' . $picId . '_' . time() . '.json';
            file_put_contents($jobFile, json_encode($jobData, JSON_PRETTY_PRINT));
            $queued++;
        }
        
        json_exit([
            'status' => 'success',
            'queued' => $queued,
            'message' => "Created $queued CLIP embedding jobs. Run the CLIP worker to process them."
        ]);
        break;

    case 'regenerate_embeddings':
        /**
         * Regenerate CLIP embeddings for all images of a property
         * Requirements: property_id
         * Processes all inspection images and updates their bImage_embedding field
         * Returns: count of images processed and success status
         */
        if($propertyId<=0) json_exit(['status'=>'error','error'=>'property_id required']);
        
        // Get all images for this property
        $rs = sql_query("SELECT iPicID, vName FROM inspection_pics WHERE iPropertyID=$propertyId AND cStatus='A' ORDER BY iPicID ASC");
        $processed = 0;
        $failed = 0;
        $errors = [];
        
        while($rs && $row = sql_fetch_assoc($rs)){
            $picId = intval($row['iPicID']);
            $imageName = $row['vName'];
            
            // Build image path - check both inspection path and storage
            $imagePath = defined('INSPECTION_IMAGE_PATH') ? INSPECTION_IMAGE_PATH . $imageName : null;
            
            if(!$imagePath || !file_exists($imagePath)){
                // Try S3/object storage via URL
                $baseUrl = envv('AWS_S3_ENDPOINT') . envv('AWS_S3_BUCKET') . '/' . envv('AWS_S3_DIR');
                $imageUrl = $baseUrl . 'inspection_pics/' . $imageName;
                
                // Download to temp file for processing
                $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'embed_' . $imageName;
                $imgData = @file_get_contents($imageUrl);
                if($imgData){
                    file_put_contents($tmpPath, $imgData);
                    $imagePath = $tmpPath;
                }
            }
            
            if(!$imagePath || !file_exists($imagePath)){
                $failed++;
                $errors[] = "Image not found: $imageName";
                continue;
            }
            
            // Generate CLIP embedding
            $embeddingResult = generate_clip_embedding($imagePath);
            
            // Clean up temp file if created
            if(isset($tmpPath) && file_exists($tmpPath)){
                @unlink($tmpPath);
            }
            
            if($embeddingResult && isset($embeddingResult['embedding'])){
                $embedding = $embeddingResult['embedding'];
                $embeddingJson = json_encode($embedding);
                $ok = safe_sql("UPDATE inspection_pics SET bImage_embedding='".db_input_json($embeddingJson)."' WHERE iPicID=$picId");
                if($ok) $processed++;
                else {
                    $failed++;
                    $errors[] = "Failed to save embedding for iPicID=$picId";
                }
            } else {
                $failed++;
                $errors[] = "Failed to generate embedding for $imageName";
            }
        }
        
        // After processing all images, rebuild embedding_club_new with all CLIP embeddings
        if($processed > 0){
            $allEmbeddings = [];
            $embRs = sql_query("SELECT bImage_embedding FROM inspection_pics WHERE iPropertyID=$propertyId AND cStatus='A' AND bImage_embedding IS NOT NULL");
            while($embRs && $embRow = sql_fetch_assoc($embRs)){
                $emb = json_decode($embRow['bImage_embedding'], true);
                if(is_array($emb) && count($emb) > 0){
                    $allEmbeddings[] = $emb;
                }
            }
            
            if(count($allEmbeddings) > 0){
                $clubJson = db_input_json(json_encode($allEmbeddings));
                // Check if PSC record exists
                $pscRs = sql_query("SELECT iClubID FROM property_inspection_speech_clubbed WHERE iPropertyID=$propertyId AND cStatus='A' LIMIT 1");
                if($pscRs && $pscRow = sql_fetch_assoc($pscRs)){
                    safe_sql("UPDATE property_inspection_speech_clubbed SET embedding_club_new='$clubJson', last_embedding_update=NOW() WHERE iClubID=".$pscRow['iClubID']);
                } else {
                    safe_sql("INSERT INTO property_inspection_speech_clubbed (iPropertyID, embedding_club_new, last_embedding_update, cStatus) VALUES ($propertyId, '$clubJson', NOW(), 'A')");
                }
                error_log("Rebuilt embedding_club_new for property $propertyId with " . count($allEmbeddings) . " embeddings");
            }
        }
        
        json_exit([
            'status' => $failed == 0 ? 'success' : 'partial',
            'processed' => $processed,
            'failed' => $failed,
            'errors' => $errors
        ]);
        break;

    case 'batch_analyze_images':
        /**
         * Analyze multiple images at once for a property
         * Requirements: property_id, multiple image files
         * Processes each image through structured analysis and combines results
         * Returns: array of stored images, combined feature summary, embeddings status
         */
        if($propertyId<=0) json_exit(['status'=>'error','error'=>'property_id required']);
        
        // Handle multiple file uploads
        $files = isset($_FILES['images'])?$_FILES['images']: (isset($_FILES['image'])?$_FILES['image']:null);
        if(!$files) json_exit(['status'=>'error','error'=>'No images provided']);

        $count = is_array($files['name'])?count($files['name']):1;
        $stored=[]; $embeds=[]; $newObjs=[];

        // Process each uploaded image
        for($i=0;$i<$count;$i++){
            $fname = is_array($files['name'])?$files['name'][$i]:$files['name'];
            if($fname==='') continue;
            $tmp = is_array($files['tmp_name'])?$files['tmp_name'][$i]:$files['tmp_name'];
            if(!is_uploaded_file($tmp)) continue;
            
            // Validate file type
            $ext=strtolower(pathinfo($fname,PATHINFO_EXTENSION));
            if(!in_array($ext,['jpg','jpeg','png','gif','webp'])) continue;

            // Generate unique filename and analyze
            $timestamp = str_replace('.', '', microtime(true));
            $imageName='insp_prop'.$propertyId.'_'.$timestamp.'_'.$i.'.'.$ext;
            $dest=INSPECTION_IMAGE_PATH.'TMP_'.$imageName;
            
            if (!move_uploaded_file($tmp,$dest)) {
                error_log("Failed to move uploaded file: $tmp to $dest");
                continue; // Skip this file and continue with next
            }

            // Run AI analysis on this image
            $res=run_structured_analysis($dest, $propertyId);
            if (!$res || (isset($res['error']) && $res['error'])) {
                error_log("AI analysis failed for image: $dest - " . ($res['error'] ?? 'Unknown error'));
                @unlink($dest); // Clean up temp file
                continue; // Skip this file and continue with next
            }
            
            $picId=save_inspection_pic_sql($propertyId,$imageName,$res);
            if (!$picId) {
                error_log("Failed to save inspection pic to database: $imageName");
                @unlink($dest); // Clean up temp file
                continue; // Skip this file and continue with next
            }
            
            // Collect results
            $stored[]=['iPPicID'=>$picId,'filename'=>$imageName];
            
            // Extract structured data for feature summary building (FIX: same as other batch section)
            if(isset($res['structured']) && is_array($res['structured'])){
                $newObjs[]=$res['structured']; // Use the structured analysis data
            } else {
                $newObjs[]=normalize_analysis_result($res); // Fallback to normalized data
            }
            
            $embeds[]=json_encode($res);
            
            // Move to final location
            if (!@rename($dest,INSPECTION_IMAGE_PATH.$imageName)) {
                error_log("Failed to move temp file to final location: $dest to " . INSPECTION_IMAGE_PATH.$imageName);
            }
        }

        // Update property with combined results
        $summary = $newObjs? append_feature_summary($propertyId,$newObjs):'';
        if($embeds) update_property_embeddings($propertyId,$embeds);
        
        $response = [
            'status' => 'success',
            'property_id' => $propertyId,
            'stored' => $stored,
            'feature_summary' => $summary ?? null,
            'stored_count' => count($stored),
            'embeddings_generated' => [
                'images' => !empty($embeds)
            ]
        ];
        echo json_encode($response, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
        exit;
        break;

    case 'mobile_analyze':
        /**
         * Mobile-friendly image analysis endpoint
         * Accepts both JSON base64 and multipart file uploads
         * Property ID is optional - if provided, stores results in database
         * Designed for mobile app usage with flexible input formats
         * Returns: analysis results, storage info if property_id provided
         */
        $images=[];
        
        // Handle JSON base64 image upload
        if($jsonIn && isset($jsonIn['image_base64'])){
            $propertyId = $propertyId ?: intval($jsonIn['property_id']??$jsonIn['iPropertyID']??0);
            $b64=$jsonIn['image_base64'];
            
            // Remove data URI prefix if present
            if(strpos($b64,'data:')===0) $b64=explode(',',$b64,2)[1]??'';
            $bin=base64_decode($b64);
            if($bin===false) json_exit(['status'=>'error','error'=>'invalid base64']);
            
            // Determine file extension
            $ext='jpg';
            if(!empty($jsonIn['filename'])) {
                $extCandidate=strtolower(pathinfo($jsonIn['filename'],PATHINFO_EXTENSION));
                if(in_array($extCandidate,['jpg','jpeg','png','gif','webp'])) $ext=$extCandidate;
            }
            
            // Create temporary file
            $fname='mobile_'.time().'.'.$ext;
            $path=INSPECTION_IMAGE_PATH.'TMP_'.$fname;
            file_put_contents($path,$bin);
            $images[]=['filename'=>$fname,'path'=>$path];
            
        } elseif(isset($_POST['image_data'])){
            // Handle POST form base64 image upload
            $b64=$_POST['image_data'];
            
            // Remove data URI prefix if present
            if(strpos($b64,'data:')===0) $b64=explode(',',$b64,2)[1]??'';
            $bin=base64_decode($b64);
            if($bin===false) json_exit(['status'=>'error','error'=>'invalid base64']);
            
            // Determine file extension
            $ext='jpg';
            if(!empty($_POST['filename'])) {
                $extCandidate=strtolower(pathinfo($_POST['filename'],PATHINFO_EXTENSION));
                if(in_array($extCandidate,['jpg','jpeg','png','gif','webp'])) $ext=$extCandidate;
            }
            
            // Create temporary file
            $fname='mobile_'.time().'.'.$ext;
            $path=INSPECTION_IMAGE_PATH.'TMP_'.$fname;
            file_put_contents($path,$bin);
            $images[]=['filename'=>$fname,'path'=>$path];
            
        } elseif(isset($_FILES['image'])||isset($_FILES['images'])){
            // Handle multipart file upload(s)
            $files= isset($_FILES['images'])?$_FILES['images']:$_FILES['image'];
            $count=is_array($files['name'])?count($files['name']):1;
            
            for($i=0;$i<$count;$i++){
                $fname=is_array($files['name'])?$files['name'][$i]:$files['name'];
                $tmp=is_array($files['tmp_name'])?$files['tmp_name'][$i]:$files['tmp_name'];
                if($fname==''||!is_uploaded_file($tmp)) continue;
                
                // Validate file type
                $ext=strtolower(pathinfo($fname,PATHINFO_EXTENSION));
                if(!in_array($ext,['jpg','jpeg','png','gif','webp'])) continue;
                
                // Move to temporary location
                $out='mobile_'.time().'_'.$i.'.'.$ext;
                $dest=INSPECTION_IMAGE_PATH.'TMP_'.$out;
                move_uploaded_file($tmp,$dest);
                $images[]=['filename'=>$out,'path'=>$dest];
            }
        } else {
            json_exit(['status'=>'error','error'=>'No images provided']);
        }

        // Process each image through AI analysis
        $analyses=[]; $embeds=[]; $newObjs=[];
        foreach($images as $img){
            $res=run_structured_analysis($img['path'], $propertyId);
            
            // Generate CLIP embedding for the image
            $embeddingResult = generate_clip_embedding($img['path']);
            if ($embeddingResult && isset($embeddingResult['embedding'])) {
                $res['embedding'] = $embeddingResult['embedding'];
                
                // Append CLIP embedding to property's embedding_club
                if($propertyId > 0){
                    append_to_embedding_club($propertyId, $embeddingResult['embedding']);
                }
            }
            
            $analyses[]=['filename'=>$img['filename'],'analysis'=>$res];
            $embeds[]=json_encode($res);
            
            // Extract structured data for feature summary building
            if(isset($res['structured']) && is_array($res['structured'])){
                $newObjs[]=$res['structured']; // Use the structured analysis data
            } else {
                $newObjs[]=normalize_analysis_result($res); // Fallback to normalized data
            }
            
            // Store in database if property ID provided
            if($propertyId>0){
                $picId=save_inspection_pic_sql($propertyId,$img['filename'],$res);
                $analyses[count($analyses)-1]['stored']=['iPPicID'=>$picId];
            }
            
            // Move to final location
            @rename($img['path'],INSPECTION_IMAGE_PATH.$img['filename']);
        }

        // Update property feature summary and embeddings if property ID provided
        $feature_summary=null;
        if($propertyId>0 && $newObjs) {
            $feature_summary=append_feature_summary($propertyId,$newObjs);
            if($embeds) update_property_embeddings($propertyId,$embeds);
        }
        
        $response = [
            'status' => 'success',
            'property_id' => $propertyId?:null,
            'stored' => array_map(function($a) { 
                return isset($a['stored']) ? $a['stored'] : null; 
            }, array_filter($analyses,function($a){return isset($a['stored']);})),
            'feature_summary' => $feature_summary ?? null,
            'stored_count' => count(array_filter($analyses,function($a){return isset($a['stored']);})),
            'embeddings_generated' => [
                'images' => !empty($embeds)
            ]
        ];
        echo json_encode($response, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
        exit;
        break;

    case 'debug_python':
        /**
         * Debug endpoint to test Python execution from PHP
         */
        header('Content-Type: application/json');
        
        $pythonScript = __DIR__ . DIRECTORY_SEPARATOR . 'analyze_image.py';
        $testImage = '../uploads/inspection_images/insp_prop6_1756971418.jpeg';
        
        // Test different Python commands
        $tests = [
            'python_version' => 'python --version 2>&1',
            'python3_version' => 'python3 --version 2>&1',
            'where_python' => 'where python 2>&1',
            'where_python3' => 'where python3 2>&1',
            'script_exists' => file_exists($pythonScript) ? 'exists' : 'not found',
            'test_image_exists' => file_exists($testImage) ? 'exists' : 'not found'
        ];
        
        $results = [];
        foreach ($tests as $name => $cmd) {
            if (in_array($name, ['script_exists', 'test_image_exists'])) {
                $results[$name] = $cmd;
            } else {
                $results[$name] = shell_exec($cmd);
            }
        }
        
        // Test actual Python script call
        if (file_exists($pythonScript) && file_exists($testImage)) {
            $cmd = "python \"$pythonScript\" \"$testImage\" 6 simple 2>&1";
            $results['python_script_test'] = shell_exec($cmd);
        }
        
        echo json_encode([
            'status' => 'debug',
            'python_tests' => $results,
            'script_path' => $pythonScript,
            'test_image_path' => $testImage
        ], JSON_PRETTY_PRINT);
        exit;
        break;

    default:
        /**
         * Handle unknown/invalid actions
         * Returns error message with the requested action name
         */
        json_exit(['status'=>'error','error'=>'Unknown action: '.$action],400);
        break;
}

// ===============================
// HELPER FUNCTIONS
// ===============================

/**
 * Parse price display string to numeric value
 * Handles various price formats including currency symbols
 * Used by property_detail endpoint for consistent price formatting
 * 
 * @param mixed $price_display Price string or number to parse
 * @return float|null Numeric price value or null if unparseable
 */
function parse_price_to_number($price_display) {
    // Handle already numeric values
    if (is_numeric($price_display)) {
        return floatval($price_display);
    }
    
    // Handle string values with currency symbols and formatting
    if (is_string($price_display)) {
        // Remove currency symbols, commas, and extract numeric value
        $numeric = preg_replace('/[^\d.]/', '', $price_display);
        return $numeric !== '' ? floatval($numeric) : null;
    }
    
    return null;
}
?>
