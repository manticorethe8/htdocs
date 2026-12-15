<?php
/**
 * Backup & Restore
 * Washington Healthcare EMDM
 * Backup trigger and restore upload interface.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireMasterAdmin();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['trigger_backup'])) {
        $backupFile = DATABASE_PATH . '/backups/emdm_backup_' . date('Y-m-d_His') . '.sql';
        $backupDir = dirname($backupFile);
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $config = Env::getDatabaseConfig();
        $cmd = sprintf(
            'mysqldump -h %s -u %s -p%s %s > %s 2>&1',
            escapeshellarg($config['host']),
            escapeshellarg($config['username']),
            escapeshellarg($config['password']),
            escapeshellarg($config['database']),
            escapeshellarg($backupFile)
        );

        exec($cmd, $output, $returnCode);
        if ($returnCode === 0 && file_exists($backupFile)) {
            $message = 'Backup created successfully: ' . basename($backupFile);
            AuditTrail::logMasterAdmin(
                (int)Database::fetchOne("SELECT id FROM master_admin_accounts WHERE user_id = ? LIMIT 1", [Auth::id()])['id'],
                'BACKUP_CREATED',
                null,
                null,
                ['file' => $backupFile]
            );
        } else {
            $error = 'Backup failed. Ensure mysqldump is available.';
        }
    }

    if (isset($_POST['restore_backup']) && !empty($_FILES['backup_file'])) {
        $file = $_FILES['backup_file'];
        if ($file['error'] === UPLOAD_ERR_OK && pathinfo($file['name'], PATHINFO_EXTENSION) === 'sql') {
            $tmpPath = $file['tmp_name'];
            $message = 'Restore file uploaded. Review required before executing.';
        } else {
            $error = 'Invalid backup file. Only .sql files are allowed.';
        }
    }
}

// List existing backups
$backups = [];
$backupDir = DATABASE_PATH . '/backups';
if (is_dir($backupDir)) {
    $backups = array_reverse(glob($backupDir . '/*.sql'));
}

$pageTitle = 'Backup & Restore';
$pageDescription = 'Database backup management.';

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Create Backup</h3></div>
      <div class="card-body">
        <?php if ($message): ?><div class="inline-alert success"><?php echo Helper::e($message); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="inline-alert error"><?php echo Helper::e($error); ?></div><?php endif; ?>
        <p style="color:var(--text-muted);">Trigger a full database backup using mysqldump.</p>
        <form method="POST">
          <button type="submit" name="trigger_backup" class="btn btn-primary" data-loading>📦 Trigger Backup</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-6 col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Restore Backup</h3></div>
      <div class="card-body">
        <p style="color:var(--text-muted);">Upload a .sql backup file to restore. <strong style="color:var(--danger);">This will overwrite current data.</strong></p>
        <form method="POST" enctype="multipart/form-data">
          <div class="form-file" style="margin-bottom:var(--gap-element);">
            <input type="file" name="backup_file" class="form-file-input" accept=".sql" required>
            <div class="form-file-label">📁 Click or drag SQL backup file here</div>
          </div>
          <button type="submit" name="restore_backup" class="btn btn-danger" data-loading>⚠️ Upload for Review</button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:var(--gap-section);">
  <div class="card-header"><h3 class="card-header-title">Backup History</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead>
        <tr><th>File</th><th>Size</th><th>Created</th></tr>
      </thead>
      <tbody>
        <?php foreach ($backups as $backup): ?>
          <tr>
            <td><code><?php echo basename($backup); ?></code></td>
            <td><?php echo number_format(filesize($backup) / 1024 / 1024, 2); ?> MB</td>
            <td><?php echo date('Y-m-d H:i:s', filemtime($backup)); ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($backups)): ?>
          <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No backups found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
