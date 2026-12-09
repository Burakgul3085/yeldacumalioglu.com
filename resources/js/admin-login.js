/*
 * Yönetim girişi sahnesi: altın tozundan toplanan portre.
 *
 * 1. Açılış: sahneye dağılmış, farklı derinliklerdeki altın noktalar bir kez uçup fotoğraftaki yerlerine
 *    oturur (önce yüz, sonra kenarlar) ve yolda altından fotoğrafın gerçek rengine döner.
 * 2. Sonuç: portre tamamen noktalardan oluşur (gerçek fotoğraf gösterilmez; yalnızca renkleri örneklenir);
 *    kenarlarda noktalar seyrelip koyu zemine karışır, çevrede altın zerreler süzülür.
 * 3. Derinlik: her noktanın parlaklığa göre bir derinliği var; imleçle noktalar kabartma gibi farklı kayar
 *    ve paspartu döner (yalnızca hareket olunca çizilir).
 * 4. "Giriş yap": portre yeniden toza dağılıp yukarı süzülür; sayfa değişmezse (hatalı bilgi) yeniden toplanır.
 *
 * Sürekli animasyon yok: rAF yalnızca geçişlerde ve imleç hareket ettiğinde çalışır.
 */
const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = window.matchMedia('(pointer: fine)').matches;

const GOLD = [201, 164, 106];
const FOCAL = 1000; // perspektif uzaklığı
const PARALLAX = 0.09; // imleçte derinlik başına kayma

let cur = null; // etkin sahne

const clamp01 = (v) => (v < 0 ? 0 : v > 1 ? 1 : v);
const easeInOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const ramp = (v, edge) => clamp01(v / edge);
const lift = (c) => Math.max(0, Math.min(255, Math.round((c - 128) * 1.12 + 128 + c * 0.16)));

/* CSS maskesiyle aynı kenar yumuşaması (0: tamamen saydam, 1: tam görünür) */
function maskWeight(u, v) {
    return ramp(u, 0.13) * ramp(1 - u, 0.13) * ramp(v, 0.09) * ramp(1 - v, 0.28);
}

function initStage() {
    const stage = document.querySelector('[data-yc-stage]');
    if (!stage || stage.dataset.ready) return;
    stage.dataset.ready = '1';

    const canvas = stage.querySelector('[data-yc-canvas]');
    const img = stage.querySelector('[data-yc-img]');
    const photo = stage.querySelector('[data-yc-photo]');
    const tilt = stage.querySelector('[data-yc-tilt]');
    const ctx = canvas && canvas.getContext ? canvas.getContext('2d') : null;

    if (!ctx || !img) {
        stage.classList.add('is-formed', 'is-fallback'); // tuval yoksa fotoğraf doğrudan görünür
        return;
    }

    const s = (cur = { stage, canvas, ctx, img, photo, tilt, parts: [], motes: [], px: 0, py: 0, raf: 0, anim: null, built: false });
    stage.classList.add('is-live');

    const start = () => {
        if (!stage.isConnected) return;
        try {
            build(s);
        } catch (e) {
            stage.classList.add('is-formed', 'is-fallback');
            return;
        }
        if (reduce) {
            stage.classList.add('is-formed');
            s.state = 'formed';
            drawRest(s);
        } else assemble(s, 1);
    };

    if (img.complete && img.naturalWidth) start();
    else {
        img.addEventListener('load', start, { once: true });
        img.addEventListener('error', () => stage.classList.add('is-formed', 'is-fallback'), { once: true });
    }
}

/* tuval ölçüsü ve fotoğrafın sahnedeki yeri; noktaların hedefleri buradan çıkar */
function measure(s) {
    const r = s.stage.getBoundingClientRect();
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    s.w = r.width;
    s.h = r.height;
    s.canvas.width = Math.round(r.width * dpr);
    s.canvas.height = Math.round(r.height * dpr);
    s.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    s.dpr = dpr;
    s.W = s.canvas.width;
    s.H = s.canvas.height;
    s.img32 = s.ctx.createImageData(s.W, s.H);
    s.u32 = new Uint32Array(s.img32.data.buffer);

    // eğimi geçici olarak sıfırlayıp düz konumu ölç
    const prev = s.tilt.style.transform;
    s.tilt.style.transition = 'none';
    s.tilt.style.transform = 'none';
    const p = s.photo.getBoundingClientRect();
    s.tilt.style.transform = prev;
    void s.tilt.offsetWidth;
    s.tilt.style.transition = '';

    s.pr = { x: p.left - r.left, y: p.top - r.top, w: p.width, h: p.height };
    s.cx = s.pr.x + s.pr.w / 2;
    s.cy = s.pr.y + s.pr.h * 0.42;
}

