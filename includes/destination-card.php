<?php
declare(strict_types=1);
$hasAssessment = isset($destination['score']) && $destination['score'] !== null && is_numeric($destination['score']) && is_array($level);
$imageName = basename((string)($destination['image'] ?? 'fallback.svg'));
$imagePath = $imageName === 'fallback.svg' ? 'img/travel/fallback.svg' : 'img/travel/'.$imageName;
?>
<article class="pub-destination-card" data-destination-card
 data-name="<?= e(strtolower($destination['name'].' '.$destination['country'])) ?>"
 data-region="<?= e($destination['region']) ?>"
 data-risk="<?= e($hasAssessment ? $level['key'] : 'unavailable') ?>"
 data-score="<?= $hasAssessment ? e((string)$destination['score']) : '' ?>">
 <a class="pub-destination-card__media" href="<?= e(url('destination.php?place='.rawurlencode($destination['slug']))) ?>" aria-label="Explore <?= e($destination['name']) ?>, <?= e($destination['country']) ?>">
  <img src="<?= e(asset($imagePath)) ?>" data-fallback-src="<?= e(asset('img/travel/fallback.svg')) ?>" alt="<?= e($destination['alt']??'') ?>" loading="lazy" decoding="async">
  <?php if (!$hasAssessment): ?><span class="pub-demo-tag">Assessment unavailable</span><?php endif; ?>
 </a>
 <div class="pub-destination-card__body"><div class="pub-destination-card__top"><div>
  <p class="pub-destination-card__region"><?= e($destination['region']) ?></p>
  <h3><a href="<?= e(url('destination.php?place='.rawurlencode($destination['slug']))) ?>"><?= e($destination['name']) ?></a></h3>
  <p class="pub-destination-card__country"><?= e($destination['country']) ?></p>
 </div>
 <?php if($hasAssessment): ?><span class="pub-risk-pill pub-risk-pill--<?= e($level['key']) ?>"><?= e($level['label']) ?></span><?php else: ?><span class="pub-risk-pill">Not assessed</span><?php endif; ?>
 </div>
 <div class="pub-score-row"><span><?= $hasAssessment?'Latest complete risk assessment':'Risk assessment' ?></span><strong><?= $hasAssessment?e((string)$destination['score']).'<small>/100</small>':'Unavailable' ?></strong></div>
 <?php if($hasAssessment): ?><?php if(!empty($destination['assessed_at'])):?><p class="pub-risk-meta">Assessed <?= e($destination['assessed_at']) ?><?= !empty($destination['assessment_updated_at'])?' · Updated '.e($destination['assessment_updated_at']):'' ?></p><?php endif;?><?php if(!empty($destination['risk_summary'])):?><p class="pub-risk-summary"><?=e(substr((string)$destination['risk_summary'],0,150))?><?=strlen((string)$destination['risk_summary'])>150?'…':''?></p><?php endif;?><div class="pub-score-track" role="img" aria-label="Complete assessment score <?= e((string)$destination['score']) ?> out of 100"><span class="pub-score-track__fill pub-score-track__fill--<?= e($level['key']) ?>" style="width:<?= max(0,min(100,(float)$destination['score'])) ?>%"></span></div><?php endif; ?>
 <div class="pub-card-actions"><a class="pub-card-link" href="<?= e(url('destination.php?place='.rawurlencode($destination['slug']))) ?>">View destination <span aria-hidden="true">→</span></a>
 <button class="pub-save-button" type="button" data-save-destination="<?= e($destination['slug']) ?>" data-destination-id="<?= e((string)($destination['id']??'')) ?>" data-destination-name="<?= e($destination['name']) ?>" aria-pressed="false"><?= icon('bookmark') ?><span>Save</span></button></div>
 </div>
</article>
