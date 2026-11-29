<?php
// utbn-backend/lib/service_urls.php
//
// Production Launch Audit fix: centralizes the base URLs for the two
// external local services (the Python AI service and Judge0) that were
// previously hardcoded as http://127.0.0.1:5006 / http://localhost:2358
// independently across ~15 different files. Changing where either service
// runs in production is now a one-line .env edit (AI_SERVICE_URL /
// JUDGE0_URL) instead of a multi-file source change.
//
// Tolerant KEY=VALUE .env parser -- same shape as lib/mailer.php's
// qoyne_mailer_parsed_env() / lib/gemini_client.php's copy (deliberately not
// parse_ini_file(), which chokes on comment lines containing parentheses in
// this project's real .env). Kept as its own copy for the same reason those
// two are: unrelated features that happen to both read .env. getenv() is
// checked first so a real process/php-fpm env var (if ever configured) takes
// priority over the .env file.

if (!function_exists("qoyne_service_urls_parsed_env")) {
  function qoyne_service_urls_parsed_env(): array {
    static $parsed = null;
    if ($parsed !== null) return $parsed;
    $parsed = [];

    $envPath = __DIR__ . "/../.env";
    if (!is_file($envPath)) return $parsed;

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$lines) return $parsed;

    foreach ($lines as $line) {
      $line = trim($line);
      if ($line === "" || $line[0] === "#" || $line[0] === ";") continue;
      if (strpos($line, "=") === false) continue;

      [$key, $value] = explode("=", $line, 2);
      $key = trim($key);
      $value = trim($value);

      if (strlen($value) >= 2) {
        $first = $value[0];
        $last = $value[strlen($value) - 1];
        if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
          $value = substr($value, 1, -1);
        }
      }

      if ($key !== "") $parsed[$key] = $value;
    }

    return $parsed;
  }
}

// AI service base URL, no trailing slash. Falls back to the local-dev
// default (ai-service/app.py's uvicorn.run(..., port=5006)) only when
// AI_SERVICE_URL isn't set -- set AI_SERVICE_URL in .env if the AI service
// runs on a different host/port in production.
//
// Security hardening (docs/security/security-audit.md, Finding 4): every
// caller in this codebase builds its request URL as
// qoyne_ai_base_url() . "/some/path" and passes that straight to
// curl_init(), so embedding INTERNAL_API_TOKEN here as HTTP Basic Auth
// userinfo (user:pass@host) makes every one of those ~17 call sites send
// it automatically -- no caller file needs to change. ai-service/app.py
// verifies the same token from the same .env. If INTERNAL_API_TOKEN isn't
// set, the URL is returned unchanged (no credentials embedded) so local
// setups without it configured still reach an AI service that hasn't
// enabled the check either -- see ai-service/app.py's own fail-closed
// behavior once a token IS configured.
if (!function_exists("qoyne_ai_base_url")) {
  function qoyne_ai_base_url(): string {
    $env = qoyne_service_urls_parsed_env();
    $url = trim((string)(getenv("AI_SERVICE_URL") ?: ($env["AI_SERVICE_URL"] ?? "")));
    $base = $url !== "" ? rtrim($url, "/") : "http://127.0.0.1:5006";

    $token = trim((string)(getenv("INTERNAL_API_TOKEN") ?: ($env["INTERNAL_API_TOKEN"] ?? "")));
    if ($token === "") return $base;

    $parts = parse_url($base);
    if (!$parts || !isset($parts["host"])) return $base;
    $scheme = $parts["scheme"] ?? "http";
    $host = $parts["host"];
    $port = isset($parts["port"]) ? ":" . $parts["port"] : "";
    $path = $parts["path"] ?? "";
    return "{$scheme}://internal:{$token}@{$host}{$port}{$path}";
  }
}

// Judge0 base URL, no trailing slash. Falls back to the local-dev default
// only when JUDGE0_URL isn't set -- set JUDGE0_URL in .env if Judge0 runs on
// a different host than this backend. This function only centralizes where
// the app looks for Judge0; it does not and must not make Judge0 itself
// reachable from the public internet -- see docs/security/security-overview.md.
if (!function_exists("qoyne_judge0_base_url")) {
  function qoyne_judge0_base_url(): string {
    $env = qoyne_service_urls_parsed_env();
    $url = trim((string)(getenv("JUDGE0_URL") ?: ($env["JUDGE0_URL"] ?? "")));
    return $url !== "" ? rtrim($url, "/") : "http://localhost:2358";
  }
}

// Security hardening (docs/security/security-audit.md, Finding 2): the
// internal worker/debug endpoints (debug_env.php, gemini_list_models.php,
// *_refresh_worker.php, phase3_grade_worker.php, recalc_rewards.php)
// previously trusted REMOTE_ADDR alone, which reflects whatever host
// actually opened the TCP connection to PHP -- behind any reverse proxy
// (the standard production topology) that's the proxy's own address for
// every request, not the real client. Require the same INTERNAL_API_TOKEN
// used for the AI-service call path as a second, IP-independent factor.
// Callers send it as `X-Internal-Token`. Kept as a REMOTE_ADDR check PLUS
// this token (not one or the other) -- defense in depth, not a replacement.
if (!function_exists("qoyne_require_internal_token")) {
  function qoyne_require_internal_token(): void {
    $env = qoyne_service_urls_parsed_env();
    $expected = trim((string)(getenv("INTERNAL_API_TOKEN") ?: ($env["INTERNAL_API_TOKEN"] ?? "")));

    $headers = function_exists("getallheaders") ? (getallheaders() ?: []) : [];
    $provided = "";
    foreach ($headers as $k => $v) {
      if (strcasecmp($k, "X-Internal-Token") === 0) { $provided = (string)$v; break; }
    }

    if ($expected === "" || $provided === "" || !hash_equals($expected, $provided)) {
      http_response_code(403);
      echo json_encode(["ok" => false, "error" => "FORBIDDEN_MISSING_INTERNAL_TOKEN"], JSON_UNESCAPED_UNICODE);
      exit;
    }
  }
}