function build(s) {
    measure(s);
    const { pr } = s;
    const target = s.w < 700 ? 8000 : 22000; // sık noktalar: fotoğrafa yakın görünüm
    // ızgara cihaz pikseline oturtulur: noktalar eşit aralıklı, aralarında dikiş/boşluk oluşmaz
    const dpr = s.dpr;
    const stepD = Math.max(3, Math.round(Math.sqrt((pr.w * pr.h * dpr * dpr) / target)));
    const cols = Math.max(8, Math.floor((pr.w * dpr) / stepD));
    const rows = Math.max(8, Math.floor((pr.h * dpr) / stepD));
    const sx = stepD / dpr;
    const sy = sx;
    const ox = pr.x + (pr.w - cols * sx) / 2;
    const oy = pr.y + (pr.h - rows * sy) / 2;
    s.dotD = stepD - 1; // nokta boyu (cihaz pikseli), arada 1 piksel boşluk: her ekranda nokta dokusu

    const off = document.createElement('canvas');
    off.width = cols;
    off.height = rows;
    const octx = off.getContext('2d', { willReadFrequently: true });
    octx.drawImage(s.img, 0, 0, cols, rows);
    const data = octx.getImageData(0, 0, cols, rows).data;

    const parts = [];
    for (let j = 0; j < rows; j++) {
        for (let i = 0; i < cols; i++) {
            const u = (i + 0.5) / cols;
            const v = (j + 0.5) / rows;
            const m = maskWeight(u, v);
            if (Math.random() > m * 1.15 + 0.03) continue; // kenarlara doğru seyrelir
            const k = (j * cols + i) * 4;
            // noktalar arası boşluk resmi koyulaştırır: parlaklık ve kontrast hafifçe telafi edilir
            const r = lift(data[k]);
            const g = lift(data[k + 1]);
            const b = lift(data[k + 2]);
            const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
            // yüze uzaklık: önce yüz toplanır
            const fd = Math.hypot((u - 0.5) * 1.1, v - 0.3);
            parts.push({
                tx: ox + (i + 0.5) * sx,
                ty: oy + (j + 0.5) * sy,
                tz: (lum - 0.45) * 90 + (1 - fd) * 40, // parlak yerler öne: kabartma
                r, g, b, m,
                a: 0.3 + 0.7 * m, // kenarlarda koyu zemine karışır
                delay: fd * 1100 + Math.random() * 600,
                dur: 1650 + Math.random() * 700,
                curl: (Math.random() - 0.5) * 140, // yolda hafif kıvrım
                seed: Math.random(),
            });
        }
    }
    s.parts = parts;

    // portrenin çevresinde süzülen serbest zerreler (yalnızca netleşince görünür)
    const motes = [];
    const n = s.w < 700 ? 60 : 150;
    for (let q = 0; q < n; q++) {
        const a = Math.random() * Math.PI * 2;
        const d = 0.55 + Math.random() * 0.75;
        motes.push({
            x: s.cx + Math.cos(a) * pr.w * d,
            y: s.cy + Math.sin(a) * pr.h * d * 0.75,
            z: Math.random() * 520 - 220,
            rad: 0.5 + Math.random() * 1.1,
            al: 0.15 + Math.random() * 0.5,
        });
    }
    s.motes = motes;
    s.built = true;
}

/* başlangıç (dağınık) konumları: sahnenin her yerinden, çoğu derinden */
function scatterFrom(s) {
    for (const p of s.parts) {
        p.sx = -0.1 * s.w + Math.random() * 1.2 * s.w;
        p.sy = -0.1 * s.h + Math.random() * 1.2 * s.h;
        p.sz = -1500 + Math.random() * 1700;
    }
}

/*
 * Çizim: noktalar tek tek canvas çağrısıyla değil, doğrudan piksel belleğine (ImageData) yazılır ve
 * karede bir kez ekrana basılır. ~20 bin noktada fillRect'e göre kat kat hızlıdır (kasma olmaz).
 */
function begin(s) {
    s.u32.fill(0);
}

