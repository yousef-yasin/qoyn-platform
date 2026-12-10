<?php
// utbn-backend/lib/feature_flags.php
//
// Product feature flags read from the environment (getenv first, then .env
// through the shared tolerant parser in lib/service_urls.php).

require_once __DIR__ . "/service_urls.php";

if (!function_exists("qoyne_flag_enabled")) {
  /** True only for an explicit 1/true/yes/on; anything else (or unset) uses $default. */
  function qoyne_flag_enabled(string $name, bool $default = false): bool {
    $raw = getenv($name);
    if ($raw === false || trim((string)$raw) === "") {
      $env = qoyne_service_urls_parsed_env();
      $raw = $env[$name] ?? null;
    }
    if ($raw === null || trim((string)$raw) === "") return $default;
    return in_array(strtolower(trim((string)$raw)), ["1", "true", "yes", "on"], true);
  }
}

if (!function_exists("qoyne_coins_enabled")) {
  /**
   * QOYN_COINS_ENABLED (default OFF). While off, no coins are displayed,
   * earned or spent and Auto Assign ignores them. Existing balances and
   * reward/ledger rows are kept untouched, so turning the flag back on
   * restores the previous behaviour.
   */
  function qoyne_coins_enabled(): bool {
    return qoyne_flag_enabled("QOYN_COINS_ENABLED", false);
  }
}
