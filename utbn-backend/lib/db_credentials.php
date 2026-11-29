<?php
// utbn-backend/lib/db_credentials.php
//
// Security hardening (QOYN Security Audit - Finding C4/M4): single source
// of truth for DB connection parameters. Previously config/db.php,
// db/config.php, db/connection.php and api/db.php each independently
// hardcoded user=root/pass="" as a "fallback" that was only ever
// overridden by .env, never actually removed -- if .env were ever
// unreadable or missing DB_USER/DB_PASSWORD, every one of them would have
// silently reconnected as unrestricted root with no password. This helper
// has no such fallback for user/pass: they must come from .env, or null is
// returned and the caller must fail closed (DB_CONNECTION_FAILED) rather
// than trying a hardcoded default. host/port/dbname are not credentials,
// so a sane local-dev default is kept for those only, matching the values
// already in .env today.
//
// db/config.php and db/connection.php were deleted outright (Finding M4)
// after confirming zero live callers anywhere in utbn-backend or
// utbn-web (grep across both trees, every require/include style). Only
// config/db.php and api/db.php remain as DB bootstraps -- both now call
// this same function instead of duplicating the .env-parsing logic.

if (!function_exists("qoyne_load_db_credentials")) {
  function qoyne_load_db_credentials(): ?array {
    $envPath = __DIR__ . "/../.env";
    if (!is_file($envPath)) return null;

    $env = [];
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines) {
      foreach ($lines as $line) {
        $line = trim($line);
        if ($line === "" || $line[0] === "#" || $line[0] === ";") continue;
        if (strpos($line, "=") === false) continue;
        [$k, $v] = explode("=", $line, 2);
        $k = trim($k);
        $v = trim($v);
        $env[$k] = $v;
      }
    }

    $user = $env["DB_USER"] ?? "";
    $pass = $env["DB_PASSWORD"] ?? "";
    // No hardcoded fallback here on purpose -- if .env doesn't name a real
    // DB_USER, refuse to connect at all rather than trying root/blank.
    if ($user === "") return null;

    return [
      "host"   => ($env["DB_HOST"] ?? "") !== "" ? $env["DB_HOST"] : "localhost",
      "port"   => (int)(($env["DB_PORT"] ?? "") !== "" ? $env["DB_PORT"] : 3306),
      "dbname" => ($env["DB_NAME"] ?? "") !== "" ? $env["DB_NAME"] : "utbn_db",
      "user"   => $user,
      "pass"   => $pass,
    ];
  }
}