/* zf: uçuştaki derinlik (perspektif ölçeği; yerinde 0), zr: kabartma derinliği (yalnızca imleçle kayma) */
function dot(s, x, y, zf, zr, r, g, b, a) {
    const sc = FOCAL / (FOCAL - zf);
    const d = (zf + zr) * PARALLAX;
    const X = (s.cx + (x - s.cx) * sc + s.px * d) * s.dpr;
    const Y = (s.cy + (y - s.cy) * sc + s.py * d) * s.dpr;
    const n = Math.max(1, Math.round(s.dotD * sc));
    let x0 = Math.round(X - n / 2);
    let y0 = Math.round(Y - n / 2);
    let x1 = x0 + n;
    let y1 = y0 + n;
    if (x0 < 0) x0 = 0;
    if (y0 < 0) y0 = 0;
    if (x1 > s.W) x1 = s.W;
    if (y1 > s.H) y1 = s.H;
    if (x0 >= x1 || y0 >= y1) return;
    const c = (((a * 255) | 0) << 24 | (b & 255) << 16 | (g & 255) << 8 | (r & 255)) >>> 0;
    const u = s.u32;
    const W = s.W;
    const round = n >= 4; // büyük noktaların köşeleri kırpılır: yuvarlak görünüm
    for (let yy = y0; yy < y1; yy++) {
        const row = yy * W;
        const edgeY = round && (yy === y0 || yy === y1 - 1);
        for (let xx = x0; xx < x1; xx++) {
            if (edgeY && (xx === x0 || xx === x1 - 1)) continue;
            u[row + xx] = c;
        }
    }
}

function end(s, motes) {
    s.ctx.putImageData(s.img32, 0, 0);
    if (motes > 0) drawMotes(s, motes);
}

/* toplanma: speed < 1 ise daha kısa sürer (yeniden toplanma) */
function assemble(s, speed) {
    scatterFrom(s);
    s.stage.classList.remove('is-formed', 'is-scatter');
    const arrive = (1580 + 2350) * speed; // en geç noktanın varışı
    const moteLen = 900;
    run(s, (t) => {
        if (t > arrive - 600 && !s.stage.classList.contains('is-formed')) s.stage.classList.add('is-formed');
        begin(s);
        for (const p of s.parts) {
            const k = clamp01((t - p.delay * speed) / (p.dur * speed));
            if (k <= 0) continue;
            const e = easeInOut(k);
            const w = Math.sin(k * Math.PI) * p.curl;
            const c = k * k; // renk: altından gerçeğe
            dot(s,
                p.sx + (p.tx - p.sx) * e + w,
                p.sy + (p.ty - p.sy) * e - w * 0.4,
                (p.sz - p.tz) * (1 - e),
                p.tz,
                GOLD[0] + (p.r - GOLD[0]) * c,
                GOLD[1] + (p.g - GOLD[1]) * c,
                GOLD[2] + (p.b - GOLD[2]) * c,
                Math.min(1, k * 3) * p.a);
        }
        end(s, clamp01((t - arrive) / moteLen)); // çevre zerreleri belirir
        return t < arrive + moteLen;
    }, () => {
        s.state = 'formed';
        drawRest(s);
    });
    s.state = 'assembling';
}

function drawMotes(s, f) {
    const ctx = s.ctx;
    ctx.fillStyle = `rgb(${GOLD[0]},${GOLD[1]},${GOLD[2]})`;
    for (const m of s.motes) {
        const sc = FOCAL / (FOCAL - m.z);
        const X = s.cx + (m.x - s.cx) * sc + s.px * m.z * PARALLAX;
        const Y = s.cy + (m.y - s.cy) * sc + s.py * m.z * PARALLAX;
        ctx.globalAlpha = m.al * f;
        ctx.beginPath();
        ctx.arc(X, Y, m.rad * sc, 0, Math.PI * 2);
        ctx.fill();
    }
    ctx.globalAlpha = 1;
}

/* tamamlanmış portre: tüm noktalar yerinde (imleç hareketinde yeniden çizilir) */
function drawRest(s) {
    begin(s);
    for (const p of s.parts) dot(s, p.tx, p.ty, 0, p.tz, p.r, p.g, p.b, p.a);
    end(s, 1);
}

