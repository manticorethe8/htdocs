<?php
/**
 * Biometric Sync
 * Washington Healthcare EMDM
 * Import biometric punch data from CSV upload.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$role = Auth::role();
if (!Auth::isMasterAdmin() && !RBAC::hasPermission($role, 'attendance_admin')) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied.');
}

$message = '';
$error = '';
$synced = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['biometric_csv'])) {
    $file = $_FILES['biometric_csv'];
    if ($file['error'] === UPLOAD_ERR_OK && pathinfo($file['name'], PATHINFO_EXTENSION) === 'csv') {
        $handle = fopen($file['tmp_name'], 'r');
        if ($handle) {
            fgetcsv($handle); // skip header
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) >= 4) {
                    $deviceId = trim($row[0]);
                    $date = trim($row[1]);
                    $clockIn = trim($row[2]);
                    $clockOut = trim($row[3]);

                    $emp = Database::fetchOne(
                        "SELECT employee_id FROM employees WHERE employee_id = ? LIMIT 1",
                        [$deviceId]
                    );
                    if ($emp) {
                        $hours = 0;
                        if ($clockIn && $clockOut) {
                            $diff = strtotime($date . ' ' . $clockOut) - strtotime($date . ' ' . $clockIn);
                            $hours = round($diff / 3600, 2);
                        }
                        $ot = max(0, $hours - 8);

                        Database::query(
                            "INSERT INTO attendance_logs (employee_id, log_date, clock_in, clock_out, hours_worked, overtime_hours, status, biometric_device_id)
                             VALUES (?, ?, ?, ?, ?, ?, 'present', ?)
                             ON DUPLICATE KEY UPDATE clock_in = VALUES(clock_in), clock_out = VALUES(clock_out), hours_worked = VALUES(hours_worked), overtime_hours = VALUES(overtime_hours), biometric_device_id = VALUES(biometric_device_id)",
                            [$emp['employee_id'], $date, $clockIn, $clockOut, $hours, $ot, $deviceId]
                        );
                        $synced++;
                    }
                }
            }
            fclose($handle);
            $message = "Synced {$synced} records successfully.";
        }
    } else {
        $error = 'Please upload a valid CSV file.';
    }
}

$pageTitle = 'Biometric Sync';
$pageDescription = 'Import attendance data from biometric devices.';

ob_start();
?>

<div class="row">
  <div class="col-6 col-md-12" style="margin:0 auto;">
    <div class="card">
      <div class="card-header"><h3 class="card-header-title">Import Biometric Data</h3></div>
      <form method="POST" enctype="multipart/form-data">
        <div class="card-body">
          <?php if ($message): ?><div class="inline-alert success"><?php echo Helper::e($message); ?></div><?php endif; ?>
          <?php if ($error): ?><div class="inline-alert error"><?php echo Helper::e($error); ?></div><?php endif; ?>

          <p style="color:var(--text-muted);">CSV format: <code>employee_id, date, clock_in, clock_out</code></p>
          <div class="form-file">
            <input type="file" name="biometric_csv" class="form-file-input" accept=".csv" required>
            <div class="form-file-label">📁 Upload CSV file</div>
          </div>
        </div>
        <div class="card-footer">
          <button type="submit" class="btn btn-primary" data-loading>Import</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
