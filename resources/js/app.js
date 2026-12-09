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

/* ---------- Künye: rulo sayaç (matbaa numaratörü gibi rakamlar döner) ---------- */
document.querySelectorAll('[data-odo]').forEach((el) => {
    const text = el.textContent.trim();
    el.closest('.cx-value')?.setAttribute('aria-label', el.closest('.cx-value').textContent.replace(/\s+/g, ' ').trim());
    if (reduced) return;
    el.textContent = '';
    el.setAttribute('aria-hidden', 'true');
    let j = 0;
    [...text].forEach((c) => {
        if (!/\d/.test(c)) {
            const sep = document.createElement('span');
            sep.className = 'odo-sep';
            sep.textContent = c;
            el.appendChild(sep);
            return;
        }
        const d = +c;
        const col = document.createElement('span');
        col.className = 'odo-col';
        const strip = document.createElement('span');
        strip.className = 'odo-strip';
        strip.textContent = '';
        for (let k = 0; k <= 10 + d; k++) {
            const s = document.createElement('span');
            s.textContent = k % 10;
            strip.appendChild(s);
        }
        strip.style.setProperty('--n', 10 + d);
        strip.style.setProperty('--j', j++);
        col.appendChild(strip);
        el.appendChild(col);
    });
    el.classList.add('odo');
});

/* ---------- Künye: imleci izleyen yumuşak ışık ---------- */
document.querySelectorAll('.colophon.cx').forEach((box) => {
    if (reduced || !matchMedia('(hover: hover)').matches) return;
    let raf = 0, x = 0, y = 0;
    box.addEventListener('pointermove', (ev) => {
        const r = box.getBoundingClientRect();
        x = ev.clientX - r.left; y = ev.clientY - r.top;
        if (raf) return;
        raf = requestAnimationFrame(() => { raf = 0; box.style.setProperty('--sx', `${x}px`); box.style.setProperty('--sy', `${y}px`); });
    });
});

/* ---------- Footer: slogan kelimeleri + kalem çizgisi ---------- */
document.querySelectorAll('[data-motto]').forEach((m) => {
    let w = 0;
    const wrap = (node) => {
        [...node.childNodes].forEach((n) => {
            if (n.nodeType === 3) {
                const frag = document.createDocumentFragment();
                n.textContent.split(/(\s+)/).forEach((part) => {
                    if (!part) return;
                    if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(part)); return; }
                    const outer = document.createElement('span');
                    outer.className = 'mw';
                    const inner = document.createElement('span');
                    inner.style.setProperty('--w', w++);
                    inner.textContent = part;
                    outer.appendChild(inner);
                    frag.appendChild(outer);
                });
                n.replaceWith(frag);
            } else if (n.nodeType === 1) wrap(n);
        });
    };
    if (!reduced) wrap(m);
    m.querySelectorAll('em').forEach((em) => {
        em.style.setProperty('--pen-delay', `${0.25 + w * 0.07 + 0.5}s`);
        em.insertAdjacentHTML('beforeend', '<svg class="pen-line" viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true"><path pathLength="100" d="M2 6.5C20 3.8 38 3.2 55 4.6c14 1.1 27 2.6 43-.6"/></svg>');
    });
});

/* ---------- Footer: mühür kaydırmayla döner, başa dön halkası ilerlemeyi gösterir ---------- */
(() => {
    const ring = document.querySelector('.seal-ring');
    const tt = document.querySelector('.tt-ring');
    const sign = document.querySelector('.foot-sign');
    if (!sign || (!ring && !tt)) return;
    let on = false, raf = 0;
    const paint = () => {
        raf = 0;
        const max = document.documentElement.scrollHeight - innerHeight;
        const y = scrollY;
        if (tt) tt.style.setProperty('--p', max > 0 ? Math.min(1, y / max).toFixed(4) : 1);
        if (ring && !reduced) ring.style.setProperty('--rot', `${(y * 0.06) % 360}deg`);
    };
    new IntersectionObserver(([en]) => { on = en.isIntersecting; if (on) paint(); }, { rootMargin: '200px 0px' }).observe(sign);
    addEventListener('scroll', () => { if (on && !raf) raf = requestAnimationFrame(paint); }, { passive: true });
})();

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
const progress = header?.querySelector('.hd-progress');
let lastY = 0;
let progTick = 0;
// okuma ilerlemesi: kaydırmaya göre yaldız çizgi soldan dolar (yalnızca transform)
const paintProgress = () => {
    progTick = 0;
    const max = document.documentElement.scrollHeight - innerHeight;
    progress.style.transform = `scaleX(${max > 0 ? Math.min(1, Math.max(0, scrollY / max)) : 0})`;
};
const onScroll = () => {
    const y = scrollY;
    header?.classList.toggle('scrolled', y > 40);
    header?.classList.toggle('hide', y > 600 && y > lastY && !document.body.classList.contains('menu-open'));
    lastY = y;
    if (progress && !progTick) progTick = requestAnimationFrame(paintProgress);
};
addEventListener('scroll', onScroll, { passive: true });
addEventListener('resize', () => { if (progress && !progTick) progTick = requestAnimationFrame(paintProgress); }, { passive: true });
onScroll();

/* aktif sayfa elması: üstüne gelinen bağlantının altına kayar, ayrılınca bulunulan sayfaya döner */
const navEl = header?.querySelector('.nav');
const gem = navEl?.querySelector('.nav-gem');
if (gem) {
    const current = navEl.querySelector('a[aria-current="page"]');
    const place = (a) => {
        if (!a) { gem.classList.remove('on'); return; }
        const x = `${a.offsetLeft + a.offsetWidth / 2 - 2.5}px`;
        if (!gem.classList.contains('on')) {
            // görünmüyorken kaymadan yerine konur, sonra belirir
            gem.style.transition = 'opacity .35s ease';
            gem.style.setProperty('--gx', x);
            void gem.offsetWidth;
            gem.style.transition = '';
            gem.classList.add('on');
            return;
        }
        gem.style.setProperty('--gx', x);
    };
    navEl.querySelectorAll('a').forEach((a) => {
        a.addEventListener('mouseenter', () => place(a));
        a.addEventListener('focus', () => place(a));
    });
    navEl.addEventListener('mouseleave', () => place(current));
    navEl.addEventListener('focusout', (e) => { if (!navEl.contains(e.relatedTarget)) place(current); });
    const reset = () => { gem.classList.remove('on'); place(current); };
    reset();
    document.fonts?.ready.then(reset);
    new ResizeObserver(reset).observe(navEl);
}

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

