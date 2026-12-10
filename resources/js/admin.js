/*
 * Panel: "Vurgula" düğmeli metin kutusu (App\Filament\Forms\EmphasisInput).
 *
 * Kullanıcı kelimeyi seçip Vurgula'ya basar; kelime kutuda italik ve renkli görünür.
 * Veri sitedeki eski biçimde saklanır: vurgulu kısım *yıldız* içinde. Kullanıcının
 * yazdığı yıldız işaretleri atılır (yanlışlıkla vurgu olmasın diye).
 */
(function () {
    const escape = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    /** *yıldız* → <em> (sunucudaki EmphasisInput::starsToHtml ile aynı) */
    function toHtml(text) {
        return escape(String(text ?? ''))
            .replace(/\*(.+?)\*/gsu, '<em>$1</em>')
            .replace(/\n/g, '<br>');
    }

    const isEm = (n) => n && n.nodeType === 1 && (n.tagName === 'EM' || n.tagName === 'I');
    const isBlock = (n) => n && n.nodeType === 1 && /^(DIV|P|LI|H[1-6]|BLOCKQUOTE)$/.test(n.tagName);

    /** Kutunun içeriği → *yıldızlı* düz metin */
    function serialize(root, multiline) {
        const plain = (node) => {
            let out = '';
            node.childNodes.forEach((n, i) => {
                if (n.nodeType === 3) {
                    out += n.nodeValue;
                } else if (n.nodeType === 1) {
                    if (n.tagName === 'BR') {
                        out += '\n';
                    } else {
                        if (isBlock(n) && i > 0) out += '\n';
                        out += plain(n);
                    }
                }
            });
            return out;
        };
        const walk = (node) => {
            let out = '';
            node.childNodes.forEach((n, i) => {
                if (n.nodeType === 3) {
                    out += n.nodeValue.replace(/\*/g, '');
                } else if (n.nodeType === 1) {
                    if (n.tagName === 'BR') {
                        out += '\n';
                    } else if (isEm(n)) {
                        const inner = plain(n).replace(/\*/g, '');
                        const m = inner.match(/^(\s*)([\s\S]*?)(\s*)$/);
                        out += m[2] === '' ? m[1] + m[3] : m[1] + '*' + m[2] + '*' + m[3];
                    } else {
                        if (isBlock(n) && i > 0) out += '\n';
                        out += walk(n);
                    }
                }
            });
            return out;
        };
        let text = walk(root).replace(/[​﻿]/g, '').replace(/ /g, ' ');
        if (!multiline) text = text.replace(/\s*\n\s*/g, ' ');
        // tarayıcının sona eklediği boş satırlar
        return text.replace(/\n+$/, '');
    }

    function closestEm(node, root) {
        while (node && node !== root) {
            if (isEm(node)) return node;
            node = node.parentNode;
        }
        return null;
    }

    function unwrap(el) {
        const parent = el.parentNode;
        while (el.firstChild) parent.insertBefore(el.firstChild, el);
        parent.removeChild(el);
        return parent;
    }

    /** yan yana vurguları birleştir, boş vurguları sil */
    function tidy(root) {
        root.querySelectorAll('i').forEach((i) => {
            const em = document.createElement('em');
            while (i.firstChild) em.appendChild(i.firstChild);
            i.replaceWith(em);
        });
        root.querySelectorAll('em em').forEach(unwrap);
        root.querySelectorAll('em').forEach((em) => {
            if (em.textContent === '') em.remove();
        });
        root.querySelectorAll('em').forEach((em) => {
            const next = em.nextSibling;
            if (isEm(next)) {
                while (next.firstChild) em.appendChild(next.firstChild);
                next.remove();
            }
        });
        root.normalize();
    }

    window.ycEmphasis = function ({ state, multiline, maxLength }) {
        return {
            state,
            multiline,
            maxLength,
            active: false,
            empty: true,
            tip: '',
            tipTimer: null,

            init() {
                this.empty = this.text() === '';
                this.$watch('state', (value) => {
                    if ((value ?? '') !== this.text()) {
                        this.$refs.editor.innerHTML = toHtml(value ?? '');
                        this.empty = this.text() === '';
                    }
                });
            },

            text() {
                return serialize(this.$refs.editor, this.multiline);
            },

            sync() {
                tidy(this.$refs.editor);
                const value = this.text();
                this.empty = value === '';
                if (this.empty) this.$refs.editor.innerHTML = '';
                if ((this.state ?? '') !== value) this.state = value;
                this.refresh();
            },

            selection() {
                const sel = window.getSelection();
                if (!sel || sel.rangeCount === 0) return null;
                const range = sel.getRangeAt(0);
                return this.$refs.editor.contains(range.commonAncestorContainer) ? { sel, range } : null;
            },

            refresh() {
                const s = this.selection();
                this.active = !!(s && closestEm(s.range.commonAncestorContainer, this.$refs.editor));
            },

            say(message) {
                this.tip = message;
                clearTimeout(this.tipTimer);
                this.tipTimer = setTimeout(() => (this.tip = ''), 3500);
            },

            toggle() {
                const editor = this.$refs.editor;
                const s = this.selection();
                if (!s) {
                    editor.focus();
                    this.say('Önce kutudaki kelimeyi fareyle seçin.');
                    return;
                }
                const { sel, range } = s;
                const em = closestEm(range.commonAncestorContainer, editor);

                if (em) {
                    // vurgulu kelimenin içindeyken: vurguyu kaldır
                    const first = em.firstChild;
                    const last = em.lastChild;
                    unwrap(em);
                    const r = document.createRange();
                    r.setStartBefore(first);
                    r.setEndAfter(last);
                    sel.removeAllRanges();
                    sel.addRange(r);
                } else if (range.collapsed) {
                    this.say('Önce vurgulanacak kelimeyi fareyle seçin.');
                    return;
                } else {
                    const fragment = range.extractContents();
                    fragment.querySelectorAll('em, i').forEach(unwrap);
                    fragment.querySelectorAll('div, p').forEach(unwrap);
                    const wrapper = document.createElement('em');
                    wrapper.appendChild(fragment);
                    range.insertNode(wrapper);
                    const r = document.createRange();
                    r.selectNodeContents(wrapper);
                    sel.removeAllRanges();
                    sel.addRange(r);
                }
                this.sync();
            },

            /**
             * Vurgulu kelimenin hemen başına / sonuna yazılan metin vurgunun dışına gider
             * (tarayıcı varsayılanında yazmaya italik devam ediliyordu; kişi bunu istemez).
             */
            beforeInput(e) {
                if (e.inputType !== 'insertText' || !e.data) return;
                const s = this.selection();
                if (!s || !s.range.collapsed) return;
                const { sel, range } = s;
                const em = closestEm(range.startContainer, this.$refs.editor);
                if (!em) return;

                const probe = document.createRange();
                probe.selectNodeContents(em);
                probe.setEnd(range.startContainer, range.startOffset);
                const before = probe.toString().length;
                const total = em.textContent.length;
                if (before !== total && before !== 0) return; // kelimenin ortası: vurgulu yazmaya devam

                e.preventDefault();
                const text = e.data.replace(/\*/g, '');
                const atEnd = before === total;
                const neighbour = atEnd ? em.nextSibling : em.previousSibling;
                let node;
                let offset;
                if (neighbour && neighbour.nodeType === 3) {
                    node = neighbour;
                    if (atEnd) {
                        node.nodeValue = text + node.nodeValue;
                        offset = text.length;
                    } else {
                        offset = node.nodeValue.length + text.length;
                        node.nodeValue = node.nodeValue + text;
                    }
                } else {
                    node = document.createTextNode(text);
                    em.parentNode.insertBefore(node, atEnd ? em.nextSibling : em);
                    offset = text.length;
                }
                const r = document.createRange();
                r.setStart(node, offset);
                r.collapse(true);
                sel.removeAllRanges();
                sel.addRange(r);
                this.sync();
            },

            keydown(e) {
                const mod = e.ctrlKey || e.metaKey;
                if (mod && (e.key === 'i' || e.key === 'I')) {
                    e.preventDefault();
                    this.toggle();
                    return;
                }
                // kalın / altı çizili yok: tasarım yalnızca vurguyu tanır
                if (mod && ['b', 'B', 'u', 'U'].includes(e.key)) {
                    e.preventDefault();
                    return;
                }
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (this.multiline) {
                        if (!document.execCommand('insertLineBreak')) document.execCommand('insertHTML', false, '<br>');
                        this.sync();
                    }
                    return;
                }
                if (this.maxLength && !mod && e.key.length === 1) {
                    const s = this.selection();
                    if ((!s || s.range.collapsed) && this.text().replace(/\*/g, '').length >= this.maxLength) {
                        e.preventDefault();
                        this.say('Bu alan en fazla ' + this.maxLength + ' karakter olabilir.');
                    }
                }
            },

            paste(e) {
                let text = (e.clipboardData || window.clipboardData).getData('text/plain') || '';
                text = text.replace(/\*/g, '').replace(/\r\n?/g, '\n');
                if (!this.multiline) text = text.replace(/\s*\n\s*/g, ' ');
                if (!document.execCommand('insertText', false, text)) {
                    const s = this.selection();
                    if (s) {
                        s.range.deleteContents();
                        s.range.insertNode(document.createTextNode(text));
                    }
                }
                this.sync();
            },
        };
    };
})();

