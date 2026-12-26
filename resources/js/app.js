// Small progressive enhancements; the site works without JS.

// Reveal-on-scroll
const io = 'IntersectionObserver' in window
    ? new IntersectionObserver((entries) => entries.forEach((e) => {
        if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
    }), { rootMargin: '0px 0px -8% 0px' })
    : null;
document.querySelectorAll('.reveal').forEach((el) => (io ? io.observe(el) : el.classList.add('is-in')));

// Product page on a phone: the bar with the free trial shows after the first screen and leaves while the packages are in view.
const buybar = document.querySelector('[data-buybar]');
if (buybar && 'IntersectionObserver' in window) {
    const seen = new Map([document.querySelector('.band-hero'), document.getElementById('pricing'), document.querySelector('footer')].filter(Boolean).map((el) => [el, true]));
    const watch = new IntersectionObserver((entries) => {
        entries.forEach((e) => seen.set(e.target, e.isIntersecting));
        const open = ![...seen.values()].includes(true);
        buybar.inert = !open;
        document.body.classList.toggle('has-buybar', open);
    });
    seen.forEach((_, el) => watch.observe(el));
}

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
const initBilling = (root, keep) => {
    const buttons = root.querySelectorAll('[data-period]');
    const apply = (p) => {
        root.dataset.current = p;
        buttons.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.period === p)));
        root.querySelectorAll('[data-plan-period]').forEach((el) => el.toggleAttribute('hidden', el.dataset.planPeriod !== p));
    };
    buttons.forEach((b) => b.addEventListener('click', () => apply(b.dataset.period)));
    if (buttons[0]) apply(keep || root.dataset.default || buttons[0].dataset.period);
};
document.querySelectorAll('[data-billing]').forEach((root) => initBilling(root));

// Currency switch (৳ / $): change the prices in place, so the page does not reload and jump to the top.
// The chosen billing period stays; anything unexpected falls back to a reload that keeps the scroll position.
try {
    const saved = JSON.parse(sessionStorage.getItem('gx-scroll') || 'null');
    sessionStorage.removeItem('gx-scroll');
    if (saved && saved.p === location.pathname) requestAnimationFrame(() => scrollTo(0, saved.y));
} catch {}
document.addEventListener('click', async (e) => {
    const a = e.target.closest('a[href*="/currency/"]');
    if (!a || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    if (a.getAttribute('aria-pressed') === 'true') return;
    const here = [...document.querySelectorAll('[data-currency-scope]')];
    try {
        await fetch(a.href, { credentials: 'same-origin', redirect: 'manual' });
        const res = await fetch(location.href, { credentials: 'same-origin', cache: 'no-store' });
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        const fresh = [...doc.querySelectorAll('[data-currency-scope]')];
        if (!res.ok || !here.length || fresh.length !== here.length) throw new Error('reload');
        here.forEach((el, k) => {
            const next = document.importNode(fresh[k], true);
            next.querySelectorAll('.reveal').forEach((r) => r.classList.add('is-in'));
            if (next.classList.contains('reveal')) next.classList.add('is-in');
            el.replaceWith(next);
            if (next.matches('[data-billing]')) initBilling(next, el.dataset.current);
        });
    } catch {
        try { sessionStorage.setItem('gx-scroll', JSON.stringify({ p: location.pathname, y: scrollY })); } catch {}
        location.reload();
    }
});

// Light / dark switch: remembered on this device; light is the default.
document.querySelectorAll('[data-theme-toggle]').forEach((btn) => btn.addEventListener('click', () => {
    const root = document.documentElement;
    const dark = root.dataset.theme !== 'dark';
    if (dark) root.dataset.theme = 'dark'; else delete root.dataset.theme;
    try { localStorage.setItem('gx-theme', dark ? 'dark' : 'light'); } catch (e) {}
    document.querySelectorAll('[data-theme-toggle]').forEach((b) => b.setAttribute('aria-pressed', String(dark)));
}));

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
        if (form.dataset.event && window.gxTrack) {
            try {
                const data = JSON.parse(form.dataset.eventData || '{}');
                const method = form.querySelector('[name=payment_method]:checked')?.value;
                if (method) data.payment_type = method;
                window.gxTrack(form.dataset.event, data);
            } catch (e) {}
        }
    });
});

