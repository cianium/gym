(() => {
    const picker = document.querySelector('.muscle-picker');
    if (!picker) return;
    const select = picker.form.elements.namedItem('muscle');
    const regions = picker.querySelectorAll('[data-muscle]');
    const output = picker.querySelector('output');
    function sync() {
        for (const region of regions) {
            region.setAttribute('aria-pressed', String(region.dataset.muscle === select.value));
        }
        output.textContent = select.value ? select.selectedOptions[0].textContent : 'همهٔ عضلات';
    }
    for (const region of regions) {
        const toggle = () => {
            select.value = region.dataset.muscle === select.value ? '' : region.dataset.muscle;
            select.dispatchEvent(new Event('change', { bubbles: true }));
        };
        region.addEventListener('click', toggle);
        region.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                if (!event.repeat) toggle();
            }
        });
    }
    select.addEventListener('change', sync);
    window.addEventListener('pageshow', sync);
    sync();
})();
