<?php
/**
 * Modal Base Component
 * Washington Healthcare EMDM
 * Reusable base modal with header, body, footer slots.
 */
?>

<div id="emdm-modal" class="emdm-modal" style="display:none;position:fixed;inset:0;z-index:2000;align-items:center;justify-content:center;background:rgba(0,0,0,0.5);padding:20px;">
  <div class="emdm-modal-content" style="background:var(--white);border-radius:var(--card-radius);box-shadow:var(--shadow-lg);width:100%;max-width:560px;max-height:90vh;overflow:hidden;display:flex;flex-direction:column;">
    <div class="emdm-modal-header" style="display:flex;align-items:center;justify-content:space-between;padding:var(--gap-card) var(--gap-section);border-bottom:1px solid var(--border);">
      <h3 class="emdm-modal-title" style="margin:0;font-size:1.125rem;">Modal Title</h3>
      <button type="button" class="emdm-modal-close" onclick="Modal.close()" style="background:none;border:none;font-size:1.25rem;color:var(--text-muted);cursor:pointer;padding:4px;line-height:1;">✕</button>
    </div>
    <div class="emdm-modal-body" style="padding:var(--gap-section);overflow-y:auto;flex:1;">
      Modal content goes here...
    </div>
    <div class="emdm-modal-footer" style="display:flex;align-items:center;justify-content:flex-end;gap:var(--gap-element);padding:var(--gap-card) var(--gap-section);border-top:1px solid var(--border);background:var(--bg-light);">
      <button type="button" class="btn btn-outline-primary" onclick="Modal.close()">Cancel</button>
      <button type="button" class="btn btn-primary emdm-modal-confirm">Confirm</button>
    </div>
  </div>
</div>

<script>
const Modal = {
  el: document.getElementById('emdm-modal'),

  open(title, contentHtml, confirmCallback = null, confirmText = 'Confirm') {
    if (!this.el) return;
    this.el.querySelector('.emdm-modal-title').textContent = title;
    this.el.querySelector('.emdm-modal-body').innerHTML = contentHtml;

    const confirmBtn = this.el.querySelector('.emdm-modal-confirm');
    confirmBtn.textContent = confirmText;
    confirmBtn.onclick = () => {
      if (confirmCallback) confirmCallback();
      this.close();
    };

    this.el.style.display = 'flex';
    document.body.style.overflow = 'hidden';
  },

  close() {
    if (!this.el) return;
    this.el.style.display = 'none';
    document.body.style.overflow = '';
  }
};

// Close on overlay click
if (Modal.el) {
  Modal.el.addEventListener('click', (e) => {
    if (e.target === Modal.el) Modal.close();
  });
}

// Close on Escape key
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && Modal.el && Modal.el.style.display === 'flex') {
    Modal.close();
  }
});
</script>
