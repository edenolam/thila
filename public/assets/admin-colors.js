function enhanceColorSettings() {
  document.querySelectorAll('[data-color-setting]').forEach(input => {
    if (input.dataset.colorEnhanced) return;
    input.dataset.colorEnhanced = 'true';
    const controls = document.createElement('div');
    controls.className = 'd-flex gap-2 mt-2';
    const picker = document.createElement('input');
    picker.type = 'color';
    picker.className = 'form-control form-control-color';
    const label = document.querySelector(`label[for="${input.id}"]`);
    picker.setAttribute('aria-label', `Choisir : ${label?.textContent.trim() || 'couleur'}`);
    picker.value = /^#[0-9a-f]{6}$/i.test(input.value) ? input.value : '#000000';
    const reset = document.createElement('button');
    reset.type = 'button';
    reset.className = 'btn btn-secondary';
    reset.textContent = 'Couleur d’origine';
    function notify() {
      input.dispatchEvent(new Event('input', {bubbles: true}));
      input.dispatchEvent(new Event('change', {bubbles: true}));
    }
    picker.addEventListener('input', () => { input.value = picker.value; notify(); });
    input.addEventListener('input', () => { if (/^#[0-9a-f]{6}$/i.test(input.value)) picker.value = input.value; });
    reset.addEventListener('click', () => { input.value = ''; picker.value = '#000000'; notify(); });
    controls.append(picker, reset);
    input.insertAdjacentElement('afterend', controls);
  });
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enhanceColorSettings);
else enhanceColorSettings();