// Order form saves itself once it has an e-mail or phone, so an unfinished order can be followed up (Admin → Abandoned checkouts).
document.querySelectorAll('form[data-capture]').forEach((form) => {
    const token = form.querySelector('[data-cart-token]');
    const csrf = document.querySelector('meta[name=csrf-token]')?.content;
    const val = (n) => (form.querySelector(`[name="${n}"]:not([disabled])`)?.value || '').trim();
    let timer, last = '';
    const save = () => {
        const email = val('email') || val('login_email');
        const phone = val('phone');
        if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email) && phone.replace(/\D/g, '').length < 10) return;
        const body = { email, phone, name: val('customer_name'), coupon: val('coupon'), token: token?.value || null };
        const sig = JSON.stringify(body);
        if (sig === last) return;
        last = sig;
        fetch(form.dataset.capture, { method: 'POST', keepalive: true, headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf || '' }, body: sig })
            .then((r) => (r.ok ? r.json() : null)).then((d) => { if (d?.token && token) token.value = d.token; }).catch(() => {});
    };
    form.addEventListener('input', (e) => {
        if (!['email', 'login_email', 'phone', 'customer_name'].includes(e.target.name)) return;
        clearTimeout(timer);
        timer = setTimeout(save, 1200);
    });
    form.addEventListener('change', save);
    if (val('email') || val('phone')) save(); // filled in from a reminder link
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

// First setup of an online tool: search and "choose all" for long lists, and one send per click.
const digits = (n) => (document.documentElement.lang === 'bn' ? String(n).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]) : String(n));
document.querySelectorAll('[data-choices]').forEach((list) => {
    const [tools, search, all, count] = ['tools', 'search', 'all', 'count'].map((part) => list.querySelector(`[data-choices-${part}]`));
    if (!tools) return;
    const boxes = [...list.querySelectorAll('input[type="checkbox"]')];
    const show = () => {
        const chosen = boxes.filter((box) => box.checked).length;
        count.textContent = digits(chosen) + count.dataset.text;
        all.textContent = chosen === boxes.length ? all.dataset.none : all.dataset.all;
    };
    tools.hidden = count.hidden = false;
    search.addEventListener('input', () => {
        const text = search.value.trim().toLowerCase();
        boxes.forEach((box) => { const choice = box.closest('.pt-choice'); choice.hidden = !choice.dataset.find.includes(text); });
    });
    search.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
    all.addEventListener('click', () => { const on = boxes.some((box) => !box.checked); boxes.forEach((box) => (box.checked = on)); show(); });
    list.addEventListener('change', show);
    show();
});
document.querySelector('[data-tool-setup]')?.addEventListener('submit', (e) => {
    const button = e.target.querySelector('[data-going]');
    button.disabled = true;
    button.textContent = button.dataset.going;
});
// A tool may give its own words for an empty answer, instead of the browser's in the browser's language.
document.querySelectorAll('[data-tool-setup][data-missing]').forEach((form) => {
    form.addEventListener('invalid', (e) => { if (e.target.validity.valueMissing) e.target.setCustomValidity(form.dataset.missing); }, true);
    // A new answer takes away what was said about the old one.
    form.addEventListener('input', (e) => {
        form.querySelectorAll(`[name="${CSS.escape(e.target.name)}"]`).forEach((field) => { field.setCustomValidity(''); field.removeAttribute('aria-invalid'); });
        document.getElementById('e-' + e.target.name.match(/\[(.+?)\]/)?.[1])?.remove();
    });
});
// The Back button may show the page as it was left.
window.addEventListener('pageshow', (e) => { if (e.persisted && document.querySelector('[data-tool-setup]')) location.reload(); });

// Mega menu: Escape closes the open panel; aria-expanded follows hover/focus.
document.querySelectorAll('[data-mega]').forEach((m) => {
    const b = m.querySelector('button');
    const set = (v) => b.setAttribute('aria-expanded', String(v));
    m.addEventListener('mouseenter', () => set(true));
    m.addEventListener('mouseleave', () => set(false));
    m.addEventListener('focusin', () => set(true));
    m.addEventListener('focusout', (e) => { if (!m.contains(e.relatedTarget)) set(false); });
    m.addEventListener('keydown', (e) => { if (e.key === 'Escape') { document.activeElement?.blur(); set(false); } });
});

