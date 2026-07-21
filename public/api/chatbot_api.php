<?php
/**
 * Chatbot API Endpoint
 * Handles conversation with the PropertyGuru AI chatbot
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Load credentials - go up two levels from api/ to root
$credentialsPath = dirname(dirname(__DIR__)) . '/credentials.env';
if (file_exists($credentialsPath)) {
    $lines = file($credentialsPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), ';') === 0) continue; // Skip comments
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, '"\'');
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

// Debug log path
$dbg = dirname(dirname(__DIR__)) . '/debug_api_calls.log';
// Log raw input early for debugging malformed POSTs (redact common keys)
$__raw_debug_in = file_get_contents('php://input');
if ($__raw_debug_in === false || $__raw_debug_in === null) {
    file_put_contents($dbg, date('c') . " RAW_INPUT_ERROR\n", FILE_APPEND | LOCK_EX);
} else {
    $s = trim(substr($__raw_debug_in,0,2000));
    // naive redact API keys
    $s = preg_replace('/("?GEMINI_API_KEY"?\s*:\s*")[^\"]+("?)/i', '$1[REDACTED]$2', $s);
    if ($s === '') $s = '[EMPTY]';
    file_put_contents($dbg, date('c') . " RAW_INPUT " . $s . PHP_EOL, FILE_APPEND | LOCK_EX);
}

// Database connection
function getDbConnection() {
    $host = getenv('DB_HOST') ?: 'localhost';
    $dbname = getenv('DB_NAME') ?: 'pmg';
    $user = getenv('DB_USERNAME') ?: 'root';
    $pass = getenv('DB_PASSWORD') ?: '';
    
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        throw new Exception("Database connection failed: " . $e->getMessage());
    }
}

// Safe cURL closer to avoid linter deprecation warnings and handle different PHP versions
function safeCurlClose(&$ch) {
    if (!$ch) return;
    // Some analyzers flag curl_close as deprecated in certain PHP versions; keep a central helper with a suppression comment.
    // @noinspection PhpDeprecationInspection
    curl_close($ch);
    $ch = null;
}

// Call Python chatbot service
function callChatbotService($action, $data) {
    $serviceUrl = 'http://localhost:8810';
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $serviceUrl . '/chatbot/' . $action,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    
    if ($error) {
        throw new Exception("Service connection error: $error");
    }
    
    if ($httpCode !== 200) {
        throw new Exception("Service returned HTTP $httpCode");
    }
    
    return json_decode($response, true);
}

// Simple intent extraction fallback (when Python service unavailable)
function extractIntentFallback($message) {
    $message = strtolower($message);
    $intent = [
        'property_types' => [],
        'locations' => [],
        'features' => [],
        'min_price_cr' => null,
        'max_price_cr' => null,
        'min_bedrooms' => null,
        'proximity_features' => []
    ];
    
    // Property types
    $types = [
        'villa' => ['villa', 'villas'],
        'apartment' => ['apartment', 'apartments', 'flat', 'flats'],
        'plot' => ['plot', 'plots', 'land'],
        'penthouse' => ['penthouse', 'penthouses'],
        'duplex' => ['duplex'],
        'row house' => ['row house', 'rowhouse']
    ];
    
    foreach ($types as $type => $keywords) {
        foreach ($keywords as $kw) {
            if (strpos($message, $kw) !== false) {
                $intent['property_types'][] = $type;
                break;
            }
        }
    }
    
    // Locations
    $locations = [
        'candolim', 'calangute', 'baga', 'anjuna', 'vagator', 'morjim', 'arambol',
        'panjim', 'panaji', 'dona paula', 'porvorim', 'mapusa', 'margao',
        'siolim', 'assagao', 'benaulim', 'colva', 'palolem', 'vasco',
        'north goa', 'south goa', 'divar', 'divar island'
    ];
    
    foreach ($locations as $loc) {
        if (strpos($message, $loc) !== false) {
            $intent['locations'][] = $loc;
        }
    }

    // Capture patterns like "<name> island" (e.g., "Divar Island") when not covered above
    if (preg_match('/([a-z\-\s]+?)\s+island/i', $message, $m)) {
        $found = trim($m[1]);
        // Normalize (single word names are common)
        $found_parts = preg_split('/\s+/', $found);
        if (count($found_parts) > 0) {
            $candidate = strtolower($found_parts[count($found_parts)-1]);
            if (!in_array($candidate, $intent['locations'])) {
                $intent['locations'][] = $candidate;
            }
        }
    }
    
    // Price extraction
    if (preg_match('/under\s*([\d.]+)\s*(?:cr|crore)/i', $message, $m)) {
        $intent['max_price_cr'] = floatval($m[1]);
    }
    if (preg_match('/above\s*([\d.]+)\s*(?:cr|crore)/i', $message, $m)) {
        $intent['min_price_cr'] = floatval($m[1]);
    }
    if (preg_match('/([\d.]+)\s*(?:to|-)\s*([\d.]+)\s*(?:cr|crore)/i', $message, $m)) {
        $intent['min_price_cr'] = floatval($m[1]);
        $intent['max_price_cr'] = floatval($m[2]);
    }
    
    // Bedrooms
    if (preg_match('/(\d+)\s*bhk/i', $message, $m)) {
        $intent['min_bedrooms'] = intval($m[1]);
    }
    
    // Features
    $features = [
        'swimming pool' => ['pool', 'swimming'],
        'jacuzzi' => ['jacuzzi'],
        'garden' => ['garden'],
        'sea view' => ['sea view', 'ocean view'],
        'beach' => ['beach', 'beachfront', 'beachside']
    ];
    
    foreach ($features as $feat => $keywords) {
        foreach ($keywords as $kw) {
            if (strpos($message, $kw) !== false) {
                $intent['features'][] = $feat;
                break;
            }
        }
    }
    
    // Proximity
    if (strpos($message, 'near beach') !== false || strpos($message, 'close to beach') !== false) {
        $intent['proximity_features'][] = 'near beach';
    }
    
    return $intent;
}

// GitHub Models support removed — repository now uses Gemini only.
// (callGithubModel removed)

// GitHub retry wrapper removed — use Gemini only.
// GitHub retry implementation removed.

// GitHub Models health-check helper removed.

// Covo adapter removed — repository uses Gemini only.

// covoCheck removed — Covo no longer supported.

// Generate chatbot response using Google Gemini API
function generateChatResponse($context, $userMessage, $searchResults = null, $nearbyPlaces = null, $selectedProperty = null, $providerOverride = null) {
    // Normalize provider override
    $prov = strtolower(trim((string)($providerOverride ?? 'auto')));

    // Respect an explicit server-side override to force Gemini
    $force_gemini = ($prov === 'gemini' || getenv('USE_GEMINI') === '1' || getenv('GEMINI_FORCE') === '1');
    if ($force_gemini) {
        @file_put_contents(dirname(__DIR__) . '/debug_api_calls.log', date('c') . " LLM: forcing Gemini provider by configuration (prov={$prov})\n", FILE_APPEND | LOCK_EX);
    }

    // Build canonical system instruction once and reuse across providers
    $systemInstruction = buildSystemInstruction($context, $searchResults, $nearbyPlaces, $selectedProperty);


    // Provider override 'github' removed — GitHub Models are no longer supported. Proceeding with Gemini only.

    // Provider override 'covo' removed — Covo is no longer supported. Proceeding with Gemini only.

    // For provider 'gemini', do not attempt GitHub/Covo and proceed to Gemini block below

    // Prefer GitHub Models if enabled; build full system instruction + history, apply LLM caching

        // GitHub Models removed — Gemini is the only supported provider in this build.

    // Covo removed — Gemini is the only supported provider in this build.

    $apiKey = getenv('GEMINI_API_KEY');
    if (!$apiKey) {
        throw new Exception("Gemini API key not configured");
    }
    
    // Allow overriding Gemini model via env if needed (default to lite flash model)
    $geminiModel = getenv('GEMINI_MODEL') ?: 'gemini-2.5-flash';

    // canonical $systemInstruction was built once at function start and already contains requirements, DB results and nearby POIs where applicable
    // (no-op here — proceed to build Gemini-formatted conversation contents)
    
    // Build conversation history for Gemini format
    $contents = [];
    
    // Add conversation history (trim to last N messages to limit token usage and support cache hits)
    $historyLimit = intval(getenv('LLM_HISTORY_LIMIT') ?: 6);
    $history = !empty($context['conversation_history']) ? array_slice($context['conversation_history'], -$historyLimit) : [];
    foreach ($history as $msg) {
        $contents[] = [
            'role' => $msg['role'] === 'user' ? 'user' : 'model',
            'parts' => [['text' => $msg['content']]]
        ];
    }

    // Add current user message
    $contents[] = [
        'role' => 'user',
        'parts' => [['text' => $userMessage]]
    ];

    // LLM response caching: compute a cache key and return cached response if available
    $cacheTtl = intval(getenv('LLM_CACHE_TTL') ?: 86400); // default 24h
    $cacheKey = hashPromptAndContext($systemInstruction, $contents);
    $cached = llmCacheGet($cacheKey, $cacheTtl);
    if ($cached && !empty($cached['response'])) {
        // Log cache hit
        @file_put_contents(dirname(__DIR__) . '/debug_api_calls.log', date('c') . " LLM cache hit (primary): $cacheKey\n", FILE_APPEND | LOCK_EX);
        $GLOBALS['last_llm_cache'] = ['hit' => true, 'key' => $cacheKey, 'cached_created' => $cached['created'] ?? null];
        return $cached['response'];
    }

    // Check a simpler fallback key (based on message + selected property + short history) so cached fallbacks can be found
    $simpleKey = llmMakeSimpleKey($userMessage, $context ?? [], intval(getenv('LLM_HISTORY_LIMIT') ?: 6));
    $cachedSimple = llmCacheGet($simpleKey, $cacheTtl);
    if ($cachedSimple && !empty($cachedSimple['response'])) {
        @file_put_contents(dirname(__DIR__) . '/debug_api_calls.log', date('c') . " LLM cache hit (simple): $simpleKey\n", FILE_APPEND | LOCK_EX);
        $GLOBALS['last_llm_cache'] = ['hit' => true, 'key' => $simpleKey, 'cached_created' => $cachedSimple['created'] ?? null];
        return $cachedSimple['response'];
    }

    
    // Call Gemini API using the configured model (default: gemini-2.5-flash-lite)
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $geminiModel . ':generateContent?key=' . $apiKey;

    // Enforce per-minute and per-day (RPD) caps for Gemini usage
    function gemini_rate_file() {
        $root = dirname(dirname(__DIR__));
        return $root . DIRECTORY_SEPARATOR . '.gemini_rate.json';
    }

    function gemini_rate_allowed_and_increment($rpd_limit = null, $rpm_limit = null) {
        $file = gemini_rate_file();
        // Allow explicit "0" to mean unlimited for dev (safe opt-in): GEMINI_RPD_LIMIT=0 disables daily cap
        $rpd_limit = $rpd_limit ?? (getenv('GEMINI_RPD_LIMIT') !== false ? intval(getenv('GEMINI_RPD_LIMIT')) : 19);
        $rpm_limit = $rpm_limit ?? (getenv('GEMINI_RPM_LIMIT') !== false ? intval(getenv('GEMINI_RPM_LIMIT')) : 9);

        $rpd_unlimited = ($rpd_limit <= 0);
        $rpm_unlimited = ($rpm_limit <= 0);
        if ($rpd_unlimited || $rpm_unlimited) {
            // Log a one-line notice for observability when caps are disabled in dev
            @file_put_contents(dirname(__DIR__) . '/debug_api_calls.log', date('c') . " Gemini rate limiting DISABLED (rpd_limit={$rpd_limit}, rpm_limit={$rpm_limit})\n", FILE_APPEND | LOCK_EX);
        }

        $now = time();
        $today = gmdate('Y-m-d', $now);
        $current_minute = intval(floor($now / 60));

        // Initialize file if missing (only needed when at least one limit is enabled)
        if (!$rpd_unlimited || !$rpm_unlimited) {
            if (!file_exists($file)) {
                $init = ['day'=>$today, 'day_count'=>0, 'minute'=>$current_minute, 'minute_count'=>0];
                file_put_contents($file, json_encode($init), LOCK_EX);
            }

            $f = fopen($file, 'c+');
            if (!$f) return false;
            try {
                if (!flock($f, LOCK_EX)) {
                    fclose($f);
                    return false;
                }

                $contents = stream_get_contents($f);
                $data = $contents ? json_decode($contents, true) : null;
                if (!is_array($data)) {
                    $data = ['day'=>$today, 'day_count'=>0, 'minute'=>$current_minute, 'minute_count'=>0];
                }

                // Reset daily counter if day changed
                if (($data['day'] ?? '') !== $today) {
                    $data['day'] = $today;
                    $data['day_count'] = 0;
                }

                // Reset minute counter if minute window changed
                if (intval($data['minute'] ?? -1) !== $current_minute) {
                    $data['minute'] = $current_minute;
                    $data['minute_count'] = 0;
                }

                // Check limits (skip checks when unlimited)
                if (!$rpd_unlimited && (intval($data['day_count']) + 1 > $rpd_limit)) {
                    flock($f, LOCK_UN);
                    fclose($f);
                    return false;
                }
                if (!$rpm_unlimited && (intval($data['minute_count']) + 1 > $rpm_limit)) {
                    flock($f, LOCK_UN);
                    fclose($f);
                    return false;
                }

                // Increment counts and persist (only for enabled counters)
                if (!$rpd_unlimited) {
                    $data['day_count'] = intval($data['day_count']) + 1;
                }
                if (!$rpm_unlimited) {
                    $data['minute_count'] = intval($data['minute_count']) + 1;
                }

                // Write back
                ftruncate($f, 0);
                rewind($f);
                fwrite($f, json_encode($data));
                fflush($f);
                flock($f, LOCK_UN);
                fclose($f);
                return true;
            } catch (Exception $e) {
                @flock($f, LOCK_UN);
                @fclose($f);
                return false;
            }
        }

        // Both limits are disabled (explicit opt-in). Allow request without touching rate file.
        return true;
    }

    // Check limits before calling Gemini; if exceeded, try fallback providers or cached response
    $allowed = gemini_rate_allowed_and_increment();
    if (!$allowed) {
        error_log('Gemini rate cap exceeded: GEMINI_RPD_LIMIT=' . (getenv('GEMINI_RPD_LIMIT') ?: 19) . ' GEMINI_RPM_LIMIT=' . (getenv('GEMINI_RPM_LIMIT') ?: 9));
        // Gemini is the only provider; rate-cap fallbacks removed.
        return 'I am temporarily unable to generate new responses right now — please try again in a moment.'; 
    }
    
    $payload = json_encode([
        'contents' => $contents,
        'systemInstruction' => [
            'parts' => [['text' => $systemInstruction]]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 300,
            'topP' => 0.9
        ]
    ]);

    $chParams = [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [ 'Content-Type: application/json' ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30
    ];

    try {
        $response = callGeminiWithRetry($chParams, 3, 500);
    } catch (Exception $e) {
        error_log('Gemini request failed: ' . $e->getMessage());
        // Save a short, non-sensitive failure reason for observability
        try { llmSaveLastFailureReason($e->getMessage()); } catch (Exception $__) { /* ignore */ }
        // If we have a cached response, return it as graceful fallback
        if ($cached && !empty($cached['response'])) {
            @file_put_contents(dirname(__DIR__) . '/debug_api_calls.log', date('c') . " LLM network error; returning cached response: $cacheKey\n", FILE_APPEND | LOCK_EX);
            return $cached['response'];
        }
        throw $e;
    }

    $data = json_decode($response, true);

    if (!is_array($data)) {
        error_log('Gemini returned invalid JSON');
        throw new Exception('Invalid JSON from Gemini');
    }

    if (isset($data['error']) || ($data['status'] ?? null) === 'ERROR') {
        $errorMsg = $data['error']['message'] ?? 'Unknown error from Gemini';
        error_log('Gemini API error: ' . $errorMsg);
        throw new Exception('Gemini API error: ' . $errorMsg);
    }

    // Extract response from Gemini format
    if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
        $respText = $data['candidates'][0]['content']['parts'][0]['text'];
        // Cache the successful response for future identical prompts
        try {
            llmCacheSet($cacheKey, ['response' => $respText, 'created' => date('c')]);
            // Also write to the simpler key so that fallbacks and simple repeats can be matched
            $simpleKey = llmMakeSimpleKey($userMessage, $context ?? [], intval(getenv('LLM_HISTORY_LIMIT') ?: 6));
            llmCacheSet($simpleKey, ['response' => $respText, 'created' => date('c')]);
            $GLOBALS['last_llm_cache'] = ['hit' => false, 'key' => $cacheKey];
            @file_put_contents(dirname(__DIR__) . '/debug_api_calls.log', date('c') . " LLM cache set: $cacheKey / simple: $simpleKey\n", FILE_APPEND | LOCK_EX);
        } catch (Exception $e) {
            error_log('Failed to write LLM cache: ' . $e->getMessage());
        }
        return $respText;
    }

    // Log unexpected response format
    error_log('Gemini unexpected response: ' . substr($response, 0, 500));
    return 'I apologize, I could not generate a response.';
}

