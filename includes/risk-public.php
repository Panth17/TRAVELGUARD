<?php
declare(strict_types=1);
require_once BASE_PATH . '/includes/risk-engine.php';

/** Pure lifecycle check, also used by expiry boundary tests. */
function tg_risk_assessment_is_current(array $assessment, ?DateTimeImmutable $now = null): bool
{
    if (($assessment['assessment_status'] ?? '') !== 'complete' || ($assessment['publication_status'] ?? '') !== 'published') return false;
    $validUntil = $assessment['valid_until'] ?? null;
    if ($validUntil === null || $validUntil === '') return true;
    $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $expiry = new DateTimeImmutable((string)$validUntil, new DateTimeZone('UTC'));
    return $expiry >= $now;
}

/** Fetch only the latest currently published, complete and unexpired assessment. */
function tg_public_current_assessment(PDO $pdo, int $destinationId): ?array
{
    $sql = "SELECT a.id,a.destination_id,a.overall_score,a.risk_level,a.summary,a.assessed_at,l.published_at,l.updated_at,l.valid_until FROM risk_assessments a JOIN risk_assessment_lifecycle l ON l.risk_assessment_id=a.id WHERE a.destination_id=:did AND a.assessment_status='complete' AND l.publication_status='published' AND (l.valid_until IS NULL OR l.valid_until>=UTC_TIMESTAMP()) ORDER BY a.assessed_at DESC,a.id DESC LIMIT 1";
    $q=$pdo->prepare($sql);$q->execute([':did'=>$destinationId]);$assessment=$q->fetch();
    if(!$assessment)return null;
    $d=$pdo->prepare("SELECT c.code,c.name,rd.category_score,rd.weight_snapshot,rd.data_status,rd.explanation,e.observation,e.source_name,e.source_url,e.source_note,e.unavailable_reason FROM risk_assessment_details rd JOIN risk_categories c ON c.id=rd.risk_category_id LEFT JOIN risk_assessment_category_evidence e ON e.risk_assessment_detail_id=rd.id WHERE rd.risk_assessment_id=:id ORDER BY c.display_order");
    $d->execute([':id'=>$assessment['id']]);$assessment['categories']=$d->fetchAll();
    $completeness=tg_assessment_completeness(array_map(static fn(array $row): array => ['code'=>$row['code'],'score'=>$row['category_score'],'data_status'=>$row['data_status'],'explanation'=>$row['explanation'],'source_name'=>$row['source_name'],'source_url'=>$row['source_url'],'source_note'=>$row['source_note']],$assessment['categories']));
    if($completeness['status']!=='complete')return null;
    return $assessment;
}
