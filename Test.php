<?php
require __DIR__ . '/vendor/autoload.php';

$baseUrl   = "http://127.0.0.1:8000/api";
$bannedUrl = $baseUrl . "/banned";
$infoUrl   = $baseUrl . "/info";

$apiKey     = null;
$clientCode = null;
$secret     = 'super_sekret_dla_rekrutacji';

// ========== TEST /banned ==========

// 1. GET – lista zakazanych
$response = executeCurlRequest(
    $bannedUrl,
    $apiKey,
    'GET',
    null,
    $clientCode,
    ['X-SUPER-SECRET-KEY' => $secret]
);
echo "GET /api/banned:\n";
//var_dump($response['status'], $response['json'], $response['body'], $response['error']);

// 2. POST – dodajemy mewtwo
$postData = ['name' => 'MewTwo'];

$response = executeCurlRequest(
    $bannedUrl,
    $apiKey,
    'POST',
    $postData,
    $clientCode,
    ['X-SUPER-SECRET-KEY' => $secret]
);
echo "\nPOST /api/banned (MewTwo):\n";
//var_dump($response['status'], $response['json'], $response['body'], $response['error']);

// 3. GET – jeszcze raz
$response = executeCurlRequest(
    $bannedUrl,
    $apiKey,
    'GET',
    null,
    $clientCode,
    ['X-SUPER-SECRET-KEY' => $secret]
);
echo "\nGET /api/banned (after insert):\n";
//var_dump($response['status'], $response['json'], $response['body'], $response['error']);

// 4. DELETE – usuwamy mewtwo
/*$deleteUrl = $bannedUrl . '/mewtwo';
$response = executeCurlRequest(
    $deleteUrl,
    $apiKey,
    'DELETE',
    null,
    $clientCode,
    ['X-SUPER-SECRET-KEY' => $secret]
);
echo "\nDELETE /api/banned/mewtwo:\n";
//var_dump($response['status'], $response['json'], $response['body'], $response['error']);
*/

// ========== TEST /info ==========

// 5. POST /info – mieszanka: istniejący, zakazany, nieistniejący
$infoPayload = [
    'names' => ['pikachu', 'mewtwo', 'xyz123'],
];

$response = executeCurlRequest(
    $infoUrl,
    $apiKey,
    'POST',
    $infoPayload,
    $clientCode,
    ['X-SUPER-SECRET-KEY' => $secret]
);

echo "\nPOST /api/info (pikachu, mewtwo, xyz123):\n";
var_dump($response['status'], $response['json'], $response['body'], $response['error']);

/**
 * Wykonuje żądanie HTTP (cURL) i ZAWSZE zwraca body + JSON (jeśli jest),
 * również dla statusów 4xx/5xx. Obsługuje JSON:API (application/vnd.api+json).
 *
 * @phpdoc
 * @param string                    $url         Pełny URL.
 * @param string|null               $token       PAT lub API Key (w zależności od nagłówka).
 * @param string                    $method      GET|POST|PUT|PATCH|DELETE
 * @param array<string,mixed>|string|null $data  Dane do query (GET) lub body (POST/PUT/PATCH).
 * @param string|null               $clientCode  X-Client-Code (jeśli używasz kontekstu klienta).
 * @param array<string,string>      $extraHeaders Dodatkowe nagłówki nadpisujące domyślne.
 * @return array{
 *   ok: bool,
 *   status: int,
 *   headers: array<string,string>,
 *   body: ?string,
 *   json: mixed,
 *   error: null|array{
 *     status:int,title:string,detail:string,
 *     code?:string,meta?:array<string,mixed>,retryAfter?:int
 *   }
 * }
 *
 * @swagger
 * components:
 *   schemas:
 *     HttpResponse:
 *       type: object
 *       properties:
 *         ok: { type: boolean }
 *         status: { type: integer, example: 200 }
 *         headers:
 *           type: object
 *           additionalProperties: { type: string }
 *         body: { type: string, nullable: true }
 *         json: { nullable: true }
 *         error:
 *           type: object
 *           nullable: true
 *           properties:
 *             status: { type: integer, example: 429 }
 *             title:  { type: string, example: "Too Many Requests" }
 *             detail: { type: string, example: "Rate limit exceeded (120/60s)." }
 *             code:   { type: string, example: "RATE_LIMIT" }
 *             retryAfter: { type: integer, example: 12 }
 */