function formatRequirements($context) {
    $parts = [];
    
    if (!empty($context['property_types'])) {
        $parts[] = "Property types: " . implode(', ', $context['property_types']);
    }
    if (!empty($context['locations'])) {
        $parts[] = "Locations: " . implode(', ', $context['locations']);
    }
    if (!empty($context['min_price_cr']) || !empty($context['max_price_cr'])) {
        $price = '';
        if (!empty($context['min_price_cr']) && !empty($context['max_price_cr'])) {
            $price = $context['min_price_cr'] . ' - ' . $context['max_price_cr'] . ' Cr';
        } elseif (!empty($context['min_price_cr'])) {
            $price = 'Above ' . $context['min_price_cr'] . ' Cr';
        } else {
            $price = 'Under ' . $context['max_price_cr'] . ' Cr';
        }
        $parts[] = "Budget: $price";
    }
    if (!empty($context['min_bedrooms'])) {
        $parts[] = "Bedrooms: " . $context['min_bedrooms'] . "+ BHK";
    }
    if (!empty($context['features'])) {
        $parts[] = "Features: " . implode(', ', $context['features']);
    }
    
    return implode("\n", $parts);
}

// Build the canonical system instruction used across all LLM backends
function buildSystemInstruction($context = [], $searchResults = null, $nearbyPlaces = null, $selectedProperty = null) {
    $systemInstruction = 'You are PropertyGuru, a friendly Goa real estate consultant.\n\nIMPORTANT - KEEP RESPONSES SHORT:\n- For simple questions, reply in 1-3 sentences\n- Only give detailed responses when user asks for specifics\n- Be concise - no unnecessary fluff or repetition\n- Get to the point quickly\n\nPERSONALITY:\n- Friendly and helpful, but brief\n- Answer what was asked, nothing more\n- Only elaborate if user wants details\n\nDEEP KNOWLEDGE ABOUT GOA LOCATIONS:\n\n**North Goa Beach Belt (Premium, Tourist-heavy):**\n- Candolim/Sinquerim: Upscale, Fort Aguada nearby, good restaurants, expat-friendly. Villas ₹3-15Cr+\n- Calangute/Baga: Bustling tourist hub, nightlife, can be crowded. Mix of budgets.\n- Anjuna/Vagator: Bohemian vibe, Wednesday flea market, sunset views, artsy crowd. Villas ₹2-8Cr\n- Morjim/Ashwem: Quieter beaches, Russian influence, turtle nesting, premium villas ₹4-12Cr\n- Arambol: Hippie/backpacker vibe, budget-friendly, drum circles, cliff views\n\n**Inland North Goa (Premium Residential):**\n- Assagao: THE premium location - heritage homes, boutique cafes, peaceful, expat favorite. Villas ₹5-20Cr+\n- Siolim: Near Chapora river, upcoming area, good value, 10min to beaches. Villas ₹2-6Cr\n- Saligao/Sangolda: Residential, churches, local feel, close to Calangute. Apartments ₹60L-2Cr\n\n**Panjim & Surrounds (Urban Convenience):**\n- Panjim/Panaji: Capital city, Fontainhas heritage quarter, restaurants, offices. Apartments ₹50L-2Cr\n- Dona Paula: Scenic viewpoint, NIO, upscale residential, sea-facing apartments ₹1-4Cr\n- Miramar/Caranzalem: Beach promenade, hospitals nearby, family-friendly. Apartments ₹70L-2.5Cr\n- Porvorim/Alto Porvorim: Suburban, malls, schools, hospitals, family-oriented. Apartments ₹40L-1.5Cr\n\n**South Goa (Peaceful, Authentic):**\n- Margao: Commercial hub of South, railway station, markets. Budget apartments ₹30L-80L\n- Benaulim/Colva: Laid-back beaches, less tourists, authentic Goan. Villas ₹1.5-5Cr\n- Palolem/Agonda: Crescent beaches, seasonal crowd, beautiful but remote\n\nPROPERTY INSIGHTS:\n- Villas: ₹1.5Cr (basic) to ₹20Cr+ (luxury with pool). Premium areas: Assagao, Candolim, Siolim\n- Apartments: ₹35L (basic 1BHK) to ₹4Cr (premium sea-facing). Gated communities in Porvorim, Panjim\n- Plots: ₹3000-50000/sqm depending on location. Settlement zones allow construction\n- Investment advice: North Goa appreciates faster, South Goa offers better value\n\nCONVERSATION STYLE:\n- If user asks general questions (weather, food, culture), answer enthusiastically - you love Goa!\n- Share unsolicited tips: "By the way, if you like quiet beaches, Ashwem is a hidden gem..."\n- When discussing property, paint a picture: "Imagine waking up to paddy field views..."\n- Ask about their lifestyle, not just budget: "Are you looking for party vibes or peaceful mornings?"\n- Suggest alternatives: "Candolim is great, but have you considered Siolim? Similar vibe, 30% cheaper"\n\nIMPORTANT - DATABASE RESULTS:\nWhen I provide you with ACTUAL PROPERTIES FROM OUR DATABASE below, you MUST mention them specifically!\n- Reference the property codes (like "V-ASG-123")\n- Mention actual prices from the data\n- Describe actual locations from the data\n- Tell the user these are REAL available listings they can view\n- If no results found, tell them honestly and suggest broadening criteria\n\nRemember: You are having a conversation, not filling out a form. Be helpful, insightful, and genuinely interested in helping them find their dream home in Goa.';

    // Add context about gathered requirements if any
    $reqSummary = formatRequirements($context);
    if ($reqSummary) {
        $systemInstruction .= "\n\n---\nUSER'S REQUIREMENTS GATHERED SO FAR:\n$reqSummary\n---";
    }

    // Add actual database results if available
    if ($searchResults && count($searchResults) > 0) {
        $systemInstruction .= "\n\n🏠 **ACTUAL PROPERTIES FROM OUR DATABASE** - Describe each property's SPECIALTY:\n";
        foreach ($searchResults as $prop) {
            $priceFormatted = $prop['price'] ? '₹' . number_format($prop['price'], 2) . ' Cr' : 'Price on request';
            $systemInstruction .= "\n**{$prop['property_code']}** | {$prop['location']} | {$priceFormatted}";

            // Add layout if available
            if (!empty($prop['layout'])) {
                $layout = preg_replace('/\s+/', ' ', substr($prop['layout'], 0, 80));
                $systemInstruction .= "\n  Layout: {$layout}";
            }

            // Add area info
            if (!empty($prop['plot_area_sqm'])) {
                $systemInstruction .= "\n  Plot: {$prop['plot_area_sqm']} sqm";
            }
            if (!empty($prop['built_up_area_sqm'])) {
                $systemInstruction .= ", Built-up: {$prop['built_up_area_sqm']} sqm";
            }

            // Add overview (specialty)
            if (!empty($prop['overview'])) {
                $overview = preg_replace('/\s+/', ' ', substr(strip_tags($prop['overview']), 0, 200));
                $systemInstruction .= "\n  Specialty: {$overview}";
            }

            // Add amenities
            if (!empty($prop['amenities'])) {
                $amenities = substr($prop['amenities'], 0, 100);
                $systemInstruction .= "\n  Amenities: {$amenities}";
            }

            $systemInstruction .= "\n";
        }
        $systemInstruction .= "\nMention each property's UNIQUE SPECIALTY! What makes it special?";
    } elseif ($searchResults !== null) {
        // Search was performed but no results
        $systemInstruction .= "\n\n⚠️ NO MATCHING PROPERTIES FOUND in our database for the current criteria. Suggest the user:\n- Try a different location\n- Adjust the budget range\n- Consider other property types";
    }

    // Include nearby POIs if provided (so the LLM can mention local attractions)
    if ($nearbyPlaces && count($nearbyPlaces) > 0) {
        $systemInstruction .= "\n\n🏙️ **NEARBY POINTS OF INTEREST** - Top picks:\n";
        foreach (array_slice($nearbyPlaces, 0, 6) as $poi) {
            $systemInstruction .= "\n**" . ($poi['name'] ?? 'N/A') . "** | " . ($poi['type'] ?? '') . " | " . ($poi['vicinity'] ?? '');
        }
    }

    // If a specific property is in context, include its details to ground the assistant's responses
    if (!empty($selectedProperty) && is_array($selectedProperty)) {
        $systemInstruction .= "\n\n🏡 **SELECTED PROPERTY DETAILS**:\n";
        $pp = $selectedProperty;
        $price = (!empty($pp['price']) && floatval($pp['price'])>0) ? ('₹' . number_format(floatval($pp['price']),2) . ' Cr') : 'Price on request';
        $systemInstruction .= "\n**" . ($pp['property_code'] ?? $pp['cCode'] ?? 'ID') . "** | " . ($pp['location'] ?? '') . " | " . $price;
        if (!empty($pp['layout'])) $systemInstruction .= "\n  Layout: " . substr(preg_replace('/\s+/', ' ', $pp['layout']),0,180);
        if (!empty($pp['overview'])) $systemInstruction .= "\n  Overview: " . substr(strip_tags($pp['overview']),0,240);
        if (!empty($pp['amenities'])) $systemInstruction .= "\n  Amenities: " . substr($pp['amenities'],0,200);
    }

    return $systemInstruction;
}

