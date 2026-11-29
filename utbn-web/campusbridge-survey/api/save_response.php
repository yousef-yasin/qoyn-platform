<?php
/** POST JSON {answers:{...}} -> stores one anonymous response. */
declare(strict_types=1);
require __DIR__ . '/_lib.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    cb_json(405, ['ok' => false, 'error' => 'POST only']);
}
$raw = file_get_contents('php://input', false, null, 0, 65536);
$in = json_decode((string) $raw, true);
if (!is_array($in) || !is_array($in['answers'] ?? null)) {
    cb_json(400, ['ok' => false, 'error' => 'invalid JSON body']);
}

try {
    [$answers, $err] = cb_validate($in['answers'], cb_survey());
} catch (Throwable $e) {
    cb_json(500, ['ok' => false, 'error' => 'survey definition unavailable']);
}
if ($err !== null) {
    cb_json(422, ['ok' => false, 'error' => $err]);
}

$id = 'R-' . strtoupper(bin2hex(random_bytes(4)));
$record = [
    'id' => $id,
    'submitted_at' => date('Y-m-d H:i'),
    'answers' => $answers,
];

$dir = dirname(CB_STORAGE);
if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
    cb_json(500, ['ok' => false, 'error' => 'storage unavailable']);
}
$ok = file_put_contents(CB_STORAGE, json_encode($record, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
if ($ok === false) {
    cb_json(500, ['ok' => false, 'error' => 'could not save']);
}
cb_json(201, ['ok' => true, 'id' => $id]);