// Products menu: pointing at or tabbing to a category shows its niches. On a touch screen the first tap shows them, the next one opens the category's page.
// The phone menu uses it too, with buttons that only switch.
document.querySelectorAll('[data-mega-tabs]').forEach((box) => {
    const tabs = [...box.querySelectorAll('[data-mega-tab]')];
    let timer;
    const show = (tab) => tabs.forEach((t) => {
        t.classList.toggle('is-active', t === tab);
        if (t.hasAttribute('aria-pressed')) t.setAttribute('aria-pressed', String(t === tab));
        document.getElementById(t.dataset.megaTab).classList.toggle('is-active', t === tab);
    });
    tabs.forEach((tab) => {
        // The short wait lets the pointer cross another category on its way to the products.
        tab.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') { clearTimeout(timer); timer = setTimeout(show, 90, tab); } });
        tab.addEventListener('pointerleave', () => clearTimeout(timer));
        tab.addEventListener('focus', () => { if (tab.matches(':focus-visible')) show(tab); });
        tab.addEventListener('click', (e) => { if (!tab.classList.contains('is-active')) { e.preventDefault(); clearTimeout(timer); show(tab); } });
    });
});

// Site search dialog with results as you type (the form still works without JS).
const search = document.getElementById('site-search');
if (search && typeof search.showModal === 'function') {
    const input = search.querySelector('[data-search-input]');
    const box = search.querySelector('[data-search-results]');
    const initial = box.innerHTML;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const open = () => { if (!search.open) { search.showModal(); document.documentElement.classList.add('overflow-hidden'); setTimeout(() => input.focus(), 30); } };
    search.addEventListener('close', () => document.documentElement.classList.remove('overflow-hidden'));
    search.addEventListener('click', (e) => { if (e.target === search || e.target.closest('[data-search-close]')) search.close(); });
    document.addEventListener('click', (e) => { if (e.target.closest('[data-search-open]')) { e.preventDefault(); document.querySelector('#mobile-nav:not([hidden])') || open(); } });
    document.addEventListener('keydown', (e) => {
        const typing = /INPUT|TEXTAREA|SELECT/.test(document.activeElement?.tagName) || document.activeElement?.isContentEditable;
        if ((e.key === '/' && !typing) || ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k')) { e.preventDefault(); open(); }
    });
    let timer; let ctrl;
    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) { box.innerHTML = initial; return; }
        timer = setTimeout(async () => {
            ctrl?.abort(); ctrl = new AbortController();
            try {
                const r = await fetch(`/search?json=1&q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal: ctrl.signal });
                const { results } = await r.json();
                box.innerHTML = results.length
                    ? results.map((x) => `<a href="${esc(x.url)}" class="flex items-start gap-3 rounded-xl px-3 py-2.5 hover:bg-paper focus:bg-paper focus:outline-none">
                        <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary">${x.icon_svg || ''}</span>
                        <span class="min-w-0"><span class="block text-[14.5px] font-semibold">${esc(x.title)}</span>
                        <span class="block truncate text-[12.5px] text-muted">${esc(x.type_label)}${x.text ? ' · ' + esc(x.text) : ''}</span></span></a>`).join('')
                    : `<p class="px-3 py-6 text-center text-sm text-muted">${esc(box.dataset.none.replace('__Q__', q))}</p>`;
            } catch (_) { /* aborted or offline: keep what is shown */ }
        }, 160);
    });
}

// Mobile menu: open a section (slides in) and go back.
const mnav = document.querySelector('[data-mnav]');
if (mnav) {
    const reset = () => { mnav.classList.remove('is-drilled'); mnav.querySelectorAll('.mnav-panel.is-active').forEach((p) => { p.classList.remove('is-active'); p.setAttribute('aria-hidden', 'true'); }); };
    mnav.addEventListener('click', (e) => {
        const d = e.target.closest('[data-drill]');
        if (d) {
            const panel = mnav.querySelector(d.dataset.drill);
            panel.classList.add('is-active'); panel.setAttribute('aria-hidden', 'false'); panel.scrollTop = 0;
            mnav.classList.add('is-drilled');
            setTimeout(() => panel.querySelector('[data-drill-back]')?.focus({ preventScroll: true }), 300);
        }
        if (e.target.closest('[data-drill-back]')) reset();
    });
    document.addEventListener('click', (e) => { if (e.target.closest('[data-toggle="#mobile-nav"]')) setTimeout(reset, 0); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !mnav.hidden) (mnav.classList.contains('is-drilled') ? reset() : mnav.querySelector('[data-toggle]').click()); });
}

// Small header menus (<details data-pop>): close on outside click or Escape.
document.addEventListener('click', (e) => {
    document.querySelectorAll('details[data-pop][open]').forEach((d) => { if (!d.contains(e.target)) d.open = false; });
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.querySelectorAll('details[data-pop][open]').forEach((d) => { d.open = false; d.querySelector('summary')?.focus(); });
});

// Package picker on pricing pages: one package shows at a time; links stay #anchors so it works without JS.
document.querySelectorAll('[data-pkg-switch]').forEach((root) => {
    const tabs = [...root.querySelectorAll('[data-pkg-tab]')];
    const panels = [...root.querySelectorAll('[data-pkg-panel]')];
    if (tabs.length < 2) return;
    const show = (slug, scroll) => {
        tabs.forEach((t) => t.toggleAttribute('aria-current', t.dataset.pkgTab === slug));
        panels.forEach((p) => {
            const on = p.dataset.pkgPanel === slug;
            p.hidden = !on;
            p.classList.toggle('is-in', on);
        });
        const tab = tabs.find((t) => t.dataset.pkgTab === slug);
        const row = tab?.closest('.gx-pick');
        if (row && row.scrollWidth > row.clientWidth) row.scrollTo({ left: tab.offsetLeft - 16, behavior: scroll ? 'smooth' : 'auto' });
        if (scroll) {
            const top = root.querySelector('[data-pkg-top]')?.getBoundingClientRect().top ?? 0;
            if (top < 0) window.scrollBy({ top: top - 96, behavior: 'smooth' });
        }
    };
    tabs.forEach((t) => t.addEventListener('click', (e) => {
        e.preventDefault();
        show(t.dataset.pkgTab, true);
        history.replaceState(null, '', '#pkg-' + t.dataset.pkgTab);
    }));
    const fromHash = location.hash.startsWith('#pkg-') ? location.hash.slice(5) : null;
    show(tabs.some((t) => t.dataset.pkgTab === fromHash) ? fromHash : tabs[0].dataset.pkgTab, false);
});

// Order form on a product's sales page: after a failed submit, bring the form (and its errors) back into view.
document.querySelector('[data-buy-errors]')?.scrollIntoView({ block: 'start' });

// Homepage hero slides: move right to left on their own. The bar under the active name fills, then the next slide comes in.
// Hovering or focusing the hero pauses it; with "reduce motion" on, slides change only when a name is clicked.
document.querySelectorAll('[data-hero-slider]').forEach((root) => {
    const track = root.querySelector('[data-slides-track]');
    const slides = [...track.children];
    const tabs = [...root.querySelectorAll('[data-slide-to]')];
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    // A copy of the first slide at the end lets the last slide hand over to the first while still moving right to left.
    const ghost = slides[0].cloneNode(true);
    ghost.setAttribute('aria-hidden', 'true');
    ghost.inert = true;
    ghost.querySelectorAll('[id]').forEach((el) => el.removeAttribute('id'));
    ghost.querySelectorAll('h1').forEach((h) => { const p = document.createElement('p'); p.className = h.className; p.style.cssText = h.style.cssText; p.innerHTML = h.innerHTML; h.replaceWith(p); });
    track.append(ghost);
    let i = 0;
    const move = (n, animate = true) => {
        track.style.transition = animate && !still ? '' : 'none';
        track.style.transform = `translateX(${-n * 100}%)`;
    };
    const show = (n, animate = true) => {
        i = n;
        const real = n % slides.length;
        move(n, animate);
        slides.forEach((s, k) => { s.inert = k !== real; s.setAttribute('aria-hidden', String(k !== real)); });
        tabs.forEach((t, k) => {
            t.setAttribute('aria-selected', String(k === real));
            const bar = t.querySelector('i');
            bar.style.animation = 'none';
            void bar.offsetWidth;   // restart the fill
            bar.style.animation = '';
        });
    };
    track.addEventListener('transitionend', () => {
        if (i === slides.length) show(0, false);   // landed on the copy: jump to the real first slide unseen
    });
    tabs.forEach((t, k) => {
        t.addEventListener('click', () => show(k));
        t.querySelector('i').addEventListener('animationend', () => { if (!still) show(i + 1); });
    });
    // Swipe on phones
    let x0 = null;
    track.addEventListener('pointerdown', (e) => { x0 = e.clientX; });
    track.addEventListener('pointerup', (e) => {
        if (x0 === null) return;
        const dx = e.clientX - x0;
        x0 = null;
        if (Math.abs(dx) > 50) show(dx < 0 ? i % slides.length + 1 : (i % slides.length - 1 + slides.length) % slides.length);
    });
    root.classList.add('is-live');
});

// Tabs (case studies on the homepage): one panel at a time
document.querySelectorAll('[data-tabs]').forEach((root) => {
    const tabs = [...root.querySelectorAll('[data-tab]')];
    const panels = [...root.querySelectorAll('[data-panel]')];
    tabs.forEach((t) => t.addEventListener('click', () => {
        tabs.forEach((x) => x.setAttribute('aria-selected', String(x === t)));
        panels.forEach((p) => { p.hidden = p.dataset.panel !== t.dataset.tab; });
    }));
});

// Popup campaigns (partials/popups): the first popup that fits this device, its schedule and how often it may show
// appears on its trigger (page load, delay, scroll depth or exit intent). Views and clicks are counted with a beacon.
(() => {
    const popups = [...document.querySelectorAll('[data-popup]')];
    if (!popups.length) return;
    const store = (() => { try { localStorage.setItem('gx-t', '1'); localStorage.removeItem('gx-t'); return localStorage; } catch { return null; } })();
    const mobile = matchMedia('(max-width: 767px)').matches;
    const now = Date.now();
    const seen = (el) => {
        const id = el.dataset.popup, f = el.dataset.frequency;
        if (f === 'always') return false;
        if (f === 'session') { try { return sessionStorage.getItem('gx-popup-' + id) === '1'; } catch { return false; } }
        const at = Number(store?.getItem('gx-popup-' + id) || 0);
        if (!at) return false;
        return f === 'once' || now - at < Number(el.dataset.days || 1) * 864e5;
    };
    const fits = (el) => {
        const d = el.dataset.devices;
        if ((d === 'mobile' && !mobile) || (d === 'desktop' && mobile)) return false;
        if (el.dataset.starts && now < Number(el.dataset.starts)) return false;
        if (el.dataset.ends && now > Number(el.dataset.ends)) return false;
        return !seen(el);
    };
    const el = popups.find(fits);
    if (!el) return;
    const beacon = (type) => {
        const body = new FormData(); body.append('type', type);
        navigator.sendBeacon?.(el.dataset.hit, body) || fetch(el.dataset.hit, { method: 'POST', body, keepalive: true }).catch(() => {});
    };
    const remember = () => {
        const id = el.dataset.popup;
        try { sessionStorage.setItem('gx-popup-' + id, '1'); } catch {}
        store?.setItem('gx-popup-' + id, String(Date.now()));
    };
    let shown = false;
    const show = () => {
        if (shown || document.querySelector('.gx-popup.is-open')) return;
        shown = true;
        el.hidden = false;
        requestAnimationFrame(() => el.classList.add('is-open'));
        if (el.dataset.style === 'modal') document.documentElement.classList.add('overflow-hidden');
        remember();
        beacon('view');
        el.querySelector('[data-popup-close]')?.focus({ preventScroll: true });
    };
    const close = () => {
        el.classList.remove('is-open');
        document.documentElement.classList.remove('overflow-hidden');
        setTimeout(() => { el.hidden = true; }, 250);
    };
    el.addEventListener('click', (e) => {
        if (e.target.closest('[data-popup-close]')) close();
        if (e.target.closest('[data-popup-click]')) beacon('click');
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && el.classList.contains('is-open')) close(); });
    const t = el.dataset.trigger;
    if (t === 'load') show();
    else if (t === 'scroll') {
        const want = Number(el.dataset.scroll || 50) / 100;
        const onScroll = () => {
            const max = document.documentElement.scrollHeight - innerHeight;
            if (max <= 0 || scrollY / max >= want) { removeEventListener('scroll', onScroll); show(); }
        };
        addEventListener('scroll', onScroll, { passive: true });
    } else if (t === 'exit') {
        // Desktop: the pointer leaves through the top of the window. Phones have no such moment: show after 20 s instead.
        if (mobile) setTimeout(show, 20000);
        else document.addEventListener('mouseout', (e) => { if (!e.relatedTarget && e.clientY <= 0) show(); });
    } else setTimeout(show, Number(el.dataset.delay || 0) * 1000);
})();

// Checkout coupon: Enter in the code box applies it (instead of submitting the whole order).
document.querySelectorAll('[data-coupon-input]').forEach((input) => input.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    document.querySelector('[data-coupon-apply]')?.click();
}));