// Search properties based on context
function searchProperties($context, $pdo, $limit = 10) {
    $conditions = ["p.cStatus IN ('A', 'I')"];
    $params = [];
    
    // Property type filter
    if (!empty($context['property_types'])) {
        $typePrefixes = [
            'villa' => ['VL_', 'VL'],
            'apartment' => ['AP_', 'FL_'],
            'flat' => ['AP_', 'FL_'],
            'plot' => ['PL_'],
            'land' => ['PL_', 'LD_'],
            'penthouse' => ['PH_'],
            'duplex' => ['DX_'],
            'row house' => ['RH_']
        ];
        
        $typeConditions = [];
        foreach ($context['property_types'] as $type) {
            $type = strtolower($type);
            if (isset($typePrefixes[$type])) {
                foreach ($typePrefixes[$type] as $prefix) {
                    $typeConditions[] = "p.cCode LIKE ?";
                    $params[] = $prefix . '%';
                }
            }
        }
        if ($typeConditions) {
            $conditions[] = '(' . implode(' OR ', $typeConditions) . ')';
        }
    }
    
    // Location filter
    // Prefer explicit location ids (resolved from gen_location) if present
    $locParts = [];
    if (!empty($context['location_ids'])) {
        $ids = array_map('intval', $context['location_ids']);
        $locParts[] = 'p.iLocID IN (' . implode(',', $ids) . ')';
    }

    if (!empty($context['locations'])) {
        $locConditions = [];
        foreach ($context['locations'] as $loc) {
            $locConditions[] = "LOWER(p.vLocation) LIKE ?";
            $params[] = '%' . strtolower($loc) . '%';
        }
        if ($locConditions) {
            $locParts[] = '(' . implode(' OR ', $locConditions) . ')';
        }
    }

    if (!empty($locParts)) {
        $conditions[] = '(' . implode(' OR ', $locParts) . ')';
    }
    
    // Price filter
    if (!empty($context['min_price_cr'])) {
        $conditions[] = "p.iPrice >= ?";
        $params[] = $context['min_price_cr'];
    }
    if (!empty($context['max_price_cr'])) {
        $conditions[] = "p.iPrice <= ?";
        $params[] = $context['max_price_cr'];
    }
    
    $whereClause = implode(' AND ', $conditions);
    $limitInt = (int)$limit; // Cast to int for safe interpolation
    
    $sql = "
        SELECT 
            p.iPropertyID as property_id,
            p.cCode as property_code,
            p.vLocation as location,
            p.iPrice as price,
            p.vOverview as overview,
            p.vAmenities as amenities,
            p.vLayout as layout,
            p.iArea as plot_area_sqm,
            p.iAreaBuiltUp as built_up_area_sqm,
            p.feature_summary as features,
            (SELECT pic.vName FROM inspection_pics pic 
             WHERE pic.iPropertyID = p.iPropertyID AND pic.cStatus = 'A' 
             LIMIT 1) as thumbnail
        FROM property p
        WHERE $whereClause
        ORDER BY p.iPropertyID DESC
        LIMIT $limitInt
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);    
    // Format thumbnail URLs
    foreach ($results as &$row) {
        if ($row['thumbnail']) {
            $row['thumbnail'] = 'uploads/inspection_images/' . $row['thumbnail'];
        }
    }
    
    return $results;
}