/* giriş: portre toza dağılıp yukarı süzülür */
function scatter(s) {
    if (!s.built) return;
    s.stage.classList.add('is-scatter');
    for (const p of s.parts) {
        p.ex = p.tx + (p.seed - 0.5) * 220;
        p.ey = p.ty - 160 - Math.random() * 420;
        p.ez = -300 + Math.random() * 700;
        p.sd = ((p.ty - s.pr.y) / s.pr.h) * 380 + Math.random() * 260; // üstten başlar
    }
    run(s, (t) => {
        begin(s);
        for (const p of s.parts) {
            const k = clamp01((t - p.sd) / 1150);
            if (k >= 1) continue;
            const e = easeInOut(k);
            const c = clamp01(k * 2.2);
            dot(s,
                p.tx + (p.ex - p.tx) * e,
                p.ty + (p.ey - p.ty) * e,
                (p.ez - p.tz) * e,
                p.tz,
                p.r + (GOLD[0] - p.r) * c,
                p.g + (GOLD[1] - p.g) * c,
                p.b + (GOLD[2] - p.b) * c,
                p.a * (1 - k));
        }
        end(s, 0);
        return t < 1850;
    }, () => {
        s.state = 'gone';
        begin(s);
        end(s, 0);
    });
    s.state = 'scattering';
    clearTimeout(s.back);
    // sayfa değişmediyse (hatalı bilgi) portre yeniden toplanır
    s.back = setTimeout(() => {
        if (s === cur && s.stage.isConnected) assemble(s, 0.6);
    }, 2700);
}

/* tek bir rAF döngüsü: frame(t) true döndükçe sürer */
function run(s, frame, done) {
    cancelAnimationFrame(s.raf);
    const t0 = performance.now();
    s.anim = (now) => {
        if (!s.stage.isConnected) return;
        if (frame(now - t0)) s.raf = requestAnimationFrame(s.anim);
        else {
            s.anim = null;
            done();
        }
    };
    s.raf = requestAnimationFrame(s.anim);
}

/* imleç: portre CSS ile döner, tozlar derinliklerine göre kayar */
let pointerRaf = 0;
document.addEventListener('pointermove', (e) => {
    const s = cur;
    if (!s || !finePointer || !s.stage.isConnected) return;
    const r = s.stage.getBoundingClientRect();
    s.px = Math.max(-1, Math.min(1, (e.clientX - (r.left + r.width / 2)) / (r.width / 2)));
    s.py = Math.max(-1, Math.min(1, (e.clientY - (r.top + r.height / 2)) / (r.height / 2)));
    if (!pointerRaf) pointerRaf = requestAnimationFrame(applyPointer);
}, { passive: true });

document.documentElement.addEventListener('pointerleave', () => {
    const s = cur;
    if (!s) return;
    s.px = 0;
    s.py = 0;
    if (!pointerRaf) pointerRaf = requestAnimationFrame(applyPointer);
});

function applyPointer() {
    pointerRaf = 0;
    const s = cur;
    if (!s || !s.stage.isConnected) return;
    s.tilt.style.transform = `rotateX(${(-s.py * 6).toFixed(2)}deg) rotateY(${(s.px * 9).toFixed(2)}deg)`;
    if (s.state === 'formed') drawRest(s); // geçiş sürerken zaten her karede çiziliyor
}

/* pencere boyutu değişince hedefler yeniden hesaplanır (animasyon sürüyorsa sonuna atlanır) */
let resizeTimer = 0;
window.addEventListener('resize', () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
        const s = cur;
        if (!s || !s.built || !s.stage.isConnected) return;
        cancelAnimationFrame(s.raf);
        build(s);
        s.stage.classList.add('is-formed');
        s.stage.classList.remove('is-scatter');
        s.state = 'formed';
        drawRest(s);
    }, 180);
});

document.addEventListener('submit', (e) => {
    const s = cur;
    if (!s || !s.stage.isConnected || !e.target.closest('.fi-simple-main')) return;
    scatter(s);
}, true);

initStage();
document.addEventListener('DOMContentLoaded', initStage);
document.addEventListener('livewire:navigated', initStage);

/*
 * Kod adımı (e-posta doğrulaması):
 *  - geri sayım: kodun geçerlilik süresi ve "yeni kod gönder" bekleme süresi (saniyede bir metin günceller)
 *  - rakam yazılınca kutu küçülüp yerine oturur; 6 rakam tamamlanıp gönderilirken kutular altına döner
 *  - kod yanlışsa kutular sallanır, temizlenir, ilk kutuya dönülür
 * Livewire her güncellemede kendi HTML'ini geri yazdığı için eklenen işaretler her seferinde yeniden uygulanır.
 */
const codeState = { busy: false, offset: null, nowAttr: null };