function executeCurlRequest(
    string $url,
    ?string $token,
    string $method = 'GET',
    array|string|null $data = null,
    ?string $clientCode = null,
    array $extraHeaders = []
): array {
  
    // ===== Nagłówki domyślne =====
    $headers = [
        'Accept'        => 'application/json',
        // Wysyłaj X-API-Key jeśli tak masz w middleware -> potem apikey konwertuje na Bearer
        // Jeśli wolisz bezpośrednio Bearer – odkomentuj Authorization i usuń X-API-Key.
        // 'Authorization' => $token ? ('Bearer ' . $token) : null,
      //  'X-API-Key'     => $token ?: null,
     //   'X-SUPER-SECRET-KEY' => $clientCode ?: null,
      //  'X-IBM-Client-Id' => $clietnIdAPIC,
       // 'X-IBM-Client-Secret' => $clietnSecretAPIC,


    ];
    // Filtruj null-e
    $headers = array_filter($headers, static fn($v) => $v !== null);

    // ===== Metoda i dane =====
    $method = strtoupper($method);
    $body   = null;
    $isJsonBody = false;

    if ($method === 'GET' && is_array($data) && !empty($data)) {
        $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($data);
    } elseif (in_array($method, ['POST','PUT','PATCH','DELETE'], true) && $data !== null) {
        if (is_array($data)) {
            // JSON body
            $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $isJsonBody = true;
        } else {
            // surowy string (np. XML lub już-zakodowany JSON)
            $body = $data;
        }
    }

    if ($isJsonBody) {
        $headers['Content-Type'] = 'application/vnd.api+json';
    }

    // Nadpisania od użytkownika (ostatnie wygrywa)
    foreach ($extraHeaders as $k => $v) {
        if ($v === null) { unset($headers[$k]); } else { $headers[$k] = $v; }
    }

    // Konwersja nagłówków do listy
    $hdrList = [];
    foreach ($headers as $k => $v) { $hdrList[] = $k . ': ' . $v; }

    // ===== cURL =====
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST   => $method,
        CURLOPT_HTTPHEADER      => $hdrList,
        CURLOPT_RETURNTRANSFER  => true,
        CURLOPT_HEADER          => true,   // pobieramy headers+body
        CURLOPT_FAILONERROR     => false,  // NIGDY nie obcinaj 4xx/5xx
        CURLOPT_FOLLOWLOCATION  => true,
        CURLOPT_MAXREDIRS       => 5,
        CURLOPT_CONNECTTIMEOUT  => 10,
        CURLOPT_TIMEOUT         => 30,
        CURLOPT_SSL_VERIFYPEER  => false,  // DEV; na PROD -> true i certy
        CURLOPT_SSL_VERIFYHOST  => 0,      // DEV; na PROD -> 2
        CURLOPT_HTTP_VERSION    => CURL_HTTP_VERSION_1_1,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $raw = curl_exec($ch);
    if ($raw === false) {
        $err   = curl_error($ch);
        $errno = curl_errno($ch);
        curl_close($ch);
        return [
            'ok'      => false,
            'status'  => 0,
            'headers' => [],
            'body'    => null,
            'json'    => null,
            'error'   => [
                'status' => 0,
                'title'  => 'Transport error',
                'detail' => "cURL #{$errno}: {$err}",
            ],
        ];
    }

    $status      = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize  = curl_getinfo($ch, CURLINFO_HEADER_SIZE) ?: 0;
    curl_close($ch);

    // ===== Parsowanie nagłówków (ostatni blok po redirectach) =====
    $rawHeaders = substr($raw, 0, $headerSize);
    $bodyStr    = substr($raw, $headerSize);

    $blocks = preg_split("/\r\n\r\n/", trim($rawHeaders));
    $last   = $blocks ? end($blocks) : '';
    $headersOut = [];
    if ($last !== '') {
        $lines = explode("\r\n", $last);
        foreach ($lines as $i => $line) {
            if ($i === 0) { $headersOut[':status-line'] = trim($line); continue; }
            $p = strpos($line, ':');
            if ($p !== false) {
                $k = trim(substr($line, 0, $p));
                $v = trim(substr($line, $p + 1));
                $headersOut[$k] = $v;
            }
        }
    }

    // Normalizacja Content-Type (niezależnie od wielkości liter)
    $contentType = '';
    foreach ($headersOut as $k => $v) {
        if (strtolower($k) === 'content-type') { $contentType = $v; break; }
    }

    // ===== JSON decode (json / problem+json / vnd.api+json) =====
    $looksJson = stripos($contentType, 'json') !== false || stripos($contentType, 'vnd.api+json') !== false;
    $json = null;
    if ($looksJson && $bodyStr !== '') {
        $json = json_decode($bodyStr, true);
        // nie zabijaj odpowiedzi jeśli JSON popsuty — zwróć surowe body do debug
        if (json_last_error() !== JSON_ERROR_NONE) {
            $json = null;
        }
    }

    // ===== Budowa obiektu error (dla 4xx/5xx) =====
    $error = null;
    if ($status >= 400) {
        $retryAfter = null;
        foreach ($headersOut as $k => $v) {
            if (strtolower($k) === 'retry-after') {
                // Retry-After: sekundy lub data – parsujemy sekundy
                $retryAfter = ctype_digit($v) ? (int)$v : null;
                break;
            }
        }

        // JSON:API: wyciągnij pierwszy errors[i]
        if (is_array($json) && isset($json['errors'][0]) && is_array($json['errors'][0])) {
            $e0    = $json['errors'][0];
            $error = [
                'status'     => (int)($e0['status'] ?? $status),
                'title'      => (string)($e0['title']  ?? 'Error'),
                'detail'     => (string)($e0['detail'] ?? 'Error'),
            ];
            if (!empty($e0['code'])) $error['code'] = (string)$e0['code'];
            if (!empty($e0['meta']) && is_array($e0['meta'])) $error['meta'] = $e0['meta'];
            if ($retryAfter !== null) $error['retryAfter'] = $retryAfter;
        } else {
            // fallback: RFC7807 lub plain JSON/HTML
            $title  = is_array($json) ? (string)($json['title']  ?? 'Error')  : 'Error';
            $detail = is_array($json) ? (string)($json['detail'] ?? 'Error')  : ($bodyStr !== '' ? mb_substr($bodyStr, 0, 500) : 'Error');
            $error = [
                'status'     => $status,
                'title'      => $title,
                'detail'     => $detail,
            ];
            if ($retryAfter !== null) $error['retryAfter'] = $retryAfter;
        }
    }

    // ===== Zwróć spójny pakiet =====
    return [
        'ok'      => ($status >= 200 && $status < 300),
        'status'  => $status,
        'headers' => $headersOut,
        'body'    => $json !== null ? null : ($bodyStr !== '' ? $bodyStr : null),
        'json'    => $json,
        'error'   => $error,
    ];
}
