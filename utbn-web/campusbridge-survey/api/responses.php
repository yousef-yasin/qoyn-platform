<?php
/** GET -> all collected (real) responses as JSON, for the dashboard. */
declare(strict_types=1);
require __DIR__ . '/_lib.php';

$rows = [];
if (is_file(CB_STORAGE)) {
    $fh = fopen(CB_STORAGE, 'rb');
    if ($fh && flock($fh, LOCK_SH)) {
        while (($line = fgets($fh)) !== false) {
            $r = json_decode($line, true);
            if (is_array($r)) {
                $rows[] = $r;
            }
        }
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}
cb_json(200, ['ok' => true, 'count' => count($rows), 'responses' => $rows]);
