// Small progressive enhancements; the site works without JS.

// Reveal-on-scroll
const io = 'IntersectionObserver' in window
    ? new IntersectionObserver((entries) => entries.forEach((e) => {
        if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
    }), { rootMargin: '0px 0px -8% 0px' })
    : null;
document.querySelectorAll('.reveal').forEach((el) => (io ? io.observe(el) : el.classList.add('is-in')));

// Mobile nav + generic toggles: <button data-toggle="#id">
document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-toggle]');
    if (t) {
        const el = document.querySelector(t.dataset.toggle);
        if (el) {
            const open = el.hasAttribute('hidden');
            el.toggleAttribute('hidden', !open);
            t.setAttribute('aria-expanded', String(open));
            document.documentElement.classList.toggle('overflow-hidden', open && t.dataset.lock !== undefined);
        }
    }
    const c = e.target.closest('[data-copy]');
    if (c) {
        navigator.clipboard?.writeText(c.dataset.copy).then(() => {
            const old = c.textContent; c.textContent = c.dataset.copied || 'Copied';
            setTimeout(() => (c.textContent = old), 1600);
        });
    }
});

// Billing toggle on pricing blocks: <div data-billing> with buttons [data-period] and items [data-plan-period]
document.querySelectorAll('[data-billing]').forEach((root) => {
    const buttons = root.querySelectorAll('[data-period]');
    const apply = (p) => {
        buttons.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.period === p)));
        root.querySelectorAll('[data-plan-period]').forEach((el) => el.toggleAttribute('hidden', el.dataset.planPeriod !== p));
    };
    buttons.forEach((b) => b.addEventListener('click', () => apply(b.dataset.period)));
    if (buttons[0]) apply(buttons[0].dataset.period);
});

// Header shadow on scroll
const header = document.querySelector('[data-header]');
if (header) {
    const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    onScroll(); window.addEventListener('scroll', onScroll, { passive: true });
}

// Forms with data-track fire pixel events client-side before submit (server fires the deduplicated twin)
document.querySelectorAll('form[data-track]').forEach((form) => {
    form.addEventListener('submit', () => {
        const btn = form.querySelector('[type=submit]');
        if (btn && btn.dataset.loading) { btn.disabled = true; btn.textContent = btn.dataset.loading; }
    });
});
