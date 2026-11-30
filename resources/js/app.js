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

// Coupon "Apply": reload the checkout with ?coupon= so the summary shows the discount (no personal data in the URL).
document.querySelectorAll('[data-coupon-apply]').forEach((btn) => btn.addEventListener('click', () => {
    const input = document.querySelector('[data-coupon-input]');
    const url = new URL(window.location.href);
    url.searchParams.set('coupon', (input?.value || '').trim().toUpperCase());
    window.location.href = url.toString();
}));

// Project cost calculator block: live estimate range, copied into the lead form's message.
const gxMoney = (n, bn) => {
    const s = '৳' + Math.round(n).toLocaleString('en-IN');
    return bn ? s.replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]) : s;
};
document.querySelectorAll('[data-estimator]').forEach((root) => {
    const cfg = JSON.parse(root.dataset.estimator || '{}');
    const pages = root.querySelector('[data-est-pages]');
    const out = root.querySelector('[data-est-out]');
    const pagesOut = root.querySelector('[data-est-pages-out]');
    const message = root.querySelector('[data-est-form] textarea[name="message"]');
    const update = () => {
        const type = root.querySelector('input[name="est_type"]:checked');
        if (!type) return;
        const included = Number(type.dataset.pages || 0);
        const n = Number(pages?.value || included);
        let total = Number(type.dataset.price) + Math.max(0, n - included) * (cfg.pagePrice || 0);
        const chosen = [];
        root.querySelectorAll('[data-extra]:checked').forEach((x) => { total += Number(x.dataset.price); chosen.push(x.dataset.label); });
        const spread = (cfg.spread || 0) / 100;
        if (pagesOut) pagesOut.textContent = '(' + (cfg.bn ? String(n).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]) : n) + ')';
        out.textContent = gxMoney(total * (1 - spread), cfg.bn) + ' – ' + gxMoney(total * (1 + spread), cfg.bn);
        if (message) {
            message.value = `${cfg.labels.estimate}: ${gxMoney(total * (1 - spread))} – ${gxMoney(total * (1 + spread))}\n${type.dataset.label}, ${cfg.labels.pages}: ${n}` + (chosen.length ? `\n${cfg.labels.extras}: ${chosen.join(', ')}` : '');
        }
    };
    const syncPages = () => {
        const type = root.querySelector('input[name="est_type"]:checked');
        if (type && pages) pages.value = Math.max(1, Number(type.dataset.pages || 1));
    };
    root.addEventListener('input', update);
    root.addEventListener('change', (e) => {
        if (e.target.name === 'est_type') syncPages();
        update();
    });
    syncPages();
    update();
});

// Checkout: "I am new" / "I have an account". Only the chosen panel is required and sent.
document.querySelectorAll('[data-account]').forEach((root) => {
    const radios = root.querySelectorAll('[data-account-mode]');
    if (!radios.length) return;
    const apply = () => {
        const mode = [...radios].find((r) => r.checked)?.value || 'register';
        root.querySelectorAll('[data-account-panel]').forEach((panel) => {
            const on = panel.dataset.accountPanel === mode;
            panel.toggleAttribute('hidden', !on);
            panel.querySelectorAll('input').forEach((i) => {
                i.disabled = !on;
                if (i.hasAttribute('data-required')) i.required = on;
            });
        });
    };
    radios.forEach((r) => r.addEventListener('change', apply));
    apply();
});

// Portal sidebar on small screens
document.addEventListener('click', (e) => {
    if (e.target.closest('[data-portal-nav]')) document.getElementById('pt-root')?.classList.toggle('pt-open');
});
