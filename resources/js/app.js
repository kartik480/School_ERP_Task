// Two behaviours only: optional confirm prompt, and disabling submit buttons after the first click.
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        e.preventDefault();
        return;
    }
    form.querySelectorAll('button[type=submit]').forEach((b) => { b.disabled = true; b.setAttribute('aria-busy', 'true'); });
});
window.addEventListener('pageshow', (e) => { // back button restores the page from cache
    if (e.persisted) document.querySelectorAll('button[type=submit]').forEach((b) => { b.disabled = false; });
});
