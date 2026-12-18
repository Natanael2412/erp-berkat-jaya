import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/**
 * Global Anti Double-Submit & Loading Spinner untuk form mutasi (POST/PUT/PATCH/DELETE).
 * Menghormati dialog confirm() yang dibatalkan (e.defaultPrevented) dan mereset state pada bfcache pageshow.
 */
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (event.defaultPrevented) return;
    if ((form.getAttribute('method') || 'GET').toUpperCase() === 'GET') return;
    if (form.target === '_blank' || form.hasAttribute('data-no-loading')) return;

    if (form.dataset.submitting === '1') {
        event.preventDefault();
        return;
    }

    form.dataset.submitting = '1';

    const submitter = event.submitter instanceof HTMLElement
        ? event.submitter
        : form.querySelector('button[type="submit"], button:not([type])');

    if (submitter && submitter instanceof HTMLButtonElement && !submitter.disabled) {
        submitter.dataset.wasSubmitted = '1';
        submitter.disabled = true;
        submitter.classList.add('opacity-75', 'cursor-wait');

        if (!submitter.querySelector('.js-submit-spinner')) {
            const spinner = document.createElement('span');
            spinner.className = 'js-submit-spinner inline-flex items-center mr-1.5';
            spinner.innerHTML = '<svg class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>';
            submitter.prepend(spinner);
        }
    }
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting="1"]').forEach((form) => {
        delete form.dataset.submitting;
        form.querySelectorAll('button[data-was-submitted="1"]').forEach((btn) => {
            btn.disabled = false;
            btn.classList.remove('opacity-75', 'cursor-wait');
            btn.querySelector('.js-submit-spinner')?.remove();
            delete btn.dataset.wasSubmitted;
        });
    });
});
