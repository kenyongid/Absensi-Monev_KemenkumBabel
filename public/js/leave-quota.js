// AWAL Penguncian form sesuai jenis pengajuan dan tanggal kerja
document.querySelectorAll('[data-leave-quota-message]').forEach((message) => {
    const form = message.closest('form');
    const category = form.elements.namedItem('leave_category');
    const startDate = form.elements.namedItem('start_date');
    const endDate = form.elements.namedItem('end_date');
    const fields = form.querySelector('[data-leave-quota-fields]');
    const submit = form.querySelector('[data-leave-quota-submit]');
    const categories = JSON.parse(message.dataset.categories);
    const blocks = JSON.parse(message.dataset.blocks);

    function updateQuotaState() {
        const start = startDate.value;
        const end = endDate.value;
        let blockedPeriod;

        if (categories.includes(category.value) && start && end && start <= end) {
            blockedPeriod = blocks.find(({ year, dates }) => {
                const sameYear = start.startsWith(`${year}-`) && end.startsWith(`${year}-`);
                return sameYear || dates.some((date) => date >= start && date <= end);
            });
        }

        message.textContent = blockedPeriod?.message ?? '';
        message.hidden = !blockedPeriod;
        fields.disabled = Boolean(blockedPeriod);
        submit.disabled = Boolean(blockedPeriod);
    }

    [category, startDate, endDate].forEach((input) => input.addEventListener('change', updateQuotaState));
    window.addEventListener('pageshow', updateQuotaState);
    updateQuotaState();
});
// AKHIR Penguncian form sesuai jenis pengajuan dan tanggal kerja
