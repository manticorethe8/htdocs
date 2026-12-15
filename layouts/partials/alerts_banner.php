<?php
/**
 * Alerts Banner Partial
 * Washington Healthcare EMDM
 * Sticky alert banner for critical system alerts.
 */

$activeAlerts = [];
try {
    $activeAlerts = Database::fetchAll(
        "SELECT * FROM system_alerts 
         WHERE is_resolved = 0 AND alert_type IN ('critical', 'security') 
         ORDER BY triggered_at DESC 
         LIMIT 3"
    );
} catch (PDOException $e) {
    error_log("[ALERTS BANNER ERROR] " . $e->getMessage());
}

if (empty($activeAlerts)) {
    return;
}

$topAlert = $activeAlerts[0];
?>

<div class="alert-banner <?php echo $topAlert['alert_type']; ?>" data-alert-id="<?php echo $topAlert['id']; ?>">
  <span style="font-size: 1rem;">
    <?php echo $topAlert['alert_type'] === 'critical' ? '🔴' : '🔒'; ?>
  </span>
  <span>
    <strong><?php echo Helper::e($topAlert['title']); ?>:</strong>
    <?php echo Helper::e(Helper::truncate($topAlert['message'], 120)); ?>
    <?php if (count($activeAlerts) > 1): ?>
      <em>(+<?php echo count($activeAlerts) - 1; ?> more)</em>
    <?php endif; ?>
  </span>
  <a href="<?php echo BASE_URL . '/modules/alerts/index.php'; ?>" style="color: inherit; text-decoration: underline; font-weight: 500; margin-left: auto; white-space: nowrap;">View All</a>
  <button type="button" class="alert-banner-dismiss" onclick="this.closest('.alert-banner').remove();" aria-label="Dismiss">✕</button>
</div>
