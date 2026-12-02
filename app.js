document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-confirm]').forEach(function (element) {
    element.addEventListener('click', function (event) {
      if (!window.confirm(element.dataset.confirm || 'Lanjutkan tindakan ini?')) event.preventDefault();
    });
  });
  const serviceMode = document.querySelector('#jenis_layanan');
  const homeFields = document.querySelectorAll('[data-home-address]');
  const serviceSelect = document.querySelector('#layanan_id');
  const slotSelect = document.querySelector('#slot_choice');
  const noSlotMessage = document.querySelector('[data-no-appointment-slots]');
  function toggleHomeFields() {
    const show = serviceMode && serviceMode.value === 'panggilan';
    homeFields.forEach(function (field) {
      field.hidden = !show;
      const input = field.querySelector('input, textarea');
      if (input) input.required = Boolean(show);
    });
  }
  if (serviceMode) {
    serviceMode.addEventListener('change', toggleHomeFields);
    toggleHomeFields();
  }
  function filterAppointmentSlots() {
    if (!serviceSelect || !serviceMode || !slotSelect) return;
    let visibleCount = 0;
    Array.prototype.forEach.call(slotSelect.options, function (option) {
      if (!option.value) return;
      const visible = option.dataset.serviceId === serviceSelect.value
        && option.dataset.serviceMode === serviceMode.value;
      option.hidden = !visible;
      option.disabled = !visible;
      if (visible) visibleCount += 1;
      if (!visible && option.selected) slotSelect.value = '';
    });
    if (noSlotMessage) {
      noSlotMessage.hidden = false;
      noSlotMessage.textContent = serviceSelect.value
        ? (visibleCount ? '' : 'Tidak ada jam tersedia untuk pilihan tersebut.')
        : 'Pilih layanan untuk melihat hari dan jam yang tersedia.';
      noSlotMessage.hidden = visibleCount > 0;
    }
  }
  if (serviceSelect && serviceMode && slotSelect) {
    serviceSelect.addEventListener('change', filterAppointmentSlots);
    serviceMode.addEventListener('change', filterAppointmentSlots);
    filterAppointmentSlots();
  }
});
