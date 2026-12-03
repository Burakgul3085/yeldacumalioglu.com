/**
 * Yelda Cumalıoğlu — ön yüz etkileşimleri (bağımlılıksız)
 */
const root = document.documentElement;
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches || root.classList.contains('no-anim');

const store = {
    get(k) { try { return localStorage.getItem(k); } catch { return null; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch { /* özel pencere */ } },
};

/* ---------- Harf harf dizilen başlık ---------- */
document.querySelectorAll('.typeset [data-line]').forEach((line, li) => {
    if (reduced) return;
    const text = line.textContent;
    line.textContent = '';
    line.setAttribute('aria-label', text);
    [...text].forEach((c, i) => {
        const s = document.createElement('span');
        s.className = 'ch';
        s.setAttribute('aria-hidden', 'true');
        s.textContent = c === ' ' ? ' ' : c;
        s.style.animationDelay = `${0.25 + li * 0.35 + i * 0.055}s`;
        line.appendChild(s);
    });
});

/* ---------- Görünürlük animasyonları + sayaçlar ---------- */
const countUp = (el) => {
    if (el.dataset.plain !== undefined || reduced) return;
    const end = parseFloat(el.dataset.count);
    const suffix = el.dataset.suffix || '';
    const plus = el.dataset.plus !== undefined ? '+' : '';
    const locale = root.lang || 'tr';
    let t0 = null;
    const step = (ts) => {
        t0 ??= ts;
        const p = Math.min((ts - t0) / 1800, 1);
        const v = Math.round(end * (1 - Math.pow(1 - p, 3)));
        el.textContent = v.toLocaleString(locale) + (p === 1 ? plus : '') + suffix;
        if (p < 1) requestAnimationFrame(step);
    };
    el.textContent = '0' + suffix;
    requestAnimationFrame(step);
};

const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => {
        if (!e.isIntersecting) return;
        e.target.classList.add('in');
        e.target.querySelectorAll('[data-count]').forEach(countUp);
        io.unobserve(e.target);
    });
}, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

document.querySelectorAll('.fade').forEach((el) => {
    if (el.closest('.hero')) {
        el.style.transitionDelay = `${1.2 + [...el.parentElement.children].indexOf(el) * 0.15}s`;
    }
    io.observe(el);
});

/* ---------- Üst bar ---------- */
const header = document.querySelector('.site-header');
let lastY = 0;
addEventListener('scroll', () => {
    const y = scrollY;
    header?.classList.toggle('scrolled', y > 40);
    header?.classList.toggle('hide', y > 600 && y > lastY && !document.body.classList.contains('menu-open'));
    lastY = y;
}, { passive: true });

/* ---------- Mobil menü ---------- */
const drawer = document.getElementById('drawer');
const toggleMenu = (open) => {
    drawer?.classList.toggle('open', open);
    document.body.classList.toggle('menu-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
    drawer?.setAttribute('aria-hidden', open ? 'false' : 'true');
    if (open) drawer?.querySelector('a')?.focus();
};
document.querySelectorAll('[data-menu-open]').forEach((b) => b.addEventListener('click', () => toggleMenu(true)));
document.querySelectorAll('[data-menu-close]').forEach((b) => b.addEventListener('click', () => toggleMenu(false)));
drawer?.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => toggleMenu(false)));

/* ---------- Arama katmanı ---------- */
const layer = document.getElementById('search-layer');
const openSearch = () => { layer?.classList.add('open'); setTimeout(() => layer?.querySelector('input')?.focus(), 50); };
const closeSearch = () => layer?.classList.remove('open');
document.querySelectorAll('[data-search-open]').forEach((b) => b.addEventListener('click', openSearch));
layer?.addEventListener('click', (e) => { if (e.target === layer) closeSearch(); });
addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { closeSearch(); toggleMenu(false); }
    if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement?.tagName || '')) { e.preventDefault(); openSearch(); }
});

/* ---------- Gece / gündüz (mürekkep yayılması) ---------- */
document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
        const apply = () => { root.dataset.theme = next; store.set('yc-theme', next); };
        if (!document.startViewTransition || reduced) { apply(); return; }
        const r = btn.getBoundingClientRect();
        const x = r.left + r.width / 2, y = r.top + r.height / 2;
        const rad = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
        document.startViewTransition(apply).ready.then(() => {
            root.animate(
                { clipPath: [`circle(0 at ${x}px ${y}px)`, `circle(${rad}px at ${x}px ${y}px)`] },
                { duration: 900, easing: 'cubic-bezier(.7,0,.2,1)', pseudoElement: '::view-transition-new(root)' },
            );
        });
    });
});