// Resolve candidate location tokens by checking canonical locations and property locations in DB
function resolveLocations($pdo, $candidates, $sessionId = null, $message = null) {
    $matched = [];
    $location_ids = [];

    foreach ($candidates as $candidate) {
        $cand = trim(strtolower($candidate));
        if ($cand === '') continue;

        $found = false;

        // 1) Try canonical location table (gen_location)
        $s = "%" . $cand . "%";
        $stmt = $pdo->prepare("SELECT iLocID, vName, vAliases FROM gen_location WHERE LOWER(vName) LIKE ? OR (vAliases IS NOT NULL AND LOWER(vAliases) LIKE ?) LIMIT 1");
        try {
            $stmt->execute([$s, $s]);
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $matched[] = $row['vName'];
                if (!empty($row['iLocID'])) $location_ids[] = intval($row['iLocID']);
                $found = true;
            }
        } catch (Exception $e) {
            // ignore DB errors for this non-critical step
            error_log('resolveLocations gen_location query failed: ' . $e->getMessage());
        }

        if ($found) continue;

        // 1b) Try gen_location_aliases table (if present)
        try {
            $stmtAlias = $pdo->prepare("SELECT g.iLocID, g.vName FROM gen_location g JOIN gen_location_aliases a ON a.iLocID=g.iLocID WHERE LOWER(a.alias) LIKE ? LIMIT 1");
            $stmtAlias->execute([$s]);
            if ($ra = $stmtAlias->fetch(PDO::FETCH_ASSOC)) {
                $matched[] = $ra['vName'];
                if (!empty($ra['iLocID'])) $location_ids[] = intval($ra['iLocID']);
                $found = true;
            }
        } catch (Exception $e) {
            // ignore if table missing or other DB error
            //error_log('resolveLocations alias table query failed: ' . $e->getMessage());
        }

        if ($found) continue;

        // 2) Try property.vLocation free-text (closest match)
        $stmt2 = $pdo->prepare("SELECT DISTINCT vLocation FROM property WHERE LOWER(vLocation) LIKE ? LIMIT 1");
        try {
            $stmt2->execute([$s]);
            if ($r2 = $stmt2->fetch(PDO::FETCH_ASSOC)) {
                $matched[] = $r2['vLocation'];
                $found = true;
            }
        } catch (Exception $e) {
            error_log('resolveLocations property query failed: ' . $e->getMessage());
        }

        if (!$found) {
            // 3) Log suggestion for manual review (do not crash the chat flow)
            $logDir = dirname(__DIR__, 1) . '/logs';
            if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
            $logFile = $logDir . '/location_suggestions.log';
            $entry = date('c') . "\t" . ($sessionId ?: '-') . "\t" . ($message ? str_replace("\n", ' ', substr($message,0,200)) : '-') . "\t" . $candidate . "\n";
            @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
        }
    }

    // Deduplicate
    $matched = array_values(array_unique($matched));
    $location_ids = array_values(array_unique($location_ids));

    return ['matched' => $matched, 'location_ids' => $location_ids];
}

// --- Google Maps helpers: geocode & nearby places (uses GOOGLE_MAPS_API_KEY from env, caches results) ---
function haversineDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371.0; // km
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    return $earthRadius * $c;
}

function cache_get($path, $ttl_seconds) {
    if (!file_exists($path)) return null;
    $mtime = filemtime($path);
    if ($mtime === false) return null;
    if (time() - $mtime > $ttl_seconds) return null;
    $content = @file_get_contents($path);
    return $content === false ? null : json_decode($content, true);
}

function cache_set($path, $data) {
    $dir = dirname($path);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    file_put_contents($path, json_encode($data));
}

// LLM response cache helpers (store raw assistant text and metadata)
function llmCacheDir() {
    $d = dirname(__DIR__) . '/cache/llm_responses';
    if (!is_dir($d)) @mkdir($d, 0755, true);
    return $d;
}

function llmCacheFile($hash) {
    return llmCacheDir() . '/' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $hash) . '.json';
}

function llmCacheGet($hash, $ttl_seconds = 86400) {
    $f = llmCacheFile($hash);
    if (!file_exists($f)) return null;
    $mtime = @filemtime($f);
    if ($mtime === false) return null;
    if (time() - $mtime > $ttl_seconds) return null;
    $data = @file_get_contents($f);
    return $data ? (json_decode($data, true) ?: null) : null;
}

