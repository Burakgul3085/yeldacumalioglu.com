/*
 * Yönetim girişi sahnesi: kitap açılışta bir kez belirir, kapağı aralanır; imleçle hafifçe eğilir;
 * "Giriş yap" ile kapak tamamen açılır (hata olursa geri kapanır). Sürekli animasyon yok.
 */
const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function initStage() {
    const stage = document.querySelector('[data-yc-stage]');
    if (!stage || stage.dataset.ready) return;
    stage.dataset.ready = '1';

    // kapak aralanır
    setTimeout(() => stage.classList.add('is-ajar'), reduce ? 0 : 1500);

    // imleçle eğilme (yalnızca ince imleçli cihazlarda; rAF ile, yalnızca hareket olunca)
    const tilt = stage.querySelector('[data-yc-tilt]');
    if (tilt && !reduce && window.matchMedia('(pointer: fine)').matches) {
        let raf = 0;
        let px = 0;
        let py = 0;
        const apply = () => {
            raf = 0;
            tilt.style.transform = `rotateX(${(-py * 7).toFixed(2)}deg) rotateY(${(px * 10).toFixed(2)}deg)`;
        };
        document.addEventListener('pointermove', (e) => {
            const r = stage.getBoundingClientRect();
            px = Math.max(-1, Math.min(1, (e.clientX - (r.left + r.width / 2)) / (r.width / 2)));
            py = Math.max(-1, Math.min(1, (e.clientY - (r.top + r.height / 2)) / (r.height / 2)));
            if (!raf) raf = requestAnimationFrame(apply);
        }, { passive: true });
        document.addEventListener('pointerleave', () => {
            px = 0;
            py = 0;
            if (!raf) raf = requestAnimationFrame(apply);
        });
    }

    // giriş: kapak tamamen açılır; sayfa değişmezse (hatalı bilgi) geri aralanır
    document.addEventListener('submit', (e) => {
        if (!e.target.closest('.fi-simple-main')) return;
        stage.classList.add('is-open');
        clearTimeout(stage._close);
        stage._close = setTimeout(() => stage.classList.remove('is-open'), 2600);
    }, true);
}

initStage();
document.addEventListener('DOMContentLoaded', initStage);
document.addEventListener('livewire:navigated', initStage);