/* ---------- Kitap rafı ---------- */
document.querySelectorAll('[data-shelf]').forEach((wrap) => {
    const spines = wrap.querySelectorAll('.spine');
    const panels = wrap.querySelectorAll('[data-panel]');
    const show = (i) => {
        spines.forEach((s, j) => { s.classList.toggle('active', j === i); s.setAttribute('aria-selected', j === i); });
        panels.forEach((p, j) => p.classList.toggle('on', j === i));
    };
    spines.forEach((s, i) => {
        s.addEventListener('mouseenter', () => show(i));
        s.addEventListener('focus', () => show(i));
        s.addEventListener('click', () => show(i));
    });
    show(0);
});

/* ---------- Dönen alıntılar ---------- */
document.querySelectorAll('[data-quotes]').forEach((box) => {
    const items = JSON.parse(box.dataset.quotes || '[]');
    if (!items.length) return;
    const bq = box.querySelector('blockquote');
    const cite = box.querySelector('cite');
    const dots = box.querySelector('.qdots');
    const interval = (parseInt(box.dataset.interval, 10) || 7) * 1000;
    let i = 0, timer;
    const set = (n, user) => {
        i = n;
        bq.innerHTML = items[n].html;
        cite.textContent = items[n].cite;
        if (!reduced) bq.animate([{ opacity: 0, transform: 'translateY(14px)' }, { opacity: 1, transform: 'none' }], { duration: 900, easing: 'cubic-bezier(.2,.7,.1,1)' });
        dots?.querySelectorAll('button').forEach((b, j) => b.classList.toggle('on', j === n));
        if (user) { clearInterval(timer); start(); }
    };
    const start = () => { if (items.length > 1 && !reduced) timer = setInterval(() => set((i + 1) % items.length), interval); };
    if (dots && items.length > 1) {
        items.forEach((q, n) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.setAttribute('aria-label', `${n + 1}`);
            b.addEventListener('click', () => set(n, true));
            dots.appendChild(b);
        });
    }
    set(0);
    start();
});

/* ---------- Kayan şerit (kesintisiz döngü için kopya) ---------- */
document.querySelectorAll('.ribbon .track').forEach((t) => { t.innerHTML += t.innerHTML; t.lastElementChild && [...t.children].slice(t.children.length / 2).forEach((c) => c.setAttribute('aria-hidden', 'true')); });

/* ---------- Arşiv görüntüleyici ---------- */
document.querySelectorAll('[data-viewer]').forEach((v) => {
    const main = v.querySelector('[data-main]');
    v.querySelectorAll('[data-thumb]').forEach((b) => b.addEventListener('click', () => {
        v.querySelectorAll('[data-thumb]').forEach((x) => x.classList.remove('on'));
        b.classList.add('on');
        main.innerHTML = b.querySelector('template').innerHTML;
    }));
});

/* ---------- Çerez onayı + analiz ---------- */
const cookie = document.getElementById('cookie');
const loadAnalytics = () => {
    const id = document.body.dataset.ga;
    if (!id || window.__ga) return;
    window.__ga = true;
    const s = document.createElement('script');
    s.async = true;
    s.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(id)}`;
    document.head.appendChild(s);
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { window.dataLayer.push(arguments); };
    window.gtag('js', new Date());
    window.gtag('config', id, { anonymize_ip: true });
};
const consent = store.get('yc-consent');
if (consent === 'all') loadAnalytics();
if (!consent && cookie) setTimeout(() => cookie.classList.add('show'), 1500);
cookie?.querySelector('[data-accept]')?.addEventListener('click', () => { store.set('yc-consent', 'all'); cookie.classList.remove('show'); loadAnalytics(); });
cookie?.querySelector('[data-decline]')?.addEventListener('click', () => { store.set('yc-consent', 'essential'); cookie.classList.remove('show'); });

// Footer: başa dön
document.querySelectorAll('[data-to-top]').forEach((a) => a.addEventListener('click', (e) => {
    e.preventDefault();
    window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
}));