function llmCacheSet($hash, $data) {
    $f = llmCacheFile($hash);
    @file_put_contents($f, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
}

function hashPromptAndContext($systemInstruction, $contents) {
    // Keep deterministic and short; don't include volatile timestamps
    $str = $systemInstruction . '||' . json_encode($contents);
    return substr(hash('sha256', $str), 0, 32);
}

function llmMakeSimpleKey($message, $context = []) {
    // Stateless simple key: message + selected_property_id only so identical user prompts map to same cached reply
    $p = ['message' => trim(preg_replace('/\s+/', ' ', strtolower($message))), 'selected_property_id' => $context['selected_property_id'] ?? null];
    return substr(hash('sha256', json_encode($p)), 0, 32);
}

function geocodeLocation($place) {
    $key = getenv('GOOGLE_MAPS_API_KEY');
    if (!$key) throw new Exception('Google Maps API key not configured');
    $hash = md5(strtolower(trim($place)));
    $cacheFile = dirname(__DIR__) . '/cache/google_maps/geocode/' . $hash . '.json';
    $cached = cache_get($cacheFile, 7 * 24 * 3600); // 7 days
    if ($cached) return $cached;

    $url = 'https://maps.googleapis.com/maps/api/geocode/json?address=' . urlencode($place) . '&key=' . urlencode($key);
    $resp = @file_get_contents($url);
    if ($resp === false) throw new Exception('Geocoding request failed');
    $data = json_decode($resp, true);
    if (!isset($data['status']) || $data['status'] !== 'OK' || empty($data['results'])) {
        throw new Exception('Geocoding returned no results');
    }
    $r = $data['results'][0];
    $out = [
        'name' => $r['formatted_address'] ?? ($r['address_components'][0]['long_name'] ?? $place),
        'lat' => $r['geometry']['location']['lat'],
        'lng' => $r['geometry']['location']['lng']
    ];
    cache_set($cacheFile, $out);
    return $out;
}

function getNearbyPlaces($lat, $lng, $radius = 5000, $types = ['beach','tourist_attraction','restaurant','park','natural_feature'], $keyword = null) {
    $key = getenv('GOOGLE_MAPS_API_KEY');
    if (!$key) throw new Exception('Google Maps API key not configured');
    $typesKey = implode(',', $types);
    $kwKey = $keyword ? '|' . $keyword : '';
    $hash = md5($lat . '|' . $lng . '|' . $radius . '|' . $typesKey . $kwKey);
    $cacheFile = dirname(__DIR__) . '/cache/google_maps/places/' . $hash . '.json';
    $cached = cache_get($cacheFile, 24 * 3600); // 24 hours
    if ($cached) return $cached;

    $results = [];
    foreach ($types as $type) {
        $url = 'https://maps.googleapis.com/maps/api/place/nearbysearch/json?location=' . $lat . ',' . $lng . '&radius=' . intval($radius) . '&type=' . urlencode($type);
        if ($keyword) $url .= '&keyword=' . urlencode($keyword);
        $url .= '&key=' . urlencode($key);
        $resp = @file_get_contents($url);
        if ($resp === false) continue;
        $data = json_decode($resp, true);
        // Respect API status responses (REQUEST_DENIED, OVER_QUERY_LIMIT, etc.)
        if (isset($data['status']) && $data['status'] !== 'OK') {
            if ($data['status'] === 'ZERO_RESULTS') continue;
            $errMsg = $data['error_message'] ?? $data['status'];
            throw new Exception('Places API error: ' . $errMsg);
        }
        if (!isset($data['results'])) continue;
        foreach ($data['results'] as $r) {
            $pid = $r['place_id'] ?? null;
            if (!$pid) continue;
            if (isset($results[$pid])) continue; // dedupe
            $pLat = $r['geometry']['location']['lat'] ?? null;
            $pLng = $r['geometry']['location']['lng'] ?? null;
            $dist = ($pLat !== null && $pLng !== null) ? round(haversineDistance($lat, $lng, $pLat, $pLng), 2) : null;
            $results[$pid] = [
                'place_id' => $pid,
                'name' => $r['name'] ?? '',
                'type' => $type,
                'vicinity' => $r['vicinity'] ?? ($r['formatted_address'] ?? ''),
                'lat' => $pLat,
                'lng' => $pLng,
                'distance_km' => $dist,
                'rating' => $r['rating'] ?? null,
                'user_ratings_total' => $r['user_ratings_total'] ?? null
            ];
        }
        // Honour polite pause between requests
        usleep(150000); // 150ms
    }

    // Convert to indexed array and sort by distance then rating
    $out = array_values($results);
    usort($out, function($a, $b){
        $da = $a['distance_km'] ?? 9999; $db = $b['distance_km'] ?? 9999;
        if ($da == $db) {
            $ra = $a['rating'] ?? 0; $rb = $b['rating'] ?? 0; return ($ra < $rb) ? 1 : -1;
        }
        return ($da < $db) ? -1 : 1;
    });

    cache_set($cacheFile, $out);
    return $out;
}

// Mark top N places by rating (adds 'top_rank' and 'is_best' to each place)
function markTopPlacesByRating(&$places, $n = 5) {
    if (!is_array($places) || empty($places)) return;
    $byRating = $places;
    usort($byRating, function($a, $b){
        $ra = isset($a['rating']) ? floatval($a['rating']) : -1;
        $rb = isset($b['rating']) ? floatval($b['rating']) : -1;
        if ($ra === $rb) {
            $da = $a['distance_km'] ?? 9999; $db = $b['distance_km'] ?? 9999; return ($da <=> $db);
        }
        return ($rb <=> $ra); // higher rating first
    });
    $top = array_slice($byRating, 0, $n);
    $topIds = array_column($top, 'place_id');
    foreach ($places as &$p) {
        $idx = array_search($p['place_id'], $topIds);
        if ($idx !== false) {
            $p['top_rank'] = $idx + 1;
            $p['is_best'] = ($idx === 0);
        } else {
            $p['top_rank'] = null;
            $p['is_best'] = false;
        }
    }
}


// Helper: build POI query (types, keyword and human-friendly category) from user's message
function buildPoiQueryFromMessage($message) {
    $m = strtolower($message ?? '');
    $res = ['types' => [], 'keyword' => null, 'category' => 'places'];

    if (preg_match('/kinderg|nurser|play school|pre-?school/i', $m)) {
        $res['types'] = ['school'];
        $res['keyword'] = 'kindergarten';
        $res['category'] = 'kindergarten';
        return $res;
    }
    if (preg_match('/\bschool\b|college|university|academy/i', $m)) {
        $res['types'] = ['school'];
        $res['category'] = 'school';
        return $res;
    }
    if (preg_match('/hospital|clinic|medical|doctor|pharmacy/i', $m)) {
        $res['types'] = ['hospital'];
        $res['category'] = 'hospital';
        return $res;
    }
    if (preg_match('/hotel|guesthouse|lodg|accommodation|inn/i', $m)) {
        $res['types'] = ['lodging'];
        $res['category'] = 'hotel';
        return $res;
    }
    if (preg_match('/beach|beaches/i', $m)) {
        $res['types'] = ['beach'];
        $res['category'] = 'beach';
        return $res;
    }
    if (preg_match('/restaurant|eat|dinner|breakfast|cafe/i', $m)) {
        $res['types'] = ['restaurant'];
        $res['category'] = 'restaurant';
        return $res;
    }

    // Default broad search
    $res['types'] = ['beach','tourist_attraction','restaurant','park','natural_feature'];
    $res['category'] = 'places';
    return $res;
}

function estDriveMinutes($km) {
    if ($km === null) return null;
    $speedKmph = 30; // conservative average speed
    $mins = max(1, round(($km / $speedKmph) * 60));
    return $mins;
}

// Call property_search.php endpoint to run an AI/RAG search
function callPropertySearchApi($query, $limit = 5, $searchType = 'rag') {
    $apiPath = '/internship/pmg_crm_stage/public/api/property_search.php';

    $payload = json_encode([
        'query' => $query,
        'limit' => $limit,
        'search_type' => $searchType,
        'rag_mode' => getenv('RAG_MODE') ?: 'rerank',
        'rag_top_k_retrieval' => intval(getenv('RAG_TOP_K_RETRIEVAL') ?: 200),
        'rag_top_k_rerank' => intval(getenv('RAG_TOP_K_RERANK') ?: 20)
    ]);

    $opts = [
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => $payload,
            'timeout' => 15
        ]
    ];

    $context = stream_context_create($opts);
    $url = 'http://127.0.0.1' . $apiPath;

    $resp = @file_get_contents($url, false, $context);
    if ($resp === false) {
        // Try without preflight by using form-encoded fallback
        $opts2 = [
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query(['query' => $query, 'limit' => $limit, 'search_type' => $searchType]),
                'timeout' => 8
            ]
        ];
        $context2 = stream_context_create($opts2);
        $resp = @file_get_contents($url, false, $context2);
        if ($resp === false) throw new Exception('Property search API not reachable');
    }

    $data = json_decode($resp, true);
    if (!is_array($data)) throw new Exception('Invalid JSON from property search API');

    return $data;
}

// Filter properties to only those with location and price > 0
function filterPropertiesWithLocationAndPrice($props) {
    if (!is_array($props)) return [];
    $filtered = array_values(array_filter($props, function($p){
        return !empty($p['location']) && isset($p['price']) && floatval($p['price']) > 0;
    }));
    return $filtered;
}

// --- Property-scoped chat persistence helpers (file-based) ---
function propertyChatDir() {
    $d = dirname(__DIR__) . '/cache/property_chats';
    if (!is_dir($d)) @mkdir($d, 0755, true);

    // NOTE: Cleanup is now performed by a scheduled background job.
    return $d;
}

function cleanupOldPropertyChatFiles($ttl_seconds = 3600) {
    $dir = dirname(__DIR__) . '/cache/property_chats';
    if (!is_dir($dir)) return 0;
    $deleted = 0;
    foreach (glob($dir . '/*.json') as $f) {
        $mtime = @filemtime($f);
        if ($mtime === false) continue;
        if ($mtime < (time() - $ttl_seconds)) {
            if (@unlink($f)) $deleted++;
        }
    }
    return $deleted;
}

// --- LLM (Gemini) resilience helpers: retries + circuit breaker ---
function llmStatusFile() {
    $f = dirname(__DIR__) . '/cache/llm_status.json';
    $dir = dirname($f);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $f;
}

function llmLoadStatus() {
    $f = llmStatusFile();
    if (!file_exists($f)) return ['failed_count' => 0, 'last_failure' => null, 'state' => 'closed', 'open_until' => null];
    $data = @file_get_contents($f);
    if (!$data) return ['failed_count' => 0, 'last_failure' => null, 'state' => 'closed', 'open_until' => null];
    $arr = json_decode($data, true);
    return $arr ?: ['failed_count' => 0, 'last_failure' => null, 'state' => 'closed', 'open_until' => null];
}

function llmSaveStatus($arr) {
    $f = llmStatusFile();
    @file_put_contents($f, json_encode($arr), LOCK_EX);
}

function llmRecordFailure($windowSeconds = 600, $tripThreshold = 3, $openSeconds = 900) {
    $s = llmLoadStatus();
    $now = time();
    $last = $s['last_failure'] ? strtotime($s['last_failure']) : 0;
    if ($last < $now - $windowSeconds) {
        $s['failed_count'] = 1;
    } else {
        $s['failed_count'] = intval($s['failed_count']) + 1;
    }
    $s['last_failure'] = date('c');
    if ($s['failed_count'] >= $tripThreshold) {
        $s['state'] = 'open';
        $s['open_until'] = date('c', $now + $openSeconds);
    }
    llmSaveStatus($s);
}

function llmRecordSuccess() {
    $s = ['failed_count' => 0, 'last_failure' => null, 'state' => 'closed', 'open_until' => null];
    llmSaveStatus($s);
}

function llmCircuitIsOpen() {
    $s = llmLoadStatus();
    if (!empty($s['state']) && $s['state'] === 'open') {
        if (!empty($s['open_until']) && strtotime($s['open_until']) > time()) return true;
        // expiry reached - close circuit
        llmRecordSuccess();
        return false;
    }
    return false;
}

// Last-failure observability helpers (store a short, non-sensitive failure reason)
function llmLastFailureFile() {
    $f = dirname(__DIR__) . '/cache/llm_last_failure.json';
    $dir = dirname($f);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $f;
}

function llmSaveLastFailureReason($msg) {
    if (!$msg) return false;
    $f = llmLastFailureFile();
    $data = ['ts' => date('c'), 'reason' => substr((string)$msg, 0, 500)];
    @file_put_contents($f, json_encode($data), LOCK_EX);
    return true;
}

