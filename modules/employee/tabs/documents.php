<?php
/**
 * Employee Wizard — Documents Tab
 * Washington Healthcare EMDM
 */
$w = $wiz ?? [];
?>

<h4>Documents</h4>
<p style="color:var(--text-muted);font-size:0.875rem;">Upload contracts, certificates, IDs, and medical records. Max 10MB per file.</p>

<div class="form-group">
  <label class="form-label" for="document_type">Document Type</label>
  <select name="document_type" id="document_type" class="form-select">
    <option value="contract" <?php echo ($w['document_type'] ?? 'contract') === 'contract' ? 'selected' : ''; ?>>Contract</option>
    <option value="license" <?php echo ($w['document_type'] ?? '') === 'license' ? 'selected' : ''; ?>>License</option>
    <option value="certificate" <?php echo ($w['document_type'] ?? '') === 'certificate' ? 'selected' : ''; ?>>Certificate</option>
    <option value="medical" <?php echo ($w['document_type'] ?? '') === 'medical' ? 'selected' : ''; ?>>Medical</option>
    <option value="id_proof" <?php echo ($w['document_type'] ?? '') === 'id_proof' ? 'selected' : ''; ?>>ID Proof</option>
    <option value="other" <?php echo ($w['document_type'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
  </select>
</div>
<div class="form-group">
  <label class="form-label" for="document_category">Category</label>
  <input type="text" name="document_category" id="document_category" class="form-control" placeholder="e.g., Employment Contract" value="<?php echo Helper::e($w['document_category'] ?? ''); ?>">
</div>
<div class="form-group">
  <label class="form-label" for="document_file">File</label>
  <div class="form-file">
    <input type="file" name="document_file" id="document_file" class="form-file-input" accept=".pdf,.jpg,.jpeg,.png">
    <div class="form-file-label">📁 Upload document (PDF, JPG, PNG up to 10MB)</div>
  </div>
</div>
<div class="form-group">
  <label class="form-label" for="document_description">Description</label>
  <textarea name="document_description" id="document_description" class="form-control" rows="2"><?php echo Helper::e($w['document_description'] ?? ''); ?></textarea>
</div>
