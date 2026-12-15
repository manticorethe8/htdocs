<?php
/**
 * My Documents (Self Service)
 * Washington Healthcare EMDM
 * Own documents with download links.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();

$user = Auth::user();
$employeeId = $user['employee_id'] ?? '';

if (!$employeeId) {
    Toast::error('No employee record linked.');
    header('Location: ' . BASE_URL . '/modules/dashboard/index.php');
    exit;
}

$documents = Database::fetchAll(
    "SELECT * FROM employee_documents WHERE employee_id = ? AND is_active = 1 ORDER BY upload_date DESC",
    [$employeeId]
);

$pageTitle = 'My Documents';
$pageDescription = 'Your uploaded documents.';

ob_start();
?>

<div class="card">
  <div class="card-header"><h3 class="card-header-title">My Documents</h3></div>
  <div class="card-body" style="padding:0;">
    <table class="data-table">
      <thead><tr><th>Type</th><th>File</th><th>Category</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach ($documents as $doc): ?>
          <tr>
            <td><span class="badge badge-light"><?php echo ucfirst($doc['document_type']); ?></span></td>
            <td><?php echo Helper::e($doc['file_name']); ?></td>
            <td><?php echo Helper::e($doc['document_category'] ?? 'N/A'); ?></td>
            <td><?php echo Helper::formatDateTime($doc['upload_date']); ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($documents)): ?>
          <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:var(--gap-section);">No documents found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../../layouts/main.php';