const fmt = (s) => `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;

function codeForm() {
    return document.getElementById('multiFactorChallengeForm');
}

function tickCode() {
    const box = document.querySelector('[data-yc-code-timer]');
    if (!box) return;
    // sunucu saati ile tarayıcı saati farkı (yalnızca sunucu yeni değer gönderince yeniden hesaplanır)
    if (box.dataset.now !== codeState.nowAttr) {
        codeState.nowAttr = box.dataset.now;
        codeState.offset = Number(box.dataset.now) - Date.now() / 1000;
    }
    const now = Date.now() / 1000 + (codeState.offset || 0);
    const left = Math.max(0, Math.round(Number(box.dataset.expires) - now));
    const wait = Math.max(0, Math.ceil(Number(box.dataset.resend) - now));

    const timer = box.querySelector('.yc-timer');
    const text = box.querySelector('[data-yc-timer-text]');
    if (timer && text) {
        if (left > 0) {
            const b = text.querySelector('[data-yc-left]');
            if (b) { if (b.textContent !== fmt(left)) b.textContent = fmt(left); }
            else text.innerHTML = `Kodun geçerlilik süresi: <b data-yc-left>${fmt(left)}</b>`;
        } else if (text.textContent !== 'Kodun süresi doldu; yukarıdan yeni kod isteyin.') {
            text.textContent = 'Kodun süresi doldu; yukarıdan yeni kod isteyin.';
        }
        timer.classList.toggle('is-low', left > 0 && left <= 60);
        timer.classList.toggle('is-expired', left === 0);
    }

    const resend = codeForm()?.querySelector('.fi-ac-link-action');
    if (resend) {
        if (wait > 0) { if (resend.dataset.wait !== fmt(wait)) resend.dataset.wait = fmt(wait); }
        else if (resend.dataset.wait) delete resend.dataset.wait;
        resend.classList.toggle('is-ready', left === 0);
    }
}

function decorateDigits() {
    codeForm()?.querySelectorAll('.fi-one-time-code-input-digit').forEach((d) => d.classList.toggle('is-filled', d.value !== ''));
}

function onBusyChange(busy) {
    const ctn = codeForm()?.querySelector('.fi-one-time-code-input-ctn');
    if (!ctn) return;
    if (busy) {
        const digits = [...ctn.querySelectorAll('.fi-one-time-code-input-digit')];
        if (digits.length && digits.every((d) => d.value !== '')) ctn.classList.add('is-checking');
        return;
    }
    ctn.classList.remove('is-checking');
    decorateDigits();
    // yanıt geldi ve sayfa değişmedi: hata varsa salla, temizle, baştan yazdır
    if (codeForm()?.querySelector('[data-validation-error]')) {
        if (!reduce) {
            ctn.classList.remove('is-shake');
            void ctn.offsetWidth;
            ctn.classList.add('is-shake');
            ctn.addEventListener('animationend', () => ctn.classList.remove('is-shake'), { once: true });
        }
        setTimeout(() => {
            const data = window.Alpine && window.Alpine.$data(ctn);
            if (data && typeof data.distribute === 'function') {
                data.distribute('');
                data.commit();
                data.focusInput ? data.focusInput(0) : ctn.querySelector('input')?.focus();
            }
            decorateDigits();
        }, reduce ? 0 : 450);
    }
}

document.addEventListener('input', (e) => {
    const d = e.target;
    if (!(d instanceof HTMLInputElement) || !d.classList.contains('fi-one-time-code-input-digit')) return;
    // yapıştırınca tüm kutular dolar: hepsi sırayla oturur
    const digits = [...d.parentElement.querySelectorAll('.fi-one-time-code-input-digit')];
    requestAnimationFrame(() => {
        digits.forEach((x) => {
            const filled = x.value !== '';
            if (filled && !x.classList.contains('is-filled') && !reduce) {
                x.classList.add('is-pop');
                void x.offsetWidth;
                x.classList.remove('is-pop');
            }
            x.classList.toggle('is-filled', filled);
        });
    });
}, true);

// gönder düğmesinin "meşgul" durumu: kod kontrol ediliyor / yanıt geldi
new MutationObserver(() => {
    const btn = codeForm()?.querySelector('button[type="submit"]');
    const busy = btn ? btn.getAttribute('aria-busy') === 'true' : false;
    if (busy !== codeState.busy) {
        codeState.busy = busy;
        onBusyChange(busy);
    }
    tickCode();
}).observe(document.documentElement, { subtree: true, childList: true, attributes: true, attributeFilter: ['aria-busy', 'data-now'] });

setInterval(tickCode, 1000);
