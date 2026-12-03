/* ============================================================================
   VOTER BALLOT CONFIRMATION SCRIPT
   ============================================================================ */

document.addEventListener('DOMContentLoaded', () => {
  const dialog = document.getElementById('dialog-konfirmasi-pilih');
  if (!dialog) return;

  const photoEl  = document.getElementById('confirm-cand-photo');
  const numberEl = document.getElementById('confirm-cand-number');
  const nameEl   = document.getElementById('confirm-cand-name');
  const classEl  = document.getElementById('confirm-cand-class');
  const idInput  = document.getElementById('confirm-cand-id');

  document.querySelectorAll('[data-vote-candidate]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (btn.disabled) return;

      const candId     = btn.getAttribute('data-candidate-id') || '';
      const candNumber = btn.getAttribute('data-candidate-number') || '-';
      const candName   = btn.getAttribute('data-candidate-name') || '-';
      const candClass  = btn.getAttribute('data-candidate-class') || '-';
      const candPhoto  = btn.getAttribute('data-candidate-photo') || '';

      if (idInput) idInput.value = candId;
      if (numberEl) numberEl.textContent = `No. Urut ${candNumber}`;
      if (nameEl) nameEl.textContent = candName;
      if (classEl) classEl.textContent = `Kelas ${candClass}`;
      if (photoEl && candPhoto) {
        photoEl.src = candPhoto;
        photoEl.alt = `Foto ${candName}`;
      }

      dialog.showModal();
    });
  });
});