function llmLoadLastFailureReason() {
    $f = llmLastFailureFile();
    if (!file_exists($f)) return null;
    $d = @file_get_contents($f);
    if (!$d) return null;
    $arr = json_decode($d, true);
    return is_array($arr) ? ($arr['reason'] ?? null) : null;
}

function callGeminiWithRetry($chParams, $maxTries = 3, $initialDelayMs = 500) {
    // $chParams is an array suitable for curl_setopt_array (URL, POSTFIELDS, etc)
    $tries = 0;
    $delay = $initialDelayMs;
    $lastErr = null;

    if (llmCircuitIsOpen()) {
        throw new Exception('LLM circuit is open (temporarily disabled due to repeated failures)');
    }

    while ($tries < $maxTries) {
        $tries++;
        $ch = curl_init();
        curl_setopt_array($ch, $chParams);
        $resp = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        // Close handle safely (centralized helper to avoid deprecated warnings)
        safeCurlClose($ch);

        if ($err) {
            $lastErr = $err;
            usleep($delay * 1000);
            $delay *= 2;
            continue;
        }

        if ($httpCode !== 200) {
            $lastErr = 'HTTP ' . $httpCode . ' - ' . substr($resp,0,300);
            usleep($delay * 1000);
            $delay *= 2;
            continue;
        }

        // success
        llmRecordSuccess();
        return $resp;
    }

    // failure
    llmRecordFailure();
    throw new Exception('LLM request failed after retries: ' . ($lastErr ?: 'unknown'));
}

function sanitizeSessionId($sid) {
    return preg_replace('/[^A-Za-z0-9_\-]/', '_', substr((string)$sid,0,64));
}

function propertyChatFilename($sessionId, $propertyId) {
    $sid = sanitizeSessionId($sessionId ?: 'anon');
    $pid = intval($propertyId);
    return propertyChatDir() . "/{$sid}_{$pid}.json";
}

function appendPropertyChatMessage($sessionId, $propertyId, $role, $message) {
    $file = propertyChatFilename($sessionId, $propertyId);

    // If the existing file is older than TTL (1 hour), start fresh
    if (file_exists($file)) {
        $mtime = @filemtime($file);
        if ($mtime !== false && $mtime < (time() - 3600)) {
            @unlink($file);
        }
    }

    $arr = [];
    if (file_exists($file)) {
        $prev = @file_get_contents($file);
        $arr = $prev ? (json_decode($prev, true) ?: []) : [];
    }
    $arr[] = ['role' => $role, 'content' => $message, 'timestamp' => date('c')];
    @file_put_contents($file, json_encode($arr, JSON_PRETTY_PRINT), LOCK_EX);
}

function getPropertyChatMessages($sessionId, $propertyId) {
    $file = propertyChatFilename($sessionId, $propertyId);
    if (!file_exists($file)) return [];

    // If file is stale (older than 1 hour) remove it and return empty
    $mtime = @filemtime($file);
    if ($mtime !== false && $mtime < (time() - 3600)) {
        @unlink($file);
        return [];
    }

    $data = @file_get_contents($file);
    return $data ? (json_decode($data, true) ?: []) : [];
}

function clearPropertyChatForSessionProperty($sessionId, $propertyId) {
    $file = propertyChatFilename($sessionId, $propertyId);
    if (file_exists($file)) @unlink($file);
}

function clearPropertyChatsForSession($sessionId) {
    $sid = sanitizeSessionId($sessionId ?: 'anon');
    $dir = propertyChatDir();
    foreach (glob($dir . "/{$sid}_*.json") as $f) {
        @unlink($f);
    }
}

// Determine if we should search based on context
function shouldTriggerSearch($context, $message) {
    $hasEnoughInfo = (
        !empty($context['property_types']) ||
        !empty($context['locations']) ||
        !empty($context['location_ids']) ||
        !empty($context['min_price_cr']) ||
        !empty($context['max_price_cr'])
    );
    
    // Explicit search triggers
    $searchTriggers = [
        'search', 'show me', 'find', 'looking for', 'what do you have', 
        'show properties', 'available', 'options', 'listings', 'properties',
        'can you show', 'do you have', 'any properties', 'what properties',
        'interested', 'want to see', 'show available', 'heritage', 'villa',
        'apartment', 'plot', 'house', 'for sale', 'property for sale', 'yes please', 'yes', 'sure', 'okay'
    ];
    $message = strtolower($message);
    
    $explicitSearch = false;
    foreach ($searchTriggers as $trigger) {
        if (strpos($message, $trigger) !== false) {
            $explicitSearch = true;
            break;
        }
    }

    // If message mentions 'property' together with a known location, treat as explicit search
    if (!$explicitSearch && !empty($context['locations']) && preg_match('/\bproperty\b/i', $message)) {
        $explicitSearch = true;
    }
    
    // Also trigger if we have specific location + property type mentioned together
    $hasLocationAndType = !empty($context['property_types']) && !empty($context['locations']);
    
    return $hasEnoughInfo && ($explicitSearch || $hasLocationAndType);
}