/* ---------- Arama katmanı: canlı öneriler, klavyeyle gezinme, son aramalar ---------- */
const layer = document.getElementById('search-layer');
let openSearch = () => {};
let closeSearch = () => {};
if (layer) {
    const input = layer.querySelector('#global-q');
    const form = layer.querySelector('.sl-form');
    const clearB = layer.querySelector('.sl-clear');
    const start = layer.querySelector('.sl-start');
    const box = layer.querySelector('.sl-results');
    const recentWrap = layer.querySelector('.sl-recent');
    const recentList = recentWrap.querySelector('.sl-chips');
    const L = layer.dataset;
    const RKEY = 'yc-recent-search';
    const escH = (t) => String(t ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    // sunucudaki katlamanın aynısı: Türkçe harf ve büyük/küçük harf duyarsız, uzunluğu korur
    const FOLD = { İ: 'i', I: 'ı', Ç: 'ç', Ğ: 'ğ', Ö: 'ö', Ş: 'ş', Ü: 'ü', Â: 'â', Î: 'î', Û: 'û' };
    const PLAIN = { ı: 'i', ç: 'c', ğ: 'g', ö: 'o', ş: 's', ü: 'u', â: 'a', î: 'i', û: 'u', á: 'a', à: 'a', ä: 'a', é: 'e', è: 'e', ê: 'e', ë: 'e', í: 'i', ï: 'i', ó: 'o', ò: 'o', ô: 'o', ú: 'u', ù: 'u', ñ: 'n', ß: 's', '’': "'" };
    const fold = (s) => [...String(s)].map((ch) => { const a = FOLD[ch] ?? ch.toLowerCase(); return [...a].length === 1 ? (PLAIN[a] ?? a) : ch; }).join('');
    const mark = (text, q) => {
        const chars = [...String(text ?? '')];
        const f = [...fold(chars.join(''))];
        const on = new Array(chars.length).fill(false);
        fold(q).split(/\s+/).filter((t) => t.length >= 2).forEach((t) => {
            const T = [...t];
            for (let i = 0; i <= f.length - T.length; i++) {
                if (T.every((c, j) => f[i + j] === c)) for (let j = 0; j < T.length; j++) on[i + j] = true;
            }
        });
        let out = '', open = false;
        chars.forEach((c, i) => {
            if (on[i] && !open) { out += '<mark>'; open = true; } else if (!on[i] && open) { out += '</mark>'; open = false; }
            out += escH(c);
        });
        return out + (open ? '</mark>' : '');
    };
    const ICONS = {
        pages: '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
        story: '<path d="M4 5.5C6.5 4 9.5 4 12 5.5 14.5 4 17.5 4 20 5.5V19c-2.5-1.5-5.5-1.5-8 0-2.5-1.5-5.5-1.5-8 0z"/><path d="M12 5.5V19"/>',
        books: '<path d="M5 4h4v16H5zM10 4h4v16h-4z"/><path d="M15.5 4.6l3.8-1 3.7 15.5-3.8 1z"/>',
        imprints: '<path d="M4 20h16M6 20V9l6-5 6 5v11"/><path d="M10 20v-6h4v6"/>',
        posts: '<path d="M4 20l1.5-5L16 4.5l3.5 3.5L9 18.5z"/><path d="M14 6.5l3.5 3.5"/>',
        archive: '<rect x="3.5" y="5" width="17" height="14" rx="1"/><circle cx="9" cy="10" r="1.8"/><path d="M20.5 16l-5-5-8 8"/>',
        albums: '<rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 3v18"/>',
        events: '<rect x="3.5" y="5" width="17" height="15" rx="1"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        press: '<path d="M4 5h13v14H6a2 2 0 0 1-2-2z"/><path d="M17 9h3v8a2 2 0 0 1-2 2M7.5 9h6M7.5 12.5h6M7.5 16h4"/>',
        people: '<circle cx="12" cy="8.5" r="3.5"/><path d="M5 20c.8-3.6 3.6-5.5 7-5.5s6.2 1.9 7 5.5"/>',
    };
    const icon = (g) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.1" aria-hidden="true">${ICONS[g] || ICONS.pages}</svg>`;

    /* son aramalar (yalnızca bu tarayıcıda) */
    const recent = { get: () => { try { return JSON.parse(store.get(RKEY) || '[]'); } catch { return []; } } };
    const saveRecent = (q) => {
        q = q.trim(); if (q.length < 2) return;
        const list = [q, ...recent.get().filter((x) => fold(x) !== fold(q))].slice(0, 6);
        store.set(RKEY, JSON.stringify(list));
    };
    const paintRecent = () => {
        const list = recent.get();
        recentWrap.hidden = !list.length;
        recentList.innerHTML = list.map((q) => `<li><button type="button" class="sl-chip" data-q="${escH(q)}">${escH(q)}</button></li>`).join('');
    };
    recentList.addEventListener('click', (e) => { const b = e.target.closest('[data-q]'); if (b) { input.value = b.dataset.q; onInput(true); input.focus(); } });
    layer.querySelector('.sl-recent-clear').addEventListener('click', () => { store.set(RKEY, '[]'); paintRecent(); input.focus(); });

    /* sonuçlar */
    let active = -1;
    let seq = 0;
    let timer = 0;
    let last = '';
    const cache = new Map();
    const opts = () => [...box.querySelectorAll('.sl-item, .sl-all')];
    const setActive = (i) => {
        const list = opts();
        if (!list.length) { active = -1; return; }
        active = (i + list.length) % list.length;
        list.forEach((el, k) => { el.classList.toggle('is-active', k === active); el.setAttribute('aria-selected', k === active ? 'true' : 'false'); });
        list[active].scrollIntoView({ block: 'nearest' });
        input.setAttribute('aria-activedescendant', list[active].id);
    };
    const showStart = () => {
        box.hidden = true; box.innerHTML = ''; start.hidden = false; active = -1;
        input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant');
        paintRecent();
    };
    const render = (d, q) => {
        start.hidden = true; box.hidden = false; active = -1;
        input.setAttribute('aria-expanded', 'true');
        if (!d.total) {
            box.innerHTML = `<div class="sl-none"><p>${escH(L.lNone.replace(':q', q))}</p><small>${escH(L.lNoneHint)}</small></div>`;
            start.hidden = false; // boş sonuçta sayfa kısayolları altta kalır
            return;
        }
        let n = 0;
        box.innerHTML = `<div class="sl-meta">${escH(L.lCount.replace(':count', d.total))}</div>` + d.groups.map((g, gi) => `
            <section class="sl-group" style="--g:${gi}">
                <h3 class="sl-gh"><span>${escH(g.label)}</span><i>${g.count}</i></h3>
                <ul>${g.items.map((it) => `
                    <li><a class="sl-item" id="sl-o${n++}" role="option" aria-selected="false" href="${escH(it.url)}"${/^https?:/.test(it.url) && !it.url.startsWith(location.origin) ? ' target="_blank" rel="noopener"' : ''}>
                        <span class="sl-th${it.img ? '' : ' is-ico'}">${it.img ? `<img src="${escH(it.img)}" alt="" loading="lazy" decoding="async">` : icon(g.key)}</span>
                        <span class="sl-tx">
                            <b>${mark(it.title, q)}</b>
                            ${it.snippet ? `<small class="sl-snip">${mark(it.snippet, q)}</small>` : (it.sub ? `<small>${mark(it.sub, q)}</small>` : '')}
                        </span>
                        <span class="sl-arr" aria-hidden="true">→</span>
                    </a></li>`).join('')}
                </ul>
            </section>`).join('') +
            `<a class="sl-all" id="sl-o${n}" role="option" aria-selected="false" href="${escH(d.all)}">${escH(L.lAll.replace(':q', q))} <span>${d.total}</span> <svg viewBox="0 0 26 10" fill="none" stroke="currentColor" aria-hidden="true"><path d="M0 5h25M21 1l4 4-4 4"/></svg></a>`;
        box.querySelectorAll('.sl-item, .sl-all').forEach((a) => a.addEventListener('click', () => saveRecent(q)));
    };
    const fetchQ = async (q) => {
        const key = fold(q);
        if (cache.has(key)) return cache.get(key);
        const r = await fetch(`${L.suggest}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
        if (!r.ok) throw new Error(r.status);
        const d = await r.json();
        cache.set(key, d);
        return d;
    };
    const onInput = (now = false) => {
        const q = input.value.trim();
        clearB.hidden = !input.value;
        clearTimeout(timer);
        if (q.length < 2) { last = ''; layer.classList.remove('is-busy'); showStart(); return; }
        if (q === last) return;
        timer = setTimeout(async () => {
            const my = ++seq;
            layer.classList.add('is-busy');
            try {
                const d = await fetchQ(q);
                if (my !== seq) return;
                last = q;
                render(d, q);
            } catch { /* ağ hatasında form yine arama sayfasına gider */ } finally { if (my === seq) layer.classList.remove('is-busy'); }
        }, now ? 0 : 170);
    };
    input.addEventListener('input', () => onInput());
    clearB.addEventListener('click', () => { input.value = ''; onInput(true); input.focus(); });
    input.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
    });
    form.addEventListener('submit', (e) => {
        const q = input.value.trim();
        const list = opts();
        if (active >= 0 && list[active]) { e.preventDefault(); saveRecent(q); list[active].click(); return; }
        if (q.length < 2) { e.preventDefault(); return; }
        saveRecent(q);
        // sayfa adı yazıldıysa doğrudan o sayfa
        const d = cache.get(fold(q));
        if (d?.exact) { e.preventDefault(); location.href = d.exact; }
    });

    /* aç / kapat: odak katmanda kalır, kapanınca açan düğmeye döner */
    let opener = null;
    openSearch = () => {
        if (layer.classList.contains('open')) return;
        opener = document.activeElement;
        paintRecent();
        layer.classList.add('open');
        layer.setAttribute('aria-hidden', 'false');
        root.classList.add('lb-lock');
        setTimeout(() => { input.focus(); input.select(); }, 60);
    };
    closeSearch = () => {
        if (!layer.classList.contains('open')) return;
        layer.classList.remove('open');
        layer.setAttribute('aria-hidden', 'true');
        root.classList.remove('lb-lock');
        opener?.focus?.({ preventScroll: true });
    };
    layer.querySelectorAll('[data-search-close]').forEach((b) => b.addEventListener('click', closeSearch));
    layer.addEventListener('keydown', (e) => {
        if (e.key !== 'Tab') return;
        const f = [...layer.querySelectorAll('input, button:not([hidden]), a[href]')].filter((el) => el.offsetParent !== null);
        if (!f.length) return;
        if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
        else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
    });
}
document.querySelectorAll('[data-search-open]').forEach((b) => b.addEventListener('click', () => openSearch()));
addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { closeSearch(); toggleMenu(false); }
    const typing = /input|textarea|select/i.test(document.activeElement?.tagName || '') || document.activeElement?.isContentEditable;
    if ((e.key === '/' && !typing) || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) { e.preventDefault(); openSearch(); }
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
    const cord = sec.querySelector('.lamp-cord');
    const right = sec.classList.contains('lamp-right');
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

    // SVG düzlemi 300×800; başlığın mafsalı (190,122), ağız merkezi yerelde (0,88)
    const head = sec.querySelector('.lamp-head');
    const string = sec.querySelector('.lamp-string');
    const bead = sec.querySelector('.lamp-bead');
    const PIV = { x: 190, y: 122 };
    const rad = (d) => d * Math.PI / 180;

    const wide = window.matchMedia('(min-width: 901px)');
    let settle = 0;
    const layout = () => {
        const bq = sec.querySelector('blockquote');
        if (!bq || !lamp || !head) return;
        const sr = sec.getBoundingClientRect();
        const lr = lamp.getBoundingClientRect();
        const br = bq.getBoundingClientRect();
        if (!sr.width || !br.width || !lr.height) return;
        // Lamba sözün dışında durur: önce lamba kenara kayar, yer kalmazsa söz daralır
        // (başlık, gövde genişliğinin ~1.3 katına uzanır)
        if (wide.matches) {
            const reach = lr.width * 1.3, gap = 28;
            const x = Math.round(Math.max(-24, sr.width / 2 - 550 - gap - reach));
            const qmax = Math.min(1100, Math.max(480, Math.round(sr.width - 2 * (x + reach + gap))));
            const curX = parseFloat(sec.style.getPropertyValue('--lamp-x'));
            const curQ = parseFloat(sec.style.getPropertyValue('--q-max')) || 0;
            if (curX !== x || Math.abs(curQ - qmax) > 8) {
                sec.style.setProperty('--lamp-x', `${x}px`);
                sec.style.setProperty('--q-max', `${qmax}px`);
                if (++settle < 6) return schedule();
            }
            settle = 0;  // kararlı (ya da 6 denemede yakınsadı): ışığı yerleştir
        } else if (sec.style.getPropertyValue('--q-max')) {
            sec.style.removeProperty('--q-max'); sec.style.removeProperty('--lamp-x'); return schedule();
        }
        const k = lr.height / 800;
        // SVG noktasını bölüm koordinatına çevir (sağdaki lamba aynalı)
        const toSec = (x, y) => ({ x: lr.left - sr.left + (right ? 300 - x : x) * k, y: lr.top - sr.top + y * k });

        // Işığın düşeceği nokta: sözün lambaya yakın üçte biri, ortası
        const T = { x: br.left - sr.left + br.width * (right ? 0.62 : 0.38), y: br.top - sr.top + br.height * 0.55 };
        const P = toSec(PIV.x, PIV.y);
        let vx = T.x - P.x; const vy = T.y - P.y;
        if (right) vx = -vx;
        // Başlık açısı: yerel aşağı yönü hedefe çevir, doğal aralıkta tut
        const th = Math.max(-78, Math.min(-22, -Math.atan2(vx, vy) * 180 / Math.PI));
        head.setAttribute('transform', `translate(${PIV.x} ${PIV.y}) rotate(${th.toFixed(1)})`);
        const c = Math.cos(rad(th)), s = Math.sin(rad(th));
        const local = (x, y) => ({ x: PIV.x + x * c - y * s, y: PIV.y + x * s + y * c });

        // Çekme ipi: başlığın alt (gövde tarafı) köşesinden sarkar
        const corner = local(-50, 86);
        string?.setAttribute('x1', corner.x.toFixed(1)); string?.setAttribute('y1', corner.y.toFixed(1));
        string?.setAttribute('x2', corner.x.toFixed(1)); string?.setAttribute('y2', (corner.y + 72).toFixed(1));
        bead?.setAttribute('cx', corner.x.toFixed(1)); bead?.setAttribute('cy', (corner.y + 77).toFixed(1));
        if (cord) { cord.style.left = `${corner.x / 3}%`; cord.style.top = `${(corner.y + 77) / 8}%`; }

        // Huzme: kaynak başlığın içinde (ağzın biraz gerisinde), yön başlığın ekseni
        const src = toSec(local(0, 30).x, local(0, 30).y);
        const mouth = toSec(local(0, 88).x, local(0, 88).y);
        const ax = mouth.x - src.x, ay = mouth.y - src.y;
        const alen = Math.hypot(ax, ay) || 1;
        const reach = Math.hypot(T.x - src.x, T.y - src.y) * 1.6;
        const st = sec.style;
        st.setProperty('--mx', `${src.x}px`);
        st.setProperty('--my', `${src.y}px`);
        st.setProperty('--tx', `${T.x}px`);
        st.setProperty('--ty', `${T.y}px`);
        st.setProperty('--ang', `${Math.atan2(ay / alen, ax / alen) * 180 / Math.PI - 90}deg`);
        st.setProperty('--len', `${reach}px`);
        st.setProperty('--spread', `${reach * 2}px`);

        // Her kelimenin aydınlığı: ışığın odağına uzaklığa göre
        const R = Math.max(br.width * 0.95, 420);
        sec.querySelectorAll('.lw').forEach((w) => {
            const r = w.getBoundingClientRect();
            const cx = r.left - sr.left + r.width / 2, cy = r.top - sr.top + r.height / 2;
            const l = Math.max(0, 1 - Math.hypot(cx - T.x, cy - T.y) / R);
            w.style.setProperty('--l', (0.2 + 0.8 * l ** 1.1).toFixed(2));
        });
    };    const schedule = () => { cancelAnimationFrame(raf); raf = requestAnimationFrame(layout); };
    // Yumuşak geçiş yalnızca aç/kapa ve söz değişiminde; kaydırmada ışık anında izler
    let fadeT = 0;
    sec.fade = () => { sec.classList.add('lamp-anim'); clearTimeout(fadeT); fadeT = setTimeout(() => sec.classList.remove('lamp-anim'), 1000); };

    // Söz değişince alıntı bloğu bunu çağırır: kelimeleri sarar, ışığı yeniden hesaplar
    sec.lampRelight = () => {
        const bq = sec.querySelector('blockquote');
        if (bq) wrapWords(bq);
        sec.querySelector('.mark')?.classList.add('lw');
        layout();
    };

    // Çekme ipi: anında aç/kapat. Her sayfa açılışında lamba yanık başlar.
    cord?.addEventListener('click', () => {
        sec.fade?.();
        lamp.classList.add('pull');
        setTimeout(() => lamp.classList.remove('pull'), 360);
        const on = sec.classList.toggle('lamp-off') === false;
        cord.setAttribute('aria-pressed', String(on));
    });
    window.addEventListener('resize', schedule, { passive: true });
    // toz zerreleri yalnızca bölüm ekrandayken uçuşur
    if ('IntersectionObserver' in window) new IntersectionObserver(([en]) => sec.classList.toggle('lamp-away', !en.isIntersecting)).observe(sec);
    document.fonts?.ready.then(schedule);
    if ('ResizeObserver' in window) new ResizeObserver(schedule).observe(sec);
    sec.lampRelight();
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
    const lampSec = box.closest('[data-lamp]');
    let swap = 0;
    const render = (n) => {
        bq.innerHTML = items[n].html;
        cite.textContent = items[n].cite;
        lampSec?.lampRelight?.();
    };
    const set = (n, user, first) => {
        i = n;
        dots?.querySelectorAll('button').forEach((b, j) => b.classList.toggle('on', j === n));
        if (user) { clearInterval(timer); start(); }
        if (first) { render(n); return; }
        if (lampSec) {
            // Abajur: ışık yavaşça kısılır, söz kaybolur → yeni söz gelir, ışık yavaşça açılır
            const token = ++swap;
            lampSec.fade?.();
            lampSec.classList.add('lamp-dim');
            setTimeout(() => {
                if (token !== swap) return;
                render(n);
                requestAnimationFrame(() => requestAnimationFrame(() => { if (token === swap) { lampSec.fade?.(); lampSec.classList.remove('lamp-dim'); } }));
            }, reduced ? 200 : 850);
            return;
        }
        render(n);
        if (!reduced) bq.animate([{ opacity: 0, transform: 'translateY(14px)' }, { opacity: 1, transform: 'none' }], { duration: 900, easing: 'cubic-bezier(.2,.7,.1,1)' });
    };
    // ekranda değilken ya da sekme arka plandayken söz değişmez (gereksiz yeniden çizim olmasın)
    let inView = true;
    if ('IntersectionObserver' in window) new IntersectionObserver(([en]) => { inView = en.isIntersecting; }).observe(box);
    const start = () => { if (items.length > 1 && !reduced) timer = setInterval(() => { if (inView && !document.hidden) set((i + 1) % items.length); }, interval); };
    if (dots && items.length > 1) {
        items.forEach((q, n) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.setAttribute('aria-label', `${n + 1}`);
            b.addEventListener('click', () => set(n, true));
            dots.appendChild(b);
        });
    }
    set(0, false, true);
    start();
});

/* ---------- Kayan şerit (kesintisiz döngü için kopya) ---------- */
document.querySelectorAll('.ribbon:not([data-ribbon]) .track').forEach((t) => { t.innerHTML += t.innerHTML; t.lastElementChild && [...t.children].slice(t.children.length / 2).forEach((c) => c.setAttribute('aria-hidden', 'true')); });

/* ---------- Yayınevi logo şeridi: kesintisiz, görünürken akar, üzerine gelince yavaşça durur ---------- */
document.querySelectorAll('[data-ribbon]').forEach((rb) => {
    const track = rb.querySelector('[data-track]');
    if (!track) return;
    if (reduced) { rb.classList.add('static'); return; }
    const speed = parseFloat(rb.dataset.speed) || 42; // px/sn
    const original = [...track.children];
    let anim = null, visible = false, hovering = false, rateRaf = 0;

    const cloneSet = () => original.forEach((el) => {
        const c = el.cloneNode(true);
        c.setAttribute('aria-hidden', 'true');
        if (c.tagName === 'A') c.tabIndex = -1;
        c.querySelectorAll('img').forEach((img) => { img.alt = ''; img.loading = 'eager'; });
        track.appendChild(c);
    });

    const build = () => {
        anim?.cancel();
        // yalnızca özgün öğeleri bırak, sonra ekranı dolduracak kadar çoğalt
        [...track.children].forEach((el) => { if (!original.includes(el)) el.remove(); });
        const unit = track.scrollWidth;
        if (!unit || !rb.clientWidth) return;
        let copies = 1;
        while (unit * copies < rb.clientWidth + unit && copies < 12) { cloneSet(); copies++; }
        // döngü: bir "set" genişliği kadar kay, sonra başa sar — fark edilmez
        anim = track.animate([{ transform: 'translateX(0)' }, { transform: `translateX(${-unit}px)` }],
            { duration: (unit / speed) * 1000, iterations: Infinity });
        if (!visible) anim.pause();
    };

    // üzerine gelince akış yavaşça durur, ayrılınca yavaşça hızlanır
    const easeRate = (to) => {
        cancelAnimationFrame(rateRaf);
        if (!anim) return;
        const from = anim.playbackRate, t0 = performance.now(), dur = 700;
        const step = (now) => {
            const p = Math.min(1, (now - t0) / dur);
            const e = 1 - (1 - p) ** 3;
            anim.updatePlaybackRate(Math.max(0.0001, from + (to - from) * e));
            if (p < 1) rateRaf = requestAnimationFrame(step);
        };
        rateRaf = requestAnimationFrame(step);
    };
    rb.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') { hovering = true; easeRate(0.0001); } });
    rb.addEventListener('pointerleave', () => { if (hovering) { hovering = false; easeRate(1); } });
    rb.addEventListener('focusin', () => easeRate(0.0001));
    rb.addEventListener('focusout', () => { if (!hovering) easeRate(1); });

    // ekranda değilken dur (pil ve işlemci dostu)
    new IntersectionObserver(([en]) => {
        visible = en.isIntersecting;
        if (!anim) return;
        if (visible) anim.play(); else anim.pause();
    }, { rootMargin: '80px' }).observe(rb);

    // genişlik değişince (ilk çizim, pencere boyutu) döngüyü yeniden kur
    let rz = 0, lastW = -1, ready = false;
    new ResizeObserver(() => {
        clearTimeout(rz);
        rz = setTimeout(() => {
            const w = rb.clientWidth;
            if (ready && w && Math.abs(w - lastW) > 40) { lastW = w; build(); }
        }, 150);
    }).observe(rb);

    // logolar yüklenince genişlik kesinleşir
    const imgs = original.flatMap((el) => [...el.querySelectorAll('img')]);
    imgs.forEach((img) => { img.loading = 'eager'; });
    Promise.all(imgs.map((img) => (img.complete ? Promise.resolve() : new Promise((r) => { img.onload = img.onerror = r; })))).then(() => { ready = true; lastW = rb.clientWidth; build(); });
});
/* ---------- Arşiv görüntüleyici ---------- */
document.querySelectorAll('[data-viewer]').forEach((v) => {
    const main = v.querySelector('[data-main]');
    v.querySelectorAll('[data-thumb]').forEach((b) => b.addEventListener('click', () => {
        v.querySelectorAll('[data-thumb]').forEach((x) => x.classList.remove('on'));
        b.classList.add('on');
        const keep = [...main.querySelectorAll('.ai-hang, .ai-nail')];
        main.innerHTML = b.querySelector('template').innerHTML;
        main.prepend(...keep);
    }));
});

/* ---------- Arşiv kaydı: ← → ile önceki / sonraki; alttaki şeritte bu fotoğraf ortada ---------- */
document.querySelectorAll('[data-keynav]').forEach((page) => {
    document.addEventListener('keydown', (e) => {
        if (e.defaultPrevented || e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) return;
        if (e.target.closest?.('input, textarea, select, [contenteditable], iframe, video, audio')) return;
        const a = page.querySelector(e.key === 'ArrowLeft' ? 'a[rel="prev"]' : e.key === 'ArrowRight' ? 'a[rel="next"]' : null);
        if (a) { e.preventDefault(); location.href = a.href; }
    });
});
document.querySelectorAll('[data-strip]').forEach((row) => {
    const cur = row.querySelector('[aria-current]')?.closest('li');
    if (!cur) return;
    const center = () => { row.scrollLeft = cur.offsetLeft - (row.clientWidth - cur.offsetWidth) / 2; };
    center();
    addEventListener('load', center, { once: true });
});

/* ---------- Albüm görüntüleyici (büyük fotoğraf, önceki / sonraki, klavye, kaydırma) ---------- */
document.querySelectorAll('[data-album-gallery]').forEach((gal) => {
    /* satırları tam ölçüyle diz: dolu satırlar kenardan kenara, son satır yeterince doluysa o da; değilse ortada */
    const cells = [...gal.children];
    let lastW = 0;
    const lay = () => {
        const W = gal.clientWidth;
        if (!W || W === lastW) return;
        lastW = W;
        const cs = getComputedStyle(gal);
        const h = parseFloat(cs.getPropertyValue('--h')) || 300;
        const gap = parseFloat(cs.columnGap) || 0;
        const fit = (row, height) => {
            const ws = row.map((c) => Math.floor(c.r * height));
            const spare = Math.round(W - gap * (row.length - 1) - ws.reduce((a, b) => a + b, 0));
            if (height !== h && spare > 0) ws[ws.length - 1] += spare;
            row.forEach((c, k) => { c.el.style.flex = '0 0 auto'; c.el.style.width = `${ws[k]}px`; });
        };
        let row = [];
        let sum = 0;
        cells.forEach((el) => {
            const r = parseFloat(el.style.getPropertyValue('--r')) || 1;
            row.push({ el, r });
            sum += r;
            if (sum * h + gap * (row.length - 1) >= W) {
                fit(row, (W - gap * (row.length - 1)) / sum);
                row = []; sum = 0;
            }
        });
        if (row.length) {
            const natural = sum * h + gap * (row.length - 1);
            fit(row, natural >= W * 0.72 ? (W - gap * (row.length - 1)) / sum : h);
        }
        gal.classList.add('is-laid');
    };
    lay();
    new ResizeObserver(lay).observe(gal);

    const links = [...gal.querySelectorAll('.ab-open')].filter((a) => a.dataset.kind !== 'doc');
    if (!links.length) return;
    const L = gal.dataset;
    const total = links.length;
    const esc = (t) => String(t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

    const lb = document.createElement('div');
    lb.className = 'lb';
    lb.setAttribute('role', 'dialog');
    lb.setAttribute('aria-modal', 'true');
    lb.innerHTML = `<div class="lb-top"><span class="lb-count" aria-live="polite"></span>
            <button type="button" class="lb-close">${esc(L.lClose)} <span aria-hidden="true">×</span></button></div>
        <div class="lb-stage"><figure class="lb-fig"></figure>
            <button type="button" class="lb-nav lb-prev" aria-label="${esc(L.lPrev)}">←</button>
            <button type="button" class="lb-nav lb-next" aria-label="${esc(L.lNext)}">→</button></div>
        <div class="lb-cap"><b class="lb-title"></b><span class="lb-meta"></span><p class="lb-note"></p><a class="lb-more"></a></div>`;
    document.body.appendChild(lb);
    const $ = (sel) => lb.querySelector(sel);
    const fig = $('.lb-fig');
    const prevB = $('.lb-prev');
    const nextB = $('.lb-next');
    let idx = -1;
    let opener = null;
    let swapT = 0;

    const preload = (i) => { const a = links[i]; if (a && a.dataset.kind === 'img') { const im = new Image(); im.src = a.dataset.src; } };
    const paint = (i) => {
        const d = links[i].dataset;
        fig.innerHTML = d.kind === 'video'
            ? `<div class="lb-video"><iframe src="${esc(d.embed)}" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen title="${esc(d.title || links[i].getAttribute('aria-label'))}"></iframe></div>`
            : `<img src="${esc(d.src)}" alt="${esc(d.title)}">`;
        $('.lb-count').textContent = L.lOf.replace('{n}', d.n).replace('{total}', L.total);
        $('.lb-title').textContent = d.title;
        $('.lb-meta').textContent = d.meta;
        $('.lb-note').textContent = d.note;
        const more = $('.lb-more');
        more.href = links[i].href;
        more.textContent = L.lDetails;
        prevB.disabled = i === 0;
        nextB.disabled = i === total - 1;
        preload(i + 1); preload(i - 1);
    };
    const show = (i, dir = 0) => {
        if (i < 0 || i >= total || i === idx) return;
        const first = idx === -1;
        idx = i;
        if (first || reduced) { paint(i); return; }
        clearTimeout(swapT);
        fig.style.setProperty('--dx', `${dir * -24}px`);
        fig.classList.add('swap');
        swapT = setTimeout(() => {
            paint(i);
            fig.style.setProperty('--dx', `${dir * 24}px`);
            requestAnimationFrame(() => requestAnimationFrame(() => fig.classList.remove('swap')));
        }, 220);
    };
    const open = (i) => {
        opener = document.activeElement;
        idx = -1;
        show(i);
        root.classList.add('lb-lock');
        lb.classList.add('open');
        $('.lb-close').focus({ preventScroll: true });
    };
    const close = () => {
        lb.classList.remove('open');
        root.classList.remove('lb-lock');
        setTimeout(() => { if (!lb.classList.contains('open')) fig.innerHTML = ''; }, 460);
        opener?.focus({ preventScroll: true });
    };

    links.forEach((a, i) => a.addEventListener('click', (e) => {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
        e.preventDefault();
        open(i);
    }));
    $('.lb-close').addEventListener('click', close);
    prevB.addEventListener('click', () => show(idx - 1, -1));
    nextB.addEventListener('click', () => show(idx + 1, 1));
    $('.lb-stage').addEventListener('click', (e) => { if (e.target === e.currentTarget || e.target === fig) close(); });
    document.addEventListener('keydown', (e) => {
        if (!lb.classList.contains('open')) return;
        if (e.key === 'Escape') close();
        else if (e.key === 'ArrowLeft') show(idx - 1, -1);
        else if (e.key === 'ArrowRight') show(idx + 1, 1);
        else if (e.key === 'Tab') {
            const f = [...lb.querySelectorAll('button:not([disabled]), a[href], iframe')];
            const k = f.indexOf(document.activeElement);
            if (e.shiftKey && k <= 0) { e.preventDefault(); f[f.length - 1].focus(); }
            else if (!e.shiftKey && k === f.length - 1) { e.preventDefault(); f[0].focus(); }
        }
    });
    let x0 = null;
    lb.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', (e) => {
        if (x0 === null) return;
        const dx = e.changedTouches[0].clientX - x0;
        x0 = null;
        if (Math.abs(dx) > 50) dx < 0 ? show(idx + 1, 1) : show(idx - 1, -1);
    }, { passive: true });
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
cookie?.querySelector('[data-accept]')?.addEventListener('click', () => { store.set('yc-consent', 'all'); cookie.classList.remove('show'); loadAnalytics(); document.dispatchEvent(new Event('yc:consent')); });
cookie?.querySelector('[data-decline]')?.addEventListener('click', () => { store.set('yc-consent', 'essential'); cookie.classList.remove('show'); });

/* ---------- İletişim: kopyala + harita ---------- */
document.querySelectorAll('[data-copy]').forEach((b) => b.addEventListener('click', async () => {
    const label = b.dataset.label || (b.dataset.label = b.textContent);
    try {
        await navigator.clipboard.writeText(b.dataset.copy);
    } catch {
        const t = Object.assign(document.createElement('textarea'), { value: b.dataset.copy });
        t.style.cssText = 'position:fixed;opacity:0';
        document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove();
    }
    b.textContent = b.dataset.done; b.classList.add('done');
    clearTimeout(b._t);
    b._t = setTimeout(() => { b.textContent = label; b.classList.remove('done'); }, 1800);
}));

// doğrulama hatasıyla geri dönüldüyse mektuba in, ilk hatalı alana odaklan
const firstErr = document.querySelector('.ct-letter .err');
if (firstErr) {
    document.getElementById('form')?.scrollIntoView();
    firstErr.closest('.ct-field, .ct-foot')?.querySelector('input:not([type=radio]), textarea')?.focus({ preventScroll: true });
}

const map = document.querySelector('[data-map]');
if (map) {
    const load = (lazy) => {
        if (map.dataset.loaded) return;
        map.dataset.loaded = '1';
        const f = document.createElement('iframe');
        f.src = map.dataset.src;
        f.title = map.querySelector('.ct-map-cap')?.textContent || 'Google Maps';
        if (lazy === true) f.loading = 'lazy';
        f.referrerPolicy = 'no-referrer-when-downgrade';
        f.allowFullscreen = true;
        f.addEventListener('load', () => { f.classList.add('on'); map.classList.add('loaded'); }, { once: true });
        map.querySelector('.ct-map-frame').appendChild(f);
    };
    map.querySelector('[data-map-load]')?.addEventListener('click', load);
    if (store.get('yc-consent') === 'all') load(true);
    document.addEventListener('yc:consent', () => load(true));
}

/* ---------- Hikâye: sabit sahne, bölüm geçişleri, büyük fotoğraf görünümü ---------- */
const story = document.querySelector('[data-story]');
if (story) {
    const chapters = [...story.querySelectorAll('[data-chapter]')];
    const stage = story.querySelector('[data-stage]');
    const still = reduced || !('IntersectionObserver' in window);

    // metinler ekrana girince bir kez açılır
    if (!still) {
        chapters.forEach((c) => { if (c.getBoundingClientRect().top < innerHeight * .8) c.classList.add('in'); });
        story.setAttribute('data-story-ready', '');
        const io = new IntersectionObserver((entries) => entries.forEach((e) => {
            if (!e.isIntersecting) return;
            e.target.classList.add('in');
            io.unobserve(e.target);
        }), { rootMargin: '0px 0px -15% 0px' });
        chapters.filter((c) => !c.classList.contains('in')).forEach((c) => io.observe(c));
    }

    // sahne: ekranın ortasındaki bölüm etkin olur
    if (stage) {
        const parts = (sel) => [...stage.querySelectorAll(sel)];
        const years = parts('.sx-year'), titles = parts('.sx-stage-title [data-i]'), prints = parts('.sx-print'), dots = parts('.sx-progress span');
        const num = stage.querySelector('[data-stage-num]');
        const bar = stage.querySelector('[data-progress]');
        const romans = chapters.map((c) => c.querySelector('.sx-num i')?.textContent.replace('.', '') || '');
        let cur = -1;
        const set = (i) => {
            if (i === cur) return;
            cur = i;
            const mark = (el) => { const k = +el.dataset.i; el.classList.toggle('on', k === i); el.classList.toggle('past', k < i); };
            [...years, ...titles, ...prints, ...dots].forEach(mark);
            stage.classList.toggle('has-photo', chapters[i].dataset.photo === '1');
            if (num) num.textContent = romans[i];
        };
        set(0);
        const pick = () => {
            const mid = innerHeight / 2;
            let best = 0;
            chapters.forEach((c, k) => { if (c.getBoundingClientRect().top < mid) best = k; });
            set(best);
            if (bar) {
                const first = chapters[0].getBoundingClientRect(), last = chapters[chapters.length - 1].getBoundingClientRect();
                const span = Math.max(1, last.top - first.top);
                bar.style.setProperty('--p', Math.min(1, Math.max(0, (mid - first.top) / span)).toFixed(4));
            }
        };
        let raf = 0, live = false;
        const queue = () => { if (live && !raf) raf = requestAnimationFrame(() => { raf = 0; pick(); }); };
        new IntersectionObserver(([e]) => { live = e.isIntersecting; queue(); }).observe(story);
        addEventListener('scroll', queue, { passive: true });
        addEventListener('resize', queue, { passive: true });
        pick();
    }

    // büyük fotoğraf görünümü
    const lb = document.querySelector('[data-lightbox]');
    if (lb && typeof lb.showModal === 'function') {
        const img = lb.querySelector('[data-lb-img]');
        const cap = lb.querySelector('[data-lb-cap]');
        const count = lb.querySelector('[data-lb-count]');
        let items = [], idx = 0, opener = null;
        const show = (i) => {
            idx = (i + items.length) % items.length;
            const it = items[idx];
            img.classList.remove('swap'); void img.offsetWidth; img.classList.add('swap');
            img.src = it.url; img.alt = it.caption || '';
            cap.textContent = it.caption || '';
            count.textContent = items.length > 1 ? `${idx + 1} / ${items.length}` : '';
        };
        const open = (list, i, from) => {
            if (!list.length) return;
            items = list; opener = from;
            lb.classList.toggle('single', list.length < 2);
            show(i);
            lb.showModal();
            document.documentElement.style.overflow = 'hidden';
        };
        const listOf = (chapter) => JSON.parse(chapter?.querySelector('[data-photos]')?.dataset.photos || '[]');
        story.querySelectorAll('[data-photos]').forEach((g) => {
            g.querySelectorAll('[data-open]').forEach((b) => b.addEventListener('click', () => open(listOf(g.closest('[data-chapter]')), +b.dataset.open, b)));
        });
        story.querySelectorAll('[data-stage-open]').forEach((b) => b.addEventListener('click', () => open(listOf(chapters[+b.dataset.stageOpen]), 0, b)));
        lb.querySelectorAll('[data-lb-step]').forEach((b) => b.addEventListener('click', () => show(idx + +b.dataset.lbStep)));
        lb.querySelector('[data-lb-close]').addEventListener('click', () => lb.close());
        lb.addEventListener('click', (e) => { if (e.target === lb || e.target.tagName === 'FIGURE') lb.close(); });
        lb.addEventListener('close', () => { document.documentElement.style.overflow = ''; img.src = ''; opener?.focus({ preventScroll: true }); });
        lb.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight' && items.length > 1) show(idx + 1);
            if (e.key === 'ArrowLeft' && items.length > 1) show(idx - 1);
        });
        let x0 = null;
        lb.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
        lb.addEventListener('touchend', (e) => {
            if (x0 === null || items.length < 2) return;
            const dx = e.changedTouches[0].clientX - x0; x0 = null;
            if (Math.abs(dx) > 50) show(idx + (dx < 0 ? 1 : -1));
        });
    }
}

// Footer: başa dön
document.querySelectorAll('[data-to-top]').forEach((a) => a.addEventListener('click', (e) => {
    e.preventDefault();
    window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
}));

// Işıklar kısılıyor: söz bölümü ekranı kapladıkça sabit karartma katmanı koyulaşır.
// Kaydırma yalnızca hedefi belirler; ışık o hedefe her karede yumuşakça süzülür
// (nefes alan LED gibi): tekerlek adım adım kaysa da geçiş kesintisiz olur.
// Yalnızca opacity değişir; değer oturunca döngü durur, boşta hiçbir şey çalışmaz.
{
    const rooms = [...document.querySelectorAll('.big-quote')];
    if (rooms.length) {
        const veil = document.createElement('div');
        veil.className = 'room-veil';
        veil.setAttribute('aria-hidden', 'true');
        document.body.appendChild(veil);
        document.documentElement.classList.add('dim-ready');
        // smootherstep: başta ve sonda türevi de sıfır, basamaksız "nefes" eğrisi
        const curve = (a, b, x) => { const t = Math.min(1, Math.max(0, (x - a) / (b - a))); return t * t * t * (t * (6 * t - 15) + 10); };
        const still = matchMedia('(prefers-reduced-motion: reduce)');
        const TAU = 0.42;                       // saniye: ışığın hedefe yaklaşma hızı
        const state = rooms.map(() => ({ target: 0, cur: -1 }));
        let raf = 0, prev = 0, dark = false;
        // Kullanıcı kaydırmaya dokunana kadar (yenileme, geri dönüş, #bağlantı ile iniş)
        // ışık doğrudan yerine oturur: tarayıcının kaydırmayı geri yüklemesi yavaş açılma sayılmaz.
        let snap = true;
        const live = () => { snap = false; };
        ['wheel', 'touchstart', 'keydown', 'pointerdown'].forEach((t) => addEventListener(t, live, { passive: true, once: true }));
        // Değişken bölüme değil yalnızca ışık katmanlarına yazılır: her karede tek tek kelimeler yeniden hesaplanmaz
        const layers = rooms.map((sec) => ({
            on: [...sec.querySelectorAll('.lamp-spot, .lamp-beam, .lamp-dust, .lamp-halo, .lamp-bulb')],
            deep: sec.querySelector('.lamp-room'),
        }));

        const measure = () => {
            const vh = innerHeight;
            rooms.forEach((sec, i) => {
                const r = sec.getBoundingClientRect();
                const vis = Math.max(0, Math.min(r.bottom, vh) - Math.max(r.top, 0));
                state[i].target = curve(0.04, 0.94, vis / Math.min(vh, r.height || 1));
            });
        };
        const write = () => {
            let d = 0;
            rooms.forEach((sec, i) => {
                const on = state[i].cur;
                const v = on.toFixed(3);
                d = Math.max(d, on);
                if (state[i].w === v) return;    // değişmediyse stile dokunma
                state[i].w = v;
                layers[i].on.forEach((el) => el.style.setProperty('--room-on', v));
                // oda gölgesi ekran neredeyse kararınca gelir; yoksa bölüm kenarı seçilir
                layers[i].deep?.style.setProperty('--room-deep', (on ** 4).toFixed(3));
            });
            veil.style.opacity = (d * 0.97).toFixed(4);
            if ((d > 0.5) !== dark) { dark = d > 0.5; document.documentElement.classList.toggle('room-dark', dark); }
        };
        const frame = (now) => {
            const dt = prev ? Math.min(0.1, (now - prev) / 1000) : 1 / 60;
            prev = now;
            const k = still.matches || snap ? 1 : 1 - Math.exp(-dt / TAU);
            let moving = false;
            state.forEach((st) => {
                if (st.cur < 0) st.cur = st.target;           // ilk açılışta doğrudan yerine
                const diff = st.target - st.cur;
                if (Math.abs(diff) < 0.0015) st.cur = st.target;
                else { st.cur += diff * k; moving = true; }
            });
            write();
            raf = moving ? requestAnimationFrame(frame) : 0;
            if (!raf) prev = 0;
        };
        const wake = () => { measure(); if (!raf) raf = requestAnimationFrame(frame); };
        addEventListener('scroll', wake, { passive: true });
        addEventListener('resize', wake, { passive: true });
        addEventListener('load', wake);
        addEventListener('pageshow', (e) => { if (e.persisted) { snap = true; wake(); } });
        wake();
    }
}

/* ---------- Karşılama galerisi ----------
 * Fotoğraflar kendi oranında (CSS) durur; burada yalnızca o an görünen fotoğrafın
 * kutusu ölçülür ve çerçeve / mühür / sayaç o kutuya süzülür (CSS değişkenleri).
 * Zamanlayıcı yok: ilerleme çizgisinin animasyonu bitince sıradakine geçilir;
 * imleç üstündeyken, ekran dışındayken ya da sekme gizliyken çizgi (ve geçiş) durur.
 */
document.querySelectorAll('[data-gallery]').forEach((g) => {
    const stage = g.querySelector('.hx-stage');
    const slides = [...g.querySelectorAll('.hx-slide')];
    const bar = g.querySelector('[data-bar]');
    const steps = [...g.querySelectorAll('[data-step]')];
    const cur = g.querySelector('[data-cur]');
    const many = slides.length > 1;
    let index = 0, turn = 0;

    const place = () => {
        const fig = slides[index]?.querySelector('.hx-print');   // baskının tamamı (paspartu dahil)
        if (!fig || !stage) return;
        const s = stage.getBoundingClientRect();
        const f = fig.getBoundingClientRect();
        // ölçek geçişi (.985 → 1) sırasında da doğru kutu: transform'suz boyut
        const w = fig.offsetWidth, h = fig.offsetHeight;
        const x = f.left - s.left + (f.width - w) / 2, y = f.top - s.top + (f.height - h) / 2;
        g.style.setProperty('--fx', `${x.toFixed(1)}px`);
        g.style.setProperty('--fy', `${y.toFixed(1)}px`);
        g.style.setProperty('--fw', `${w.toFixed(1)}px`);
        g.style.setProperty('--fh', `${h.toFixed(1)}px`);
        // büyük numara: ad, unvanlar ve sözle çakışmıyor ve ekrana sığıyorsa görünür
        const text = [...(g.closest('.hero')?.querySelectorAll('[data-line], .roles, .hero-quote') || [])].map((el) => {
            const r = document.createRange();
            r.selectNodeContents(el);
            return r.getBoundingClientRect();
        });
        slides.forEach((sl) => {
            const num = sl.querySelector('.hx-num');
            if (!num) return;
            const n = num.getBoundingClientRect(), pad = 24;
            const clash = !n.width || n.left < 8 || text.some((r) => r.width && !(n.right + pad <= r.left || n.left - pad >= r.right || n.bottom + pad <= r.top || n.top - pad >= r.bottom));
            sl.classList.toggle('num-tight', clash);
        });
    };

    const restartBar = () => {
        if (!bar) return;
        bar.classList.remove('run');
        void bar.offsetWidth;             // animasyonu baştan başlat
        bar.classList.add('run');
    };

    const go = (n) => {
        if (!many) return;
        const next = (n + slides.length) % slides.length;
        if (next === index) { restartBar(); return; }
        slides[index].classList.remove('on');
        slides[index].setAttribute('aria-hidden', 'true');
        index = next;
        const el = slides[index];
        el.querySelector('img')?.removeAttribute('loading');
        el.classList.add('on');
        el.removeAttribute('aria-hidden');
        if (cur) cur.textContent = String(index + 1).padStart(2, '0');
        turn += 360 / slides.length / 2;
        g.style.setProperty('--turn', `${turn}deg`);
        place();
        restartBar();
    };

    // bir sonraki fotoğrafı önceden indir (geçişte boş kare görünmesin)
    const preload = () => slides.forEach((s) => s.querySelector('img')?.removeAttribute('loading'));

    place();
    g.classList.add('ready');
    if ('ResizeObserver' in window) new ResizeObserver(place).observe(stage);
    else addEventListener('resize', place, { passive: true });
    slides[0]?.querySelector('img')?.addEventListener('load', place, { once: true });
    document.fonts?.ready.then(place);   // numara genişliği yazı tipi yüklenince kesinleşir

    // açılış: ad yazıldıktan sonra perde kalkar
    setTimeout(() => {
        g.classList.add('in');
        setTimeout(() => { g.classList.add('settled'); place(); }, 2600);   // ad yazımı bitince numara kontrolü yenilenir
    }, reduced ? 0 : 1000);

    if (!many) return;
    setTimeout(preload, 2500);
    bar?.addEventListener('animationend', () => go(index + 1));
    steps.forEach((b) => b.addEventListener('click', () => go(index + Number(b.dataset.step))));
    g.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') { e.preventDefault(); go(index + (e.key === 'ArrowRight' ? 1 : -1)); }
    });

    // durdurma koşulları: imleç üstünde, odakta, ekran dışında, sekme gizli
    const hold = new Set();
    const sync = () => g.classList.toggle('paused', hold.size > 0);
    const holdIf = (key, on) => { on ? hold.add(key) : hold.delete(key); sync(); };
    g.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') holdIf('hover', true); });
    g.addEventListener('pointerleave', () => holdIf('hover', false));
    g.addEventListener('focusin', () => holdIf('focus', true));
    g.addEventListener('focusout', () => holdIf('focus', false));
    document.addEventListener('visibilitychange', () => holdIf('hidden', document.hidden));
    new IntersectionObserver(([e]) => holdIf('away', !e.isIntersecting), { threshold: 0.15 }).observe(g);

    // dokunmatik: yana kaydırınca önceki / sonraki
    let sx = null;
    stage.addEventListener('touchstart', (e) => { sx = e.touches[0].clientX; }, { passive: true });
    stage.addEventListener('touchend', (e) => {
        if (sx === null) return;
        const dx = e.changedTouches[0].clientX - sx;
        sx = null;
        if (Math.abs(dx) > 40) go(index + (dx < 0 ? 1 : -1));
    }, { passive: true });

    setTimeout(restartBar, reduced ? 0 : 2400);
});

/* Karşılama adı: panelden daha uzun bir ad yazılırsa sütuna sığacak kadar küçülür */
document.querySelectorAll('.hx-text').forEach((box) => {
    const h1 = box.querySelector('h1');
    if (!h1) return;
    const fit = () => {
        h1.style.fontSize = '';
        const need = Math.max(...[...h1.children].map((l) => l.scrollWidth));
        if (need > box.clientWidth + 1) h1.style.fontSize = `${parseFloat(getComputedStyle(h1).fontSize) * box.clientWidth / need}px`;
    };
    document.fonts?.ready.then(fit);
    if ('ResizeObserver' in window) new ResizeObserver(fit).observe(box);
});

/* ---------- Ana sayfa: arşiv kitabı — yaprak sürüklenerek ya da tıklanarak çevrilir; dar ekranda kaydırılır ---------- */
document.querySelectorAll('[data-book]').forEach((book) => {
    const pages = book.querySelector('[data-book-pages]');
    const leaves = [...book.querySelectorAll('[data-leaf]')];
    const box = book.closest('section') || document;
    const prev = box.querySelector('[data-book-prev]');
    const next = box.querySelector('[data-book-next]');
    const count = box.querySelector('[data-book-count]');
    const desk = matchMedia('(min-width: 761px)');
    const calm = matchMedia('(prefers-reduced-motion: reduce)');
    const n = leaves.length;
    let cur = 0;

    const cast = pages.querySelector('.hb-cast');
    const anims = new Map(); // yaprak → { p, raf }
    let zc = 0;

    const set = () => {
        leaves.forEach((l, i) => {
            const t = i < cur;
            l.classList.toggle('is-turned', t);
            l.classList.toggle('is-top', i === cur);
            l.classList.toggle('is-last', i === cur - 1);
            if (!anims.has(l)) l.style.zIndex = t ? i + 1 : n * 2 - i;
        });
        if (desk.matches) {
            count.textContent = `${cur + 1} / ${n + 1}`;
            prev.disabled = cur === 0;
            next.disabled = cur === n;
        }
    };

    /* yaprağın bir anı: p = 0 (sağda düz) … 1 (solda düz), g = tutulan yükseklik (-1 üst … 1 alt).
       Kâğıt kalktıkça (b) tutulan köşe öne geçer, hafifçe yukarı esner; kıvrım ışığı ve alttaki gölge b ile değişir. */
    const paint = (leaf, p, g) => {
        const b = Math.sin(Math.PI * Math.min(1, Math.max(0, p)));
        leaf.style.transform = `rotateY(${(-180 * p).toFixed(2)}deg) rotateX(${(g * 2.4 * b).toFixed(2)}deg) skewY(${(-g * 1.5 * b).toFixed(2)}deg)`;
        leaf.style.setProperty('--p', p.toFixed(4));
        leaf.style.setProperty('--b', b.toFixed(4));
        if (cast && cast.dataset.owner === leaf.dataset.idx) {
            const c = Math.cos(Math.PI * p);
            const k = 0.12 + 0.44 * b;
            cast.style.transform = `translateX(${(c * pages.clientWidth / 2).toFixed(1)}px) scaleX(${(c >= 0 ? k : -k).toFixed(3)})`;
            cast.style.opacity = (Math.min(1, b * 2.4) * (1 - 0.35 * b)).toFixed(3);
        }
    };
    const clear = (leaf) => {
        leaf.style.transform = '';
        leaf.style.removeProperty('--p');
        leaf.style.removeProperty('--b');
        leaf.classList.remove('is-drag');
        if (cast && cast.dataset.owner === leaf.dataset.idx) cast.style.opacity = '0';
    };
    const raise = (leaf) => {
        zc += 2;
        leaf.style.zIndex = n * 3 + zc;
        if (cast) { cast.dataset.owner = leaf.dataset.idx; cast.style.zIndex = n * 3 + zc - 1; }
    };
    const stop = (leaf) => {
        const a = anims.get(leaf);
        if (a) cancelAnimationFrame(a.raf);
        return a;
    };

    /* yaprak p'den hedefe kendi ağırlığıyla iner; yere değince kâğıt bir kez hafifçe sekip oturur */
    const fly = (leaf, to, g, v = 0) => {
        const old = stop(leaf);
        const from = old ? old.p : (to ? 0 : 1);
        raise(leaf);
        leaf.classList.add('is-drag');
        leaf.classList.remove('is-peek');
        const dist = Math.abs(to - from);
        const dur = Math.max(320, (v ? 620 : 1050) * Math.pow(dist, 0.8));
        const settle = 380;
        const dir = to > from ? 1 : -1;
        const a = { p: from, raf: 0 };
        anims.set(leaf, a);
        const t0 = performance.now();
        const frame = (now) => {
            const t = (now - t0) / dur;
            if (t < 1) {
                // tıklamada önce yavaş kalkar, sonra süzülür; bırakılan sürüklemede hızla devam eder
                const e = v ? 1 - Math.pow(1 - t, 3) : (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2) * 0.45 + (1 - Math.pow(1 - t, 3)) * 0.55;
                a.p = from + (to - from) * e;
            } else {
                const s = (now - t0 - dur) / settle;
                if (s >= 1) {
                    anims.delete(leaf);
                    clear(leaf);
                    set();
                    return;
                }
                a.p = to - dir * 0.022 * Math.sin(Math.PI * s) * (1 - s);
            }
            paint(leaf, a.p, g);
            a.raf = requestAnimationFrame(frame);
        };
        a.raf = requestAnimationFrame(frame);
    };
    const turn = (d, g = 0.55) => {
        const i = d > 0 ? cur : cur - 1;
        if (i < 0 || i >= n) return;
        cur += d;
        set();
        if (!calm.matches) fly(leaves[i], d > 0 ? 1 : 0, g);
    };
    leaves.forEach((l, i) => { l.dataset.idx = i; });

    /* dar ekran: sayfalar yatay kayar */
    const slideCount = () => {
        const total = pages.children.length + n; // yapraklar iki sayfa sayılır
        const idx = Math.round(pages.scrollLeft / Math.max(1, pages.clientWidth));
        count.textContent = `${idx + 1} / ${n * 2 + 2}`;
        prev.disabled = idx === 0;
        next.disabled = idx >= n * 2 + 1;
        return total;
    };
    let ticking = false;
    pages.addEventListener('scroll', () => {
        if (desk.matches || ticking) return;
        ticking = true;
        requestAnimationFrame(() => { ticking = false; slideCount(); });
    }, { passive: true });

    prev.addEventListener('click', () => (desk.matches ? turn(-1) : pages.scrollBy({ left: -pages.clientWidth, behavior: calm.matches ? 'auto' : 'smooth' })));
    next.addEventListener('click', () => (desk.matches ? turn(1) : pages.scrollBy({ left: pages.clientWidth, behavior: calm.matches ? 'auto' : 'smooth' })));

    /* sürükleyerek çevirme: yaprak imleci izler; tutulan yükseklik kâğıdın esneyişini belirler */
    let st = null;
    let raf = 0;
    let suppress = false;
    const grabY = (e, r) => Math.min(1, Math.max(-1, ((e.clientY - r.top) / r.height) * 2 - 1));
    const apply = () => {
        raf = 0;
        if (st) paint(st.leaf, st.p, st.g);
    };
    pages.addEventListener('pointerdown', (e) => {
        if (!desk.matches || e.button !== 0) return;
        const r = pages.getBoundingClientRect();
        const fwd = e.clientX > r.left + r.width / 2;
        const i = fwd ? cur : cur - 1;
        if (i < 0 || i >= n) { st = null; return; }
        const leaf = leaves[i];
        const busy = anims.get(leaf);
        st = { x: e.clientX, lx: e.clientX, lt: e.timeStamp, v: 0, w: r.width / 2, r, fwd, i, leaf, p0: busy ? busy.p : (fwd ? 0 : 1), p: 0, g: grabY(e, r), moved: false, id: e.pointerId };
        st.p = st.p0;
    });
    pages.addEventListener('pointermove', (e) => {
        if (!st) { peek(e); return; }
        if (e.pointerId !== st.id) return;
        const dx = e.clientX - st.x;
        if (!st.moved) {
            if (Math.abs(dx) < 6) return;
            st.moved = true;
            try { pages.setPointerCapture(st.id); } catch {}
            if (stop(st.leaf)) anims.delete(st.leaf);
            raise(st.leaf);
            st.leaf.classList.add('is-drag');
            st.leaf.classList.remove('is-peek');
            book.classList.add('is-grabbing');
        }
        const dt = Math.max(1, e.timeStamp - st.lt);
        st.v = (e.clientX - st.lx) / dt;
        st.lx = e.clientX;
        st.lt = e.timeStamp;
        st.p = Math.min(1, Math.max(0, st.p0 - dx / (st.w * 1.05)));
        st.g += (grabY(e, st.r) - st.g) * 0.35;
        if (!raf) raf = requestAnimationFrame(apply);
    });
    const end = (e) => {
        if (!st || e.pointerId !== st.id) return;
        const s = st;
        st = null;
        if (!s.moved) {
            if (e.type === 'pointerup' && !e.target.closest('a')) turn(s.fwd ? 1 : -1, s.g);
            return;
        }
        suppress = true;
        setTimeout(() => { suppress = false; }, 0);
        book.classList.remove('is-grabbing');
        const go = s.fwd ? (s.p > 0.32 || s.v < -0.45) : (s.p < 0.68 || s.v > 0.45);
        const turned = s.fwd ? go : !go;
        cur = turned ? s.i + 1 : s.i;
        set();
        if (calm.matches) { clear(s.leaf); set(); return; }
        anims.set(s.leaf, { p: s.p, raf: 0 });
        fly(s.leaf, turned ? 1 : 0, s.g, Math.abs(s.v) || 0.001);
    };
    pages.addEventListener('pointerup', end);
    pages.addEventListener('pointercancel', end);
    pages.addEventListener('click', (e) => { if (suppress) { e.preventDefault(); e.stopPropagation(); } }, true);
    pages.addEventListener('dragstart', (e) => e.preventDefault());

    /* fare sayfanın alt dış köşesine gelince köşe kıvrılır: buradan tutulup çevrilebileceğini söyler */
    let peeked = null;
    const peek = (e) => {
        if (!desk.matches || calm.matches || e.pointerType !== 'mouse') return;
        const r = pages.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width;
        const y = (e.clientY - r.top) / r.height;
        let leaf = null;
        if (y > 0.74 && x > 0.86) leaf = leaves[cur];
        else if (y > 0.74 && x < 0.14) leaf = leaves[cur - 1];
        if (leaf && anims.has(leaf)) leaf = null;
        if (leaf === peeked) return;
        peeked?.classList.remove('is-peek');
        leaf?.classList.add('is-peek');
        peeked = leaf || null;
    };
    pages.addEventListener('pointerleave', () => { peeked?.classList.remove('is-peek'); peeked = null; });

    /* ilk görünüşte yaprak bir kez hafifçe kalkar */
    const io = new IntersectionObserver((es) => {
        if (!es.some((x) => x.isIntersecting)) return;
        io.disconnect();
        if (!desk.matches || calm.matches || cur !== 0 || !leaves[0]) return;
        setTimeout(() => {
            leaves[0].classList.add('is-tease');
            leaves[0].addEventListener('animationend', () => leaves[0].classList.remove('is-tease'), { once: true });
        }, 700);
    }, { threshold: 0.55 });
    io.observe(book);

    const reset = () => { cur = 0; set(); pages.scrollLeft = 0; if (!desk.matches) slideCount(); };
    desk.addEventListener('change', reset);
    reset();
});

/* ---------- Hukuki metinler: içindekiler, yazdırma, çerez tercih paneli ---------- */
const lgToc = document.querySelector('.lg-toc');
if (lgToc) {
    const links = [...lgToc.querySelectorAll('[data-toc]')];
    const heads = links.map((a) => document.getElementById(a.dataset.toc)).filter(Boolean);
    let tick = 0;
    const mark = () => {
        tick = 0;
        let cur = heads[0];
        heads.forEach((h) => { if (h.getBoundingClientRect().top < 160) cur = h; });
        links.forEach((a) => a.classList.toggle('is-on', a.dataset.toc === cur?.id));
    };
    addEventListener('scroll', () => { if (!tick) tick = requestAnimationFrame(mark); }, { passive: true });
    mark();
}
document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => print()));
document.querySelectorAll('[data-consent-panel]').forEach((p) => {
    const sw = p.querySelector('[data-consent-switch]');
    const lab = p.querySelector('[data-consent-label]');
    const none = p.querySelector('[data-consent-none]');
    const saved = p.querySelector('[data-consent-saved]');
    let t = 0;
    const paint = () => {
        const c = store.get('yc-consent');
        sw.classList.toggle('is-on', c === 'all');
        lab.textContent = c === 'all' ? lab.dataset.on : lab.dataset.off;
        none.hidden = !!c;
    };
    paint();
    // alttaki çerez bildiriminden seçim yapılırsa panel de güncellenir
    cookie?.addEventListener('click', () => setTimeout(paint, 0));
    p.querySelectorAll('[data-consent-set]').forEach((b) => b.addEventListener('click', () => {
        const prev = store.get('yc-consent');
        const next = b.dataset.consentSet;
        store.set('yc-consent', next);
        cookie?.classList.remove('show');
        paint();
        saved.classList.add('is-on');
        clearTimeout(t);
        if (next === 'all' && prev !== 'all') { loadAnalytics(); document.dispatchEvent(new Event('yc:consent')); }
        if (next !== 'all' && prev === 'all') {
            // onay geri alındı: ölçüm çerezleri silinir, sayfa yenilenince ölçüm durur
            const host = location.hostname;
            const domains = ['', host, `.${host}`, `.${host.split('.').slice(-2).join('.')}`];
            document.cookie.split(';').map((c) => c.split('=')[0].trim()).filter((n) => /^_ga/.test(n)).forEach((n) => {
                domains.forEach((d) => { document.cookie = `${n}=; Max-Age=0; path=/${d ? `; domain=${d}` : ''}`; });
            });
            t = setTimeout(() => location.reload(), 900);
            return;
        }
        t = setTimeout(() => saved.classList.remove('is-on'), 2600);
    }));
});
