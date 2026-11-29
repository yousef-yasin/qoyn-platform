<?php
/**
 * CampusBridge survey — shared helpers for the two JSON endpoints.
 * Responses are stored as JSON lines in ../storage/responses.jsonl
 * (the storage folder is blocked from direct web access by .htaccess).
 */
declare(strict_types=1);

const CB_STORAGE = __DIR__ . '/../storage/responses.jsonl';

function cb_json(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Load the survey definition from js/questions.js (single source of truth). */
function cb_survey(): array
{
    $src = (string) file_get_contents(__DIR__ . '/../js/questions.js');
    $start = strpos($src, 'window.CB_SURVEY =');
    if ($start === false) {
        throw new RuntimeException('questions.js malformed');
    }
    $body = rtrim(trim(substr($src, $start + strlen('window.CB_SURVEY ='))), ';');
    $data = json_decode($body, true);
    if (!is_array($data)) {
        throw new RuntimeException('questions.js is not valid JSON');
    }
    return $data;
}

function cb_codes(array $list): array
{
    return array_map(static fn($o) => (string) $o['code'], $list);
}

/**
 * Validate answers against the definition. Returns [clean answers, error|null].
 */
function cb_validate(array $a, array $S): array
{
    $g = $a['disability_type'] ?? '';
    if (!isset($S['groups'][$g])) {
        return [null, 'invalid disability_type'];
    }
    $G = $S['groups'][$g];
    $one = static function ($v, array $allowed): ?string {
        return (is_string($v) && in_array($v, $allowed, true)) ? $v : null;
    };
    $many = static function ($v, array $allowed, ?int $max = null): ?array {
        if (!is_array($v) || !$v) {
            return null;
        }
        $v = array_values(array_unique(array_map('strval', $v)));
        foreach ($v as $x) {
            if (!in_array($x, $allowed, true)) {
                return null;
            }
        }
        if ($max !== null && count($v) > $max) {
            return null;
        }
        if (in_array('none', $v, true) && count($v) > 1) {
            return null;
        }
        return $v;
    };

    $out = ['disability_type' => $g];
    $out['severity'] = $one($a['severity'] ?? null, cb_codes($G['severity']));
    $out['lecture_language'] = $one($a['lecture_language'] ?? null, cb_codes($S['lecture_language']));
    $out['problems'] = $many($a['problems'] ?? null, cb_codes($G['problems']));
    $out['comprehension'] = $one($a['comprehension'] ?? null, cb_codes($S['comprehension']));
    $out['current_solutions'] = $many($a['current_solutions'] ?? null, cb_codes($G['solutions']));
    $out['satisfaction'] = $one((string) ($a['satisfaction'] ?? ''), ['1', '2', '3', '4', '5']);
    $out['top_improvement'] = $one($a['top_improvement'] ?? null, cb_codes($G['improvements']));
    $out['likelihood'] = $one((string) ($a['likelihood'] ?? ''), cb_codes($S['likelihood']));
    $out['top_features'] = $many($a['top_features'] ?? null, cb_codes($G['features']), 2);
    $out['concerns'] = $many($a['concerns'] ?? null, cb_codes($S['concerns']));
    foreach ($out as $k => $v) {
        if ($v === null) {
            return [null, 'invalid or missing: ' . $k];
        }
    }

    $rating = [];
    $pr = is_array($a['problem_rating'] ?? null) ? $a['problem_rating'] : [];
    foreach ($out['problems'] as $code) {
        $f = (string) ($pr[$code]['freq'] ?? '');
        $i = (string) ($pr[$code]['impact'] ?? '');
        if (!in_array($f, cb_codes($S['frequency']), true) || !in_array($i, cb_codes($S['impact']), true)) {
            return [null, 'invalid problem_rating: ' . $code];
        }
        $rating[$code] = ['freq' => $f, 'impact' => $i];
    }
    $out['problem_rating'] = $rating;

    $use = [];
    $fu = is_array($a['feature_usefulness'] ?? null) ? $a['feature_usefulness'] : [];
    foreach (cb_codes($G['features']) as $code) {
        $v = (string) ($fu[$code] ?? '');
        if (!in_array($v, ['1', '2', '3', '4', '5'], true)) {
            return [null, 'invalid feature_usefulness: ' . $code];
        }
        $use[$code] = $v;
    }
    $out['feature_usefulness'] = $use;

    $s = is_string($a['suggestion'] ?? null) ? trim($a['suggestion']) : '';
    $out['suggestion'] = mb_substr(strip_tags($s), 0, 1000);
    return [$out, null];
}
