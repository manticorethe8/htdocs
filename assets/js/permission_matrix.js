/**
 * Permission Matrix Controller
 * Washington Healthcare EMDM
 * Interactive roles x permissions toggle grid with instant save.
 */

const PermissionMatrix = {
  init(containerSelector) {
    const container = document.querySelector(containerSelector);
    if (!container) return;

    container.querySelectorAll('.perm-toggle').forEach(toggle => {
      toggle.addEventListener('change', (e) => {
        const roleId = e.target.dataset.roleId;
        const permId = e.target.dataset.permId;
        const granted = e.target.checked;
        this.save(roleId, permId, granted, e.target);
      });
    });
  },

  async save(roleId, permId, granted, toggleEl) {
    const originalState = toggleEl.checked;
    toggleEl.disabled = true;

    try {
      const response = await EMDM.fetch(`${EMDM.baseUrl}/api/master_admin/permissions.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ role_id: roleId, permission_id: permId, granted })
      });

      if (response.success) {
        Toast.success('Permission updated.');
      } else {
        throw new Error(response.message || 'Update failed');
      }
    } catch (err) {
      toggleEl.checked = !originalState;
      Toast.error(err.message || 'Failed to update permission.');
    } finally {
      toggleEl.disabled = false;
    }
  },

  toggleAll(roleId, granted, containerSelector) {
    const container = document.querySelector(containerSelector);
    if (!container) return;

    container.querySelectorAll(`.perm-toggle[data-role-id="${roleId}"]`).forEach(toggle => {
      if (toggle.checked !== granted) {
        toggle.checked = granted;
        toggle.dispatchEvent(new Event('change'));
      }
    });
  }
};
