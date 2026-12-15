<?php
/**
 * Stat Cards Widget
 * Washington Healthcare EMDM
 * Reusable stat cards for dashboard.
 */

// This file is included by dashboard/index.php.
// It can also be used as a standalone widget via AJAX.

$stats = $stats ?? [];
?>

<div class="row">
  <?php foreach ($stats as $stat): ?>
    <div class="col-3 col-md-6 col-sm-12">
      <div class="stat-card">
        <div class="stat-card-header">
          <span class="stat-card-label"><?php echo Helper::e($stat['label']); ?></span>
          <div class="stat-card-icon <?php echo $stat['color'] ?? 'primary'; ?>"><?php echo $stat['icon'] ?? '📊'; ?></div>
        </div>
        <div class="stat-card-value"><?php echo number_format($stat['value'] ?? 0); ?></div>
        <?php if (!empty($stat['trend'])): ?>
          <div class="stat-card-trend <?php echo $stat['trend_type'] ?? 'up'; ?>"><?php echo Helper::e($stat['trend']); ?></div>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