/**
 * Ajanda: sürükle-bırak (tekrarsız kayıtlar başka güne / saate taşınır) ve
 * haftalık görünümdeki "şimdi" çizgisinin dakikada bir ilerlemesi.
 */
window.ycAgenda = function ($wire) {
    return {
        dragging: null,
        drag(e, id) {
            this.dragging = id;
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', String(id));
        },
        end() {
            this.dragging = null;
            this.$root.querySelectorAll('.is-drop').forEach((el) => el.classList.remove('is-drop'));
        },
        over(e) {
            if (this.dragging === null) return;
            e.dataTransfer.dropEffect = 'move';
            e.currentTarget.classList.add('is-drop');
        },
        leave(e) {
            if (!e.currentTarget.contains(e.relatedTarget)) e.currentTarget.classList.remove('is-drop');
        },
        drop(e, date, hour = null) {
            const id = this.dragging ?? parseInt(e.dataTransfer.getData('text/plain'), 10);
            this.end();
            if (!id) return;
            $wire.moveEntry(id, date, hour);
        },
    };
};

window.ycAgendaNow = function (minutes, hourHeight) {
    return {
        top: (minutes / 60) * hourHeight,
        init() {
            const start = Date.now();
            this.timer = setInterval(() => {
                const m = Math.min(minutes + (Date.now() - start) / 60000, 24 * 60 - 1);
                this.top = (m / 60) * hourHeight;
            }, 60000);
        },
        destroy() {
            clearInterval(this.timer);
        },
    };
};