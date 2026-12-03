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

/* ---------- 3D kitap rafı ---------- */
document.querySelectorAll('[data-shelf]').forEach((wrap) => {
    const books = [...wrap.querySelectorAll('.book3d')];
    const panels = [...wrap.querySelectorAll('[data-panel]')];
    const scene = wrap.querySelector('[data-shelf-scene]');
    const current = wrap.querySelector('[data-shelf-current]');
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const delay = Number(wrap.dataset.autoplay || 0);
    let index = -1;
    let timer = null;
    let visible = false;
    let touched = false;

    const pad = (n) => String(n).padStart(2, '0');

    const show = (i, focus = false) => {
        i = (i + books.length) % books.length;
        if (i === index) return;
        index = i;
        books.forEach((b, j) => {
            const on = j === i;
            b.classList.toggle('active', on);
            b.classList.toggle('lean', j === i + 1);
            b.setAttribute('aria-selected', on);
            b.tabIndex = on ? 0 : -1;
        });
        panels.forEach((p, j) => {
            const on = j === i;
            p.hidden = !on;
            p.classList.toggle('on', on);
            if (on) p.querySelectorAll('[data-count]').forEach((el) => typeof countUp === 'function' && countUp(el));
        });
        if (current) current.textContent = pad(i + 1);
        if (focus) books[i].focus({ preventScroll: true });
        // Mobilde seçilen kitabı görünür alana kaydır
        if (scene && scene.scrollWidth > scene.clientWidth) {
            const b = books[i];
            scene.scrollTo({ left: b.offsetLeft - scene.clientWidth / 2 + b.offsetWidth / 2, behavior: reduce ? 'auto' : 'smooth' });
        }
    };

    const stop = () => { clearInterval(timer); timer = null; };
    const start = () => {
        stop();
        if (!delay || reduce || touched || !visible) return;
        timer = setInterval(() => show(index + 1), delay);
    };
    const userPick = (i, focus) => { touched = true; stop(); show(i, focus); };

    books.forEach((b, i) => {
        b.addEventListener('click', () => userPick(i));
        b.addEventListener('keydown', (e) => {
            const map = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
            if (e.key in map) { e.preventDefault(); userPick(index + map[e.key], true); }
            if (e.key === 'Home') { e.preventDefault(); userPick(0, true); }
            if (e.key === 'End') { e.preventDefault(); userPick(books.length - 1, true); }
        });
    });
    wrap.querySelector('[data-shelf-prev]')?.addEventListener('click', () => userPick(index - 1));
    wrap.querySelector('[data-shelf-next]')?.addEventListener('click', () => userPick(index + 1));

    // Yalnızca ekrandayken kendi kendine çevir
    new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; visible ? start() : stop(); }, { threshold: .35 }).observe(wrap);

    // Fareyle ışık ve hafif paralaks
    if (scene && !reduce && matchMedia('(hover: hover)').matches) {
        let raf = 0;
        scene.addEventListener('pointermove', (e) => {
            cancelAnimationFrame(raf);
            raf = requestAnimationFrame(() => {
                const r = scene.getBoundingClientRect();
                const x = (e.clientX - r.left) / r.width;
                const y = (e.clientY - r.top) / r.height;
                scene.style.setProperty('--lx', `${(x * 100).toFixed(1)}%`);
                scene.style.setProperty('--ly', `${(20 + y * 60).toFixed(1)}%`);
                scene.style.setProperty('--ry', `${(-9 + (x - .5) * 6).toFixed(2)}deg`);
                scene.style.setProperty('--rx', `${(-3 + (y - .5) * -3).toFixed(2)}deg`);
            });
        });
        scene.addEventListener('pointerleave', () => {
            ['--lx', '--ly', '--ry', '--rx'].forEach((p) => scene.style.removeProperty(p));
        });
    }

    show(0);
});
/* ---------- Abajur: ışık sözün üstüne düşer ---------- */
document.querySelectorAll('[data-lamp]').forEach((sec) => {
    const lamp = sec.querySelector('.lamp');
    const mouth = sec.querySelector('.lamp-mouth');
    const cord = sec.querySelector('.lamp-cord');
    const right = sec.classList.contains('lamp-right');
    const KEY = 'yc-lamp';
    let raf = 0;

    // Kelimeleri tek tek sarar ki her biri kendi ışığını alsın
    const wrapWords = (el) => {
        const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
        const nodes = [];
        while (walker.nextNode()) if (walker.currentNode.nodeValue.trim()) nodes.push(walker.currentNode);
        nodes.forEach((n) => {
            const frag = document.createDocumentFragment();
            n.nodeValue.split(/(\s+)/).forEach((part) => {
                if (!part) return;
                if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(part)); return; }
                const s = document.createElement('span');
                s.className = 'lw';
                s.textContent = part;
                frag.appendChild(s);
            });
            n.parentNode.replaceChild(frag, n);
        });
    };

    const layout = () => {
        const bq = sec.querySelector('blockquote');
        if (!bq || !mouth) return;
        const sr = sec.getBoundingClientRect();
        const mr = mouth.getBoundingClientRect();
        const br = bq.getBoundingClientRect();
        if (!sr.width || !br.width) return;
        const M = { x: mr.left - sr.left, y: mr.top - sr.top };
        const T = { x: br.left - sr.left + br.width * (right ? 0.6 : 0.4), y: br.top - sr.top + br.height * 0.52 };
        const dx = T.x - M.x, dy = T.y - M.y;
        const dist = Math.hypot(dx, dy);
        const ang = Math.atan2(dy, dx) * 180 / Math.PI - 90;
        const s = sec.style;
        s.setProperty('--mx', `${M.x}px`);
        s.setProperty('--my', `${M.y}px`);
        s.setProperty('--tx', `${T.x}px`);
        s.setProperty('--ty', `${T.y}px`);
        s.setProperty('--ang', `${ang}deg`);
        s.setProperty('--len', `${dist * 1.45}px`);
        s.setProperty('--spread', `${Math.max(520, Math.min(dist * 1.25, br.width * 1.15))}px`);

        // Her kelimenin aydınlığı: ışığın odağına uzaklığa göre
        const F = { x: M.x + dx * 0.82, y: M.y + dy * 0.82 };
        const R = Math.max(br.width * 0.95, 420);
        sec.querySelectorAll('.lw').forEach((w) => {
            const r = w.getBoundingClientRect();
            const cx = r.left - sr.left + r.width / 2, cy = r.top - sr.top + r.height / 2;
            const l = Math.max(0, 1 - Math.hypot(cx - F.x, cy - F.y) / R);
            w.style.setProperty('--l', (0.18 + 0.82 * l ** 1.1).toFixed(2));
        });
    };
    const schedule = () => { cancelAnimationFrame(raf); raf = requestAnimationFrame(layout); };

    const flicker = () => {
        if (reduced || sec.classList.contains('lamp-off')) return;
        sec.classList.remove('lamp-flicker');
        void sec.offsetWidth;
        sec.classList.add('lamp-flicker');
        setTimeout(() => sec.classList.remove('lamp-flicker'), 750);
    };

    // Söz değişince alıntı bloğu bunu çağırır
    sec.lampRelight = (changed) => {
        const bq = sec.querySelector('blockquote');
        if (bq) wrapWords(bq);
        const mark = sec.querySelector('.mark');
        mark?.classList.add('lw');
        if (changed) flicker();
        schedule();
    };

    const setOn = (on, save) => {
        sec.classList.toggle('lamp-off', !on);
        cord?.setAttribute('aria-pressed', String(on));
        if (save) { try { localStorage.setItem(KEY, on ? '1' : '0'); } catch (e) { /* depolama kapalı */ } }
    };
    try { if (localStorage.getItem(KEY) === '0') setOn(false); } catch (e) { /* depolama kapalı */ }

    cord?.addEventListener('click', () => {
        lamp.classList.add('pull');
        setTimeout(() => lamp.classList.remove('pull'), 380);
        const on = sec.classList.contains('lamp-off');
        setTimeout(() => { setOn(on, true); if (on) flicker(); }, 160);
    });

    window.addEventListener('resize', schedule, { passive: true });
    document.fonts?.ready.then(schedule);
    if ('ResizeObserver' in window) new ResizeObserver(schedule).observe(sec);
    sec.lampRelight(false);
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
        box.closest('[data-lamp]')?.lampRelight?.(user !== undefined || timer !== undefined);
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