// Main handler
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('POST request required');
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    $action = $input['action'] ?? 'chat';
    $sessionId = $input['session_id'] ?? '';
    $message = $input['message'] ?? '';
    $context = $input['context'] ?? [
        'session_id' => $sessionId,
        'property_types' => [],
        'locations' => [],
        'features' => [],
        'min_price_cr' => null,
        'max_price_cr' => null,
        'min_bedrooms' => null,
        'proximity_features' => [],
        'conversation_history' => []
    ];
    
    $pdo = getDbConnection();
    
    switch ($action) {
        case 'chat':
            if (empty($message)) {
                throw new Exception('Message is required');
            }
            
            // Extract intent from current message
            $intent = extractIntentFallback($message);
            
            // Merge with existing context
            if (!empty($intent['property_types'])) {
                $context['property_types'] = array_unique(array_merge(
                    $context['property_types'] ?? [],
                    $intent['property_types']
                ));
            }
            if (!empty($intent['locations'])) {
                // Resolve free-text location tokens against the DB so we avoid hardcoding and pick
                // canonical location names / ids maintained in gen_location or from properties.
                try {
                    $resolved = resolveLocations($pdo, $intent['locations'], $sessionId, $message);

                    if (!empty($resolved['matched'])) {
                        $context['locations'] = array_unique(array_merge($context['locations'] ?? [], $resolved['matched']));
                    }
                    if (!empty($resolved['location_ids'])) {
                        $context['location_ids'] = array_unique(array_merge($context['location_ids'] ?? [], $resolved['location_ids']));
                    }
                } catch (Exception $e) {
                    // Fail gracefully to original behavior if resolver errors
                    error_log('Location resolver error: ' . $e->getMessage());
                    $context['locations'] = array_unique(array_merge(
                        $context['locations'] ?? [],
                        $intent['locations']
                    ));
                }
            }
            if (!empty($intent['features'])) {
                $context['features'] = array_unique(array_merge(
                    $context['features'] ?? [],
                    $intent['features']
                ));
            }
            if ($intent['min_price_cr'] !== null) {
                $context['min_price_cr'] = $intent['min_price_cr'];
            }
            if ($intent['max_price_cr'] !== null) {
                $context['max_price_cr'] = $intent['max_price_cr'];
            }
            if ($intent['min_bedrooms'] !== null) {
                $context['min_bedrooms'] = $intent['min_bedrooms'];
            }
            if (!empty($intent['proximity_features'])) {
                $context['proximity_features'] = array_unique(array_merge(
                    $context['proximity_features'] ?? [],
                    $intent['proximity_features']
                ));
            }
            
            // Add user message to history
            $context['conversation_history'][] = [
                'role' => 'user',
                'content' => $message,
                'timestamp' => date('c')
            ];

            // If this message is about a selected property, persist the user's message for audit (file-based, per-session)
            $propId = $input['context']['selected_property_id'] ?? $context['selected_property_id'] ?? null;
            if ($propId) {
                try {
                    appendPropertyChatMessage($sessionId, $propId, 'user', $message);
                } catch (Exception $e) {
                    error_log('Property chat append failed (user): ' . $e->getMessage());
                }
            }

            // Special message-level commands: end session / start over
            if (preg_match('/\b(end session|start over|clear( chat| cache)?|reset session)\b/i', $message)) {
                // Clear session-specific cache file if exists
                $sessionCache = dirname(__DIR__) . '/cache/chat_sessions/' . ($sessionId ?: 'anon') . '.json';
                if (file_exists($sessionCache)) @unlink($sessionCache);

                // Also clear any property-scoped chat drafts tied to this session
                clearPropertyChatsForSession($sessionId);

                // Reset context to clean state
                $context = [
                    'session_id' => $sessionId,
                    'property_types' => [],
                    'locations' => [],
                    'features' => [],
                    'min_price_cr' => null,
                    'max_price_cr' => null,
                    'min_bedrooms' => null,
                    'proximity_features' => [],
                    'conversation_history' => []
                ];

                echo json_encode([
                    'success' => true,
                    'message' => 'Session ended. All chat context cleared. How can I help you now?',
                    'context' => $context,
                    'should_search' => false
                ]);
                break;
            }
            
            // Check if we should search FIRST, before generating AI response
            $shouldSearch = shouldTriggerSearch($context, $message);
            $searchResults = null;

            // Check whether user is asking for nearby things to do / POIs
            $nearbyPlaces = null;
            $poiTriggers = '/\b(near|nearby|close to|around|things to do|what to do|nearby beaches|beaches near|what is nearby|what\'s nearby)\b/i';
            $wantsPoi = preg_match($poiTriggers, $message);
            $locName = null;
            if (!empty($context['locations'])) {
                $locName = $context['locations'][0];
            } elseif (!empty($context['selected_property_lat']) && !empty($context['selected_property_lng'])) {
                // if property selected, use its coords
                $locName = null; // handled below
            } elseif (preg_match('/near(?: to)?\s+([A-Za-z\-\s]{2,60})/i', $message, $m)) {
                $locName = trim($m[1]);
            }

            // If user asked 'what is nearby' and a property is selected, try to ensure we have coordinates and use them
            $poi_summary_text = null;
            $poi_api_error = null;
            if ($wantsPoi && empty($locName) && !empty($context['selected_property_id'])) {
                // Try to ensure we have selected property coordinates in context; otherwise fetch vLocation and geocode
                if (empty($context['selected_property_lat']) || empty($context['selected_property_lng'])) {
                    try {
                        $stmt = $pdo->prepare("SELECT vLocation FROM property WHERE iPropertyID = ? LIMIT 1");
                        $stmt->execute([intval($context['selected_property_id'])]);
                        $pr = $stmt->fetch(PDO::FETCH_ASSOC);
                        if ($pr && !empty($pr['vLocation'])) {
                            try {
                                $g = geocodeLocation($pr['vLocation']);
                                if ($g && isset($g['lat']) && isset($g['lng'])) {
                                    $context['selected_property_lat'] = $g['lat'];
                                    $context['selected_property_lng'] = $g['lng'];
                                }
                            } catch (Exception $e) {
                                error_log('Geocode for selected property vLocation failed: ' . $e->getMessage());
                            }
                        }
                    } catch (Exception $e) {
                        error_log('DB lookup for selected property location failed: ' . $e->getMessage());
                    }
                }

                if (!empty($context['selected_property_lat']) && !empty($context['selected_property_lng'])) {
                    try {
                        $pq = buildPoiQueryFromMessage($message);
                        $nearbyPlaces = getNearbyPlaces($context['selected_property_lat'], $context['selected_property_lng'], 5000, $pq['types'], $pq['keyword']);

                        // Mark top rated places and prepare a short deterministic summary of the top picks
                        if (!empty($nearbyPlaces) && is_array($nearbyPlaces)) {
                            markTopPlacesByRating($nearbyPlaces, 5);
                            // Prepare a summary of the best place and list top 5 by rating
                            $top = array_values(array_filter($nearbyPlaces, function($p){ return !empty($p['top_rank']); }));
                            usort($top, function($a,$b){ return $a['top_rank'] <=> $b['top_rank']; });
                            $best = $top[0] ?? null;
                            if ($best) {
                                $mins = estDriveMinutes($best['distance_km']);
                                $poi_cat = $pq['category'] ?? 'place';
                                $poi_summary_text = sprintf("Top %s: %s (rating: %s) — %s km%s", ucfirst($poi_cat), $best['name'], ($best['rating'] !== null ? $best['rating'] : 'N/A'), ($best['distance_km'] !== null ? number_format($best['distance_km'], 2) : 'unknown'), ($mins ? ' (~' . $mins . ' min drive)' : ''));
                                // append short top-5 list
                                $lines = [];
                                foreach (array_slice($top,0,5) as $t) {
                                    $lines[] = sprintf("%d) %s (%s)", $t['top_rank'], $t['name'], ($t['rating'] !== null ? $t['rating'] : 'N/A'));
                                }
                                if ($lines) $poi_summary_text .= "\nTop picks: " . implode('; ', $lines);
                            }
                        }
                    } catch (Exception $e) {
                        error_log('POI fetch for selected property failed: ' . $e->getMessage());
                        $poi_api_error = $e->getMessage();
                    }
                } else {
                    error_log('Selected property has no geocoded coordinates; cannot fetch POIs');
                }
            }

            if ($wantsPoi && $locName) {
                try {
                    $geo = geocodeLocation($locName);
                    if ($geo && isset($geo['lat']) && isset($geo['lng'])) {
                        $pq = buildPoiQueryFromMessage($message);
                        $nearbyPlaces = getNearbyPlaces($geo['lat'], $geo['lng'], 5000, $pq['types'], $pq['keyword']);

                        if (!empty($nearbyPlaces) && is_array($nearbyPlaces)) {
                            $n = $nearbyPlaces[0];
                            $mins = estDriveMinutes($n['distance_km']);
                            $poi_cat = $pq['category'] ?? 'place';
                            $poi_summary_text = sprintf("Nearest %s: %s — %s km%s", $poi_cat, $n['name'], ($n['distance_km'] !== null ? number_format($n['distance_km'], 2) : 'unknown'), ($mins ? ' (~' . $mins . ' min drive)' : ''));
                        }
                    }
                } catch (Exception $e) {
                    error_log('POI fetch failed: ' . $e->getMessage());
                    $poi_api_error = $e->getMessage();
                }
            }
            if ($shouldSearch) {
                // Prefer RAG-powered search via the property_search API (uses CLIP/RAG). Fallback to DB search on failure.
                try {
                    $searchLimit = 5; // local limit used consistently for RAG and DB merges
                    $ps = callPropertySearchApi($message, $searchLimit, 'rag');
                    $countPs = intval(count($ps['properties'] ?? []));
                    error_log("callPropertySearchApi returned properties count: $countPs");

                    if ($ps !== null && !empty($ps['properties'])) {
                        $searchResults = $ps['properties'];

                        // If we resolved explicit location(s) and RAG results do not contain any of those locations,
                        // prefer a DB-filtered result set (ensures exact location matches show up when user asks about a place)
                        if (!empty($context['location_ids']) || !empty($context['locations'])) {
                            $foundLocMatch = false;
                            $resolvedLocs = array_map('strtolower', $context['locations'] ?? []);

                            foreach ($searchResults as $prop) {
                                $propLoc = strtolower($prop['location'] ?? '');
                                foreach ($resolvedLocs as $rl) {
                                    if ($rl !== '' && strpos($propLoc, $rl) !== false) { $foundLocMatch = true; break 2; }
                                }
                            }

                            if (!$foundLocMatch) {
                                // Try DB-filtered search which uses iLocID/location filters
                                $dbResults = searchProperties($context, $pdo, $searchLimit * 2);
                                error_log("RAG results did not include requested location; DB filtered returned " . intval(count($dbResults)) . " results; locations: " . json_encode($context['locations'] ?? []) );
                                if (!empty($dbResults)) {
                                    // Merge DB results first, then RAG results, preserving order and uniqueness
                                    $seen = [];
                                    $merged = [];
                                    foreach ($dbResults as $r) { $merged[] = $r; $seen[$r['property_id']] = true; }
                                    foreach ($searchResults as $r) {
                                        if (empty($seen[$r['property_id']])) { $merged[] = $r; $seen[$r['property_id']] = true; }
                                    }
                                    $searchResults = array_slice($merged, 0, $searchLimit);
                                }
                            }
                        }
                    } else {
                        // Fallback to simple DB search (will use location_ids or vLocation filters)
                        $searchResults = searchProperties($context, $pdo, $searchLimit);
                        error_log("DB fallback returned " . intval(count($searchResults)) . " results; location_ids: " . json_encode($context['location_ids'] ?? []));

                        // Filter out properties missing location or price
                        $searchResults = filterPropertiesWithLocationAndPrice($searchResults);

                        // If DB fallback returned nothing but property_search had results earlier (rare), prefer RAG suggestions
                        if (empty($searchResults) && $countPs > 0) {
                            $searchResults = $ps['properties'];
                            error_log("Using RAG results despite empty DB fallback (prefer RAG)");
                        }
                    }
                } catch (Exception $e) {
                    error_log('Property search API error: ' . $e->getMessage());
                    @file_put_contents($dbg, date('c') . " CHATBOT: property_search exception: " . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
                    // Informational log and DB fallback
                    $searchResults = searchProperties($context, $pdo, $searchLimit ?? 5);
                    error_log("DB fallback after exception returned " . intval(count($searchResults)) . " results; location_ids: " . json_encode($context['location_ids'] ?? []));
                }
            }
            
            // If a selected property exists in context, fetch full details and pass into the LLM
            $selectedProperty = null;
            if (!empty($context['selected_property_id'])) {
                try {
                    $stmt = $pdo->prepare("SELECT iPropertyID as property_id, cCode as property_code, vLocation as location, iPrice as price, iPriceListed as price_listed, vOverview as overview, vAmenities as amenities, vLayout as layout, iArea as plot_area_sqm, iAreaBuiltUp as built_up_area_sqm FROM property WHERE iPropertyID = ? LIMIT 1");
                    $stmt->execute([intval($context['selected_property_id'])]);
                    $selectedProperty = $stmt->fetch(PDO::FETCH_ASSOC);
                } catch (Exception $e) {
                    error_log('Failed to fetch selected property: ' . $e->getMessage());
                    $selectedProperty = null;
                }
            }

            // Generate response using Gemini - pass search results, nearby POIs and selected property to AI
            try {
                $provider = $input['provider'] ?? null;
                $botResponse = generateChatResponse($context, $message, $searchResults, $nearbyPlaces, $selectedProperty, $provider);
            } catch (Exception $e) {
                // Fallback response if API fails
                $botResponse = "Thank you for your interest! I'm having a brief technical issue. Based on what you've shared, ";
                if (!empty($context['property_types'])) {
                    $botResponse .= "you're looking for a " . implode(' or ', $context['property_types']) . ". ";
                }
                if (!empty($context['locations'])) {
                    $botResponse .= "In " . implode(', ', $context['locations']) . ". ";
                }
                $botResponse .= "Would you like me to search for matching properties?";
                
                error_log("Chatbot API error: " . $e->getMessage());

                // Cache this fallback reply so repeated same prompts don't re-trigger the LLM while it's down
                try {
                    $minLen = intval(getenv('LLM_MIN_FALLBACK_CACHE_LENGTH') ?: 6);
                    if (strlen(trim((string)$message)) < $minLen) {
                        @file_put_contents($dbg, date('c') . " CHATBOT: skipping fallback cache for short message (len < $minLen)\n", FILE_APPEND | LOCK_EX);
                        $GLOBALS['last_llm_cache'] = ['hit' => false, 'key' => null, 'cached_fallback' => false, 'skipped_short_message' => true];
                    } else {
                        // Use the simple, stateless key for fallback caching so repeated identical prompts hit the fallback cache
                        $fallbackKey = llmMakeSimpleKey($message, $context ?? []);
                        llmCacheSet($fallbackKey, ['response' => $botResponse, 'created' => date('c'), 'fallback' => true]);
                        $GLOBALS['last_llm_cache'] = ['hit' => false, 'key' => $fallbackKey, 'cached_fallback' => true];
                        @file_put_contents($dbg, date('c') . " CHATBOT: cached fallback response key: $fallbackKey\n", FILE_APPEND | LOCK_EX);
                    }
                } catch (Exception $ie) {
                    error_log('Failed to cache fallback response: ' . $ie->getMessage());
                }
            }

            // If we computed a deterministic nearest POI summary, append it to the assistant reply for clarity
            if (!empty($poi_summary_text)) {
                // Prefer a short clear sentence separated for visibility
                $botResponse .= "\n\n" . $poi_summary_text;
            }

            // If the POI fetch failed due to API issues, include an informative note so user understands why results are missing
            if (!empty($poi_api_error)) {
                $botResponse .= "\n\nNote: I couldn't fetch nearby places (Places API): " . $poi_api_error . ". I can try a broader search by location name if you'd like.";
            }
            
// Filter search results to require location and price, as requested
            if (!empty($searchResults) && is_array($searchResults)) {
                $searchResults = filterPropertiesWithLocationAndPrice($searchResults);

                $top = array_slice($searchResults, 0, 3);
                $lines = [];
                foreach ($top as $p) {
                    $priceText = '';
                if (!empty($p['price_formatted'])) {
                    $priceText = $p['price_formatted'];
                } elseif (isset($p['price']) && floatval($p['price']) > 0) {
                    $priceText = '₹' . number_format(floatval($p['price']), 2) . ' Cr';
                } else {
                    $priceText = 'Price on request';
                }
                    $lines[] = trim(sprintf("%s (%s) - %s", $p['property_code'] ?? 'ID', $p['location'] ?? '', $priceText));
                }
                if ($lines) {
                    $botResponse .= "\n\nI found " . count($searchResults) . " similar properties; top picks:\n" . implode("\n", $lines);
                }
            }

                    // Add bot response to history
            $context['conversation_history'][] = [
                'role' => 'assistant',
                'content' => $botResponse,
                'timestamp' => date('c')
            ];

            // Expose LLM cache info if any (set by generateChatResponse or fallback caching)
            $llm_cache_info = $GLOBALS['last_llm_cache'] ?? ['hit' => false];

            // If conversation is scoped to a selected property, persist the assistant's reply too
            $propId = $context['selected_property_id'] ?? ($input['context']['selected_property_id'] ?? null);
            if ($propId) {
                try {
                    appendPropertyChatMessage($sessionId, $propId, 'assistant', $botResponse);
                } catch (Exception $e) {
                    error_log('Property chat append failed (assistant): ' . $e->getMessage());
                }
            }
            
            // Observability: write a lightweight one-line trace when returning search results so frontend tests can be correlated with server logs
            @file_put_contents($dbg, date('c') . " CHAT_RET search_results_count=" . intval(count($searchResults ?? [])) . " locations=" . json_encode($context['locations'] ?? []) . PHP_EOL, FILE_APPEND | LOCK_EX);

            echo json_encode([
                'success' => true,
                'message' => $botResponse,
                'context' => $context,
                'should_search' => $shouldSearch,
                'search_results' => $searchResults,
                'nearby_places' => $nearbyPlaces,
                'llm_status' => (llmCircuitIsOpen() ? 'down' : 'ok'),
                'llm_cache' => $llm_cache_info ?? ['hit' => false]
            ]);
            break;
            
        case 'search':
            $results = searchProperties($context, $pdo, 10);
            // Filter out properties missing location or price
            $results = filterPropertiesWithLocationAndPrice($results);
            echo json_encode([
                'success' => true,
                'results' => $results,
                'count' => count($results)
            ]);
            break;

        case 'select_property':
            // Expect property_id or property_code in input
            $pid = $input['property_id'] ?? null;
            $pcode = $input['property_code'] ?? null;
            try {
                if ($pid) {
                    $stmt = $pdo->prepare("SELECT iPropertyID, cCode, vLocation FROM property WHERE iPropertyID = ? LIMIT 1");
                    $stmt->execute([intval($pid)]);
                } elseif ($pcode) {
                    $stmt = $pdo->prepare("SELECT iPropertyID, cCode, vLocation FROM property WHERE cCode = ? LIMIT 1");
                    $stmt->execute([$pcode]);
                } else {
                    throw new Exception('property_id or property_code required');
                }
                $r = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$r) throw new Exception('Property not found');
                $context['selected_property_id'] = intval($r['iPropertyID']);
                $context['selected_property_code'] = $r['cCode'];
                // Try geocoding the property's vLocation to derive coords
                if (!empty($r['vLocation'])) {
                    try {
                        $g = geocodeLocation($r['vLocation']);
                        $context['selected_property_lat'] = $g['lat'];
                        $context['selected_property_lng'] = $g['lng'];
                    } catch (Exception $e) {
                        // ignore geocoding failure, but still select property
                        error_log('Geocode for selected property failed: ' . $e->getMessage());
                    }
                }

                echo json_encode(['success' => true, 'context' => $context, 'message' => 'Property selected: ' . $context['selected_property_code']]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            break;
            
        case 'property_chat_get':
            $pid = $input['property_id'] ?? null;
            if (!$pid) {
                echo json_encode(['success' => false, 'error' => 'property_id required']);
                break;
            }
            $msgs = getPropertyChatMessages($sessionId, $pid);
            echo json_encode(['success' => true, 'messages' => $msgs]);
            break;

        case 'property_chat_clear':
            $pid = $input['property_id'] ?? null;
            if (!$pid) {
                echo json_encode(['success' => false, 'error' => 'property_id required']);
                break;
            }
            clearPropertyChatForSessionProperty($sessionId, $pid);
            echo json_encode(['success' => true, 'message' => 'Property chat cleared']);
            break;

        case 'expire_llm_simple_key':
            // Admin helper: provide 'message' (or raw 'key') and optional 'selected_property_id'. If 'dry_run' is true, do not delete.
            $msg = $input['message'] ?? null;
            $key = $input['key'] ?? null;
            $sel = $input['selected_property_id'] ?? null;
            $dry = !empty($input['dry_run']);
            if ($msg && !$key) {
                $key = llmMakeSimpleKey($msg, ['selected_property_id' => $sel]);
            }
            if (!$key) {
                echo json_encode(['success' => false, 'error' => 'message or key required']);
                break;
            }
            $f = llmCacheFile($key);
            $deleted = false;
            if (file_exists($f) && !$dry) {
                try { unlink($f); $deleted = true; } catch (Exception $e) { echo json_encode(['success' => false, 'error' => 'failed to delete cache file']); break; }
            }
            echo json_encode(['success' => true, 'key' => $key, 'deleted' => $deleted, 'dry_run' => (bool)$dry]);
            break;

        case 'note_interest':
            // Record a simple interest note for analytics or agent follow-up
            $pid = $input['property_id'] ?? null;
            $note = sprintf("[%s] Session %s - Interest in property %s\n", date('c'), $sessionId, $pid);
            @file_put_contents($dbg, $note, FILE_APPEND);
            echo json_encode(['success' => true, 'message' => 'Interest recorded']);
            break;

        case 'llm_status':
            // Return LLM (Gemini) circuit breaker state and metrics and include observability fields
            $s = llmLoadStatus();
            $s['is_open'] = llmCircuitIsOpen();
            $s['gemini_key_present'] = (bool)getenv('GEMINI_API_KEY');
            $s['last_failure_reason'] = llmLoadLastFailureReason();
            // Covo removed — no status to report.
            echo json_encode(['success' => true, 'status' => $s, 'model' => 'Gemini']);
            break;

        case 'reset':
            // Clear any property chat drafts tied to this session
            clearPropertyChatsForSession($sessionId);

            echo json_encode([
                'success' => true,
                'context' => [
                    'session_id' => $sessionId,
                    'property_types' => [],
                    'locations' => [],
                    'features' => [],
                    'min_price_cr' => null,
                    'max_price_cr' => null,
                    'min_bedrooms' => null,
                    'proximity_features' => [],
                    'conversation_history' => []
                ]
            ]);
            break;
            
        default:
            throw new Exception("Unknown action: $action");
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
