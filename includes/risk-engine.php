<?php
declare(strict_types=1);

/** Fixed, centralized weighted risk calculation for evidence-validated scores. */
function tg_risk_config(): array
{
    return require BASE_PATH . '/config/risk.php';
}

function tg_risk_level(float $score): ?string
{
    if (!is_finite($score) || $score < 0 || $score > 100) return null;
    $rounded = round($score, 2);
    foreach (tg_risk_config()['levels'] as $level) {
        if ($rounded >= $level['min'] && $rounded <= $level['max']) return $level['key'];
    }
    return null;
}

/**
 * @param array<string,mixed> $scores keyed by weather, health, political, disaster
 * @param array<string,mixed> $dataStatuses optional keyed data_status values
 * @return array<string,mixed>
 */
function tg_weighted_risk_assessment(array $scores, array $dataStatuses = []): array
{
    $weights = tg_risk_config()['weights'];
    $total = 0.0;
    $missing = [];
    $invalid = [];
    $validCount = 0;

    foreach ($weights as $code => $weight) {
        $value = $scores[$code] ?? null;
        $status = (string)($dataStatuses[$code] ?? 'available');
        if ($value === null || $value === '') {
            $missing[] = $code;
            continue;
        }
        if (!is_numeric($value) || !is_finite((float)$value) || (float)$value < 0 || (float)$value > 100) {
            $invalid[] = $code;
            continue;
        }
        if ($status !== 'available') {
            $missing[] = $code;
            continue;
        }
        $validCount++;
        $total += (float)$value * (float)$weight;
    }

    if ($missing !== [] || $invalid !== []) {
        return [
            'status' => ($validCount === 0 && $missing !== [] && $invalid === []) ? 'unavailable' : 'incomplete',
            'overall_score' => null,
            'risk_level' => null,
            'missing_categories' => array_values(array_unique($missing)),
            'invalid_categories' => array_values(array_unique($invalid)),
            'weights' => $weights,
        ];
    }

    $score = round($total, 2);
    return [
        'status' => 'complete',
        'overall_score' => $score,
        'risk_level' => tg_risk_level($score),
        'missing_categories' => [],
        'invalid_categories' => [],
        'weights' => $weights,
    ];
}

/** A complete category requires a score, available data, explanation and source attribution. */
function tg_risk_category_is_complete(array $category): bool
{
    $score = $category['score'] ?? null;
    if ($score === null || $score === '' || !is_numeric($score) || !is_finite((float)$score) || (float)$score < 0 || (float)$score > 100) return false;
    if (($category['data_status'] ?? '') !== 'available') return false;
    if (trim((string)($category['explanation'] ?? '')) === '') return false;
    if (trim((string)($category['source_name'] ?? '')) === '') return false;
    $url = trim((string)($category['source_url'] ?? ''));
    $note = trim((string)($category['source_note'] ?? ''));
    if ($url !== '') {
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        return filter_var($url, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http','https'], true) && (bool)parse_url($url, PHP_URL_HOST);
    }
    return $note !== '';
}

/** Normalize the four category rows into a single explicit completeness result. */
function tg_assessment_completeness(array $categories): array
{
    $byCode = [];
    foreach ($categories as $category) {
        if (isset($category['code'])) $byCode[(string)$category['code']] = $category;
    }
    $missing = [];
    $scores = [];
    $statuses = [];
    foreach (tg_risk_config()['weights'] as $code => $_weight) {
        $row = $byCode[$code] ?? [];
        $scores[$code] = $row['score'] ?? null;
        $statuses[$code] = $row['data_status'] ?? 'unavailable';
        if (!tg_risk_category_is_complete($row)) $missing[] = $code;
    }
    $calculation = tg_weighted_risk_assessment($scores, $statuses);
    if ($missing !== []) {
        $calculation['status'] = count($missing) === 4 && count(array_filter($statuses, static fn($s) => $s === 'available')) === 0 ? 'unavailable' : 'incomplete';
        $calculation['overall_score'] = null;
        $calculation['risk_level'] = null;
        $calculation['missing_categories'] = $missing;
    }
    $calculation['complete_categories'] = 4 - count($missing);
    return $calculation;
}
