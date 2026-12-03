import 'trix';

// Reveal elements as they enter the viewport.
function initReveal() {
    const items = document.querySelectorAll('[data-reveal]:not(.is-visible)');
    if (!('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-visible'));
        return;
    }
    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    items.forEach((el) => io.observe(el));
}

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Spotlight: one delegated listener feeds the cursor position to the hovered [data-spotlight] card.
document.addEventListener('pointermove', (event) => {
    const card = event.target.closest?.('[data-spotlight]');
    if (!card) return;
    const rect = card.getBoundingClientRect();
    card.style.setProperty('--spot-x', `${event.clientX - rect.left}px`);
    card.style.setProperty('--spot-y', `${event.clientY - rect.top}px`);
}, { passive: true });

// Parallax: shift [data-parallax] layers while their section is on screen (one rAF per frame).
let parallaxQueued = false;
function updateParallax() {
    parallaxQueued = false;
    document.querySelectorAll('[data-parallax]').forEach((el) => {
        const rect = el.parentElement.getBoundingClientRect();
        if (rect.bottom < 0 || rect.top > window.innerHeight) return;
        const speed = parseFloat(el.dataset.parallax) || 0.25;
        el.style.setProperty('--parallax', `${Math.round(-rect.top * speed)}px`);
    });
}
window.addEventListener('scroll', () => {
    if (parallaxQueued || prefersReducedMotion()) return;
    parallaxQueued = true;
    requestAnimationFrame(updateParallax);
}, { passive: true });

// Gold progress line while the next page loads (regular same-site links only).
document.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (link.target && link.target !== '_self') return;
    if (link.hasAttribute('download') || link.hasAttribute('wire:navigate')) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || !['http:', 'https:'].includes(url.protocol)) return;
    if (url.pathname === location.pathname && url.search === location.search) return; // same page or #anchor
    document.documentElement.classList.add('is-navigating');
});
// Coming back via the back/forward cache should not leave the bar running.
window.addEventListener('pageshow', () => document.documentElement.classList.remove('is-navigating'));

// Keep the theme class after wire:navigate page swaps.
function applyTheme() {
    let saved = null;
    try { saved = localStorage.getItem('theme'); } catch (e) { /* storage unavailable */ }
    const dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
    document.documentElement.classList.toggle('dark', dark);
    if (window.Alpine?.store('theme')) window.Alpine.store('theme').dark = dark;
}

// CMS preview (?sorot=<section>&menu=<menu name>, opened in the CMS "Lihat di website" panel): frame the
// sections that menu controls, label them, and scroll the first one into view.
const previewParams = new URLSearchParams(location.search);
const previewSection = previewParams.get('sorot');
if (previewSection) {
    document.addEventListener('DOMContentLoaded', () => {
        const menu = previewParams.get('menu') || 'CMS';
        document.querySelectorAll('[data-reveal]').forEach((el) => el.classList.add('is-visible'));
        const targets = [...document.querySelectorAll('[data-preview]')]
            .filter((el) => el.dataset.preview.split(/\s+/).includes(previewSection));

        targets.forEach((el) => {
            if (getComputedStyle(el).position === 'static') el.style.position = 'relative';
            const frame = document.createElement('span');
            frame.className = 'preview-frame';
            frame.setAttribute('aria-hidden', 'true');
            const badge = document.createElement('span');
            badge.textContent = `Diatur dari menu ${menu}`;
            frame.append(badge);
            el.append(frame);
        });

        // Tell the CMS panel the framed section is ready, without waiting for every image or map (load event).
        const ready = () => { if (window.parent !== window) window.parent.postMessage({ type: 'site-preview-ready' }, location.origin); };

        if (targets.length === 0) {
            const note = document.createElement('div');
            note.className = 'preview-empty';
            note.textContent = `Bagian dari menu ${menu} belum tampil di halaman ini karena belum ada isinya (atau semuanya nonaktif).`;
            document.body.append(note);
            ready();
            return;
        }
        // Prefer a section in the page body over the top bar, header or footer (which may also be framed).
        const inBody = targets.filter((el) => !el.closest('header, footer, .vt-topbar'));
        const first = (inBody.length ? inBody : targets).find((el) => el.offsetParent !== null) ?? targets[0];
        setTimeout(() => {
            const top = first.getBoundingClientRect().top + window.scrollY - 120;
            window.scrollTo({ top: Math.max(0, top), behavior: 'instant' });
            ready();
        }, 120);
    });
}

// Scroll reveals start once the page loader has lifted (immediately when there is none).
document.addEventListener('DOMContentLoaded', () => pageLoaderDone.then(initReveal));
document.addEventListener('livewire:navigated', () => { applyTheme(); initReveal(); });
// Page loading bar at the top: shown only when a navigation or Livewire request takes noticeably long.
// The bar lives on <html>, so it survives wire:navigate body swaps; a full page load replaces it.
const pageProgress = (() => {
    let bar = null;
    let trickleTimer = null;
    let showTimer = null;
    let safetyTimer = null;
    let value = 0;

    const element = () => {
        if (!bar?.isConnected) {
            bar = document.createElement('div');
            bar.className = 'page-progress';
            bar.setAttribute('aria-hidden', 'true');
            document.documentElement.append(bar);
        }
        return bar;
    };
    const set = (next) => { value = next; element().style.transform = `scaleX(${next})`; };
    const trickle = () => { set(value + (0.92 - value) * 0.12); trickleTimer = setTimeout(trickle, 250); };
    const clear = () => { clearTimeout(trickleTimer); clearTimeout(showTimer); clearTimeout(safetyTimer); };

    return {
        start(delay = 120) {
            clear();
            const el = element();
            el.classList.remove('is-done');
            set(0.06);
            showTimer = setTimeout(() => el.classList.add('is-visible'), delay);
            trickleTimer = setTimeout(trickle, delay);
            // File downloads never leave the page: never leave the bar hanging.
            safetyTimer = setTimeout(() => this.done(), 15000);
        },
        done() {
            clear();
            if (!bar?.isConnected || !bar.classList.contains('is-visible')) {
                bar?.classList.remove('is-visible');
                return;
            }
            set(1);
            bar.classList.add('is-done');
            setTimeout(() => { bar.classList.remove('is-visible', 'is-done'); set(0); }, 450);
        },
    };
})();

// Full-screen page loader (x-page-loader): first page of the browser session only. The percentage follows the
// real loading progress (document state + images above the fold), the intro plays for at least ~1.6 s, and the
// loader never stays longer than 5 s. Later pages use the thin bar below.
const pageLoaderDone = new Promise((resolve) => {
    const root = document.documentElement;
    const loader = document.querySelector('.page-loader');
    if (!loader || root.classList.contains('is-loaded')) {
        resolve();
        return;
    }

    const percentText = loader.querySelector('[data-loader-percent]');
    const bar = loader.querySelector('[data-loader-bar]');
    const minimumMs = 2000;
    const maximumMs = 5000;
    let shown = 0;
    let finished = false;

    const target = () => {
        const elapsed = performance.now();
        if (document.readyState === 'complete' && elapsed >= minimumMs) return 100;
        const images = [...document.images].filter((img) => img.loading !== 'lazy' && !loader.contains(img));
        const imageShare = images.length ? images.filter((img) => img.complete).length / images.length : 1;
        const documentShare = { loading: 0.15, interactive: 0.55, complete: 1 }[document.readyState] ?? 0.15;
        // Real progress, but paced by time so the intro does not finish in a blink.
        const real = 100 * (0.5 * documentShare + 0.5 * imageShare);
        return Math.min(96, real, 8 + (elapsed / minimumMs) * 88);
    };

    const finish = () => {
        if (finished) return;
        finished = true;
        if (percentText) percentText.textContent = '100';
        bar?.style.setProperty('--progress', '1');
        setTimeout(() => {
            root.classList.add('is-loaded');
            try { sessionStorage.setItem('page-loaded', '1'); } catch (e) { /* storage unavailable */ }
            resolve();
            setTimeout(() => { loader.remove(); root.classList.add('loader-skip'); }, 1500);
        }, 280);
    };

    const tick = () => {
        if (finished) return;
        const goal = target();
        shown += (goal - shown) * 0.12;
        if (goal === 100 && shown > 99.4) return finish();
        if (performance.now() > maximumMs) return finish();
        if (percentText) percentText.textContent = String(Math.floor(shown));
        bar?.style.setProperty('--progress', (shown / 100).toFixed(3));
        requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
});

// Regular page navigation (public site): same-origin links and forms that really leave the page.
document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest?.('a[href]');
    if (!link || (link.target && link.target !== '_self') || link.hasAttribute('download') || link.hasAttribute('data-no-progress')) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || !/^https?:$/.test(url.protocol)) return;
    if (url.pathname === location.pathname && url.search === location.search) return; // anchor on the same page
    if (/\/(storage|unduh)\b|\/unduh$/.test(url.pathname)) return; // file downloads
    pageProgress.start();
});
document.addEventListener('submit', (event) => { if (!event.defaultPrevented) pageProgress.start(); });
window.addEventListener('pageshow', () => pageProgress.done());

// CMS (wire:navigate) and Livewire actions such as search/pagination: only when slower than ~0.4 s.
document.addEventListener('livewire:navigate', () => pageProgress.start());
document.addEventListener('livewire:navigated', () => pageProgress.done());

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('morphed', () => requestAnimationFrame(initReveal));

    let pending = 0;
    window.Livewire.interceptRequest(({ onSend, onFinish, onCancel }) => {
        let finished = false;
        const finish = () => {
            if (finished) return;
            finished = true;
            pending = Math.max(0, pending - 1);
            if (pending === 0) pageProgress.done();
        };
        onSend(() => { if (pending++ === 0) pageProgress.start(400); });
        onFinish(finish);
        onCancel(finish);
    });
});

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    // Light/dark switch. The initial class is set by an inline script in <head> to avoid a flash.
    Alpine.store('theme', {
        dark: document.documentElement.classList.contains('dark'),
        toggle() {
            this.dark = !this.dark;
            document.documentElement.classList.toggle('dark', this.dark);
            try { localStorage.setItem('theme', this.dark ? 'dark' : 'light'); } catch (e) { /* storage unavailable */ }
        },
    });

    // Local preview (blob: URL) of the image just picked in a CMS upload field, keyed by field name. The
    // server preview URL (signed Livewire route) can be blocked by the hosting CDN, so images prefer this.
    Alpine.store('uploadPreviews', {});
    document.addEventListener('change', (event) => {
        const input = event.target;
        const model = input instanceof HTMLInputElement && input.type === 'file' ? input.getAttribute('wire:model') : null;
        if (!model?.startsWith('uploads.')) return;

        const field = model.slice('uploads.'.length);
        const previews = Alpine.store('uploadPreviews');
        if (previews[field]) URL.revokeObjectURL(previews[field]);
        const file = input.files?.[0];
        previews[field] = file && file.type.startsWith('image/') ? URL.createObjectURL(file) : null;
    }, true);

    // Animated number that counts up once it becomes visible.
    Alpine.data('counter', (target = 0, duration = 1600) => ({
        value: 0,
        init() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                this.value = target;
                return;
            }
            const io = new IntersectionObserver(([entry]) => {
                if (!entry.isIntersecting) return;
                io.disconnect();
                const start = performance.now();
                const tick = (now) => {
                    // The first frame's timestamp can precede `start`; clamp so the value never goes negative.
                    const p = Math.max(0, Math.min((now - start) / duration, 1));
                    this.value = Math.round(target * (1 - Math.pow(1 - p, 3)));
                    if (p < 1) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
            });
            io.observe(this.$el);
        },
    }));

    // Simple autoplaying slider.
    Alpine.data('slider', (count = 1, interval = 6500) => ({
        active: 0,
        count,
        timer: null,
        init() { this.play(); },
        play() {
            clearInterval(this.timer);
            if (this.count > 1) this.timer = setInterval(() => this.next(), interval);
        },
        next() { this.active = (this.active + 1) % this.count; },
        prev() { this.active = (this.active - 1 + this.count) % this.count; },
        go(i) { this.active = i; this.play(); },
        destroy() { clearInterval(this.timer); },
    }));

    // Photo focal point picker ("x% y%" for CSS object-position), synced to a Livewire property.
    // CMS "Lihat di website": the public page in a side panel, scrolled to the section this menu controls.
    // Desktop mode renders the page at 1280 px and scales it down to fit; HP mode shows it at 390 px.
    Alpine.data('sitePreview', (locations) => ({
        locations,
        open: false,
        started: false,
        active: 0,
        device: 'desktop',
        loading: true,
        nonce: 0,
        scale: 1,
        height: 800,

        init() {
            // The preview page reports when its framed section is in view (see "CMS preview" above).
            window.addEventListener('message', (event) => {
                if (event.origin === location.origin && event.data?.type === 'site-preview-ready'
                    && event.source === this.$refs.frame?.contentWindow) {
                    this.loading = false;
                }
            });
        },
        // Start loading while the pointer is on the button, so the panel is usually ready on click.
        warm() {
            if (this.started) return;
            this.active = this.preferredIndex();
            this.started = true;
            this.reload();
        },
        show() {
            const index = this.preferredIndex();
            if (!this.started || index !== this.active) {
                this.active = index;
                this.started = true;
                this.reload();
            }
            this.open = true;
            this.$nextTick(() => this.fit());
        },
        // Profil Instansi: start at the location of the tab being edited.
        preferredIndex() {
            const tab = this.$wire?.tab;
            const index = tab ? this.locations.findIndex((location) => location.tab === tab) : -1;
            return index >= 0 ? index : this.active;
        },
        select(index) { this.active = index; this.reload(); },
        setDevice(device) { this.device = device; this.$nextTick(() => this.fit()); },
        reload() { this.loading = true; this.nonce = Date.now(); },
        get src() {
            const url = new URL(this.locations[this.active].url, location.href);
            url.searchParams.set('t', this.nonce);
            return url.toString();
        },
        get pageWidth() { return this.device === 'desktop' ? 1280 : 390; },
        fit() {
            const viewport = this.$refs.viewport;
            if (!viewport) return;
            const available = this.device === 'desktop' ? viewport.clientWidth : viewport.clientWidth - 32;
            this.scale = Math.min(1, available / this.pageWidth);
            this.height = (viewport.clientHeight - (this.device === 'mobile' ? 32 : 0)) / this.scale;
        },
        get frameStyle() { return `width: ${this.pageWidth}px; height: ${this.height}px; transform: scale(${this.scale});`; },
        get frameBoxStyle() { return `width: ${this.pageWidth * this.scale}px; height: ${this.height * this.scale}px;`; },
    }));

    // CMS single-paragraph text field (x-admin.text-field) that grows with its content.
    Alpine.data('autoGrow', (max = 255) => ({
        max,
        length: 0,
        init() {
            const field = this.$refs.field;
            this.$nextTick(() => this.fit());
            // Also refit when the field becomes visible (drawer/tab opens) or its width changes.
            new ResizeObserver(() => this.fit()).observe(field.parentElement);
            // Value set by Livewire (opening another record for editing) does not fire "input".
            window.Livewire?.hook('morph.updated', ({ el }) => { if (el === field) requestAnimationFrame(() => this.fit()); });
        },
        // Line breaks are stopped before they reach the field: wire:model reads the value before any
        // "input" handler could clean it up.
        blockLineBreak(event) {
            if (event.inputType === 'insertLineBreak' || event.inputType === 'insertParagraph') event.preventDefault();
        },
        pastePlain(event) {
            const text = event.clipboardData?.getData('text') ?? '';
            if (!/[\r\n]/.test(text)) return;
            event.preventDefault();
            const field = this.$refs.field;
            field.setRangeText(text.replace(/\s*[\r\n]+\s*/g, ' '), field.selectionStart, field.selectionEnd, 'end');
            field.dispatchEvent(new Event('input', { bubbles: true }));
        },
        fit() {
            const field = this.$refs.field;
            this.length = field.value.length;
            if (!field.offsetParent) return;
            field.style.height = 'auto';
            field.style.height = `${field.scrollHeight + 2}px`;
        },
    }));

    Alpine.data('photoFocus', (initial, fallback, model) => ({
        x: 50,
        y: 20,
        dragging: false,
        init() { this.apply(initial) || this.apply(fallback); },
        apply(value) {
            const match = /^(\d{1,3})% (\d{1,3})%$/.exec(value || '');
            if (!match) return false;
            this.x = Math.min(100, +match[1]);
            this.y = Math.min(100, +match[2]);
            return true;
        },
        get value() { return `${this.x}% ${this.y}%`; },
        commit() { this.$wire.set(model, this.value, false); },
        pick(event) {
            const rect = this.$refs.area.getBoundingClientRect();
            const clamp = (n) => Math.round(Math.min(100, Math.max(0, n)));
            this.x = clamp(((event.clientX - rect.left) / rect.width) * 100);
            this.y = clamp(((event.clientY - rect.top) / rect.height) * 100);
            this.commit();
        },
        start(event) { this.dragging = true; event.currentTarget.setPointerCapture?.(event.pointerId); this.pick(event); },
        move(event) { if (this.dragging) this.pick(event); },
        stop() { this.dragging = false; },
        reset() { this.apply(fallback); this.commit(); },
    }));

    // Trix editor bound to a Livewire property.
    Alpine.data('richtext', (model) => ({
        init() {
            const editor = this.$refs.trix;
            const sync = () => {
                const value = this.$wire.get(model) ?? '';
                if (editor.value !== value) editor.editor.loadHTML(value);
            };
            editor.addEventListener('trix-initialize', sync, { once: true });
            editor.addEventListener('trix-change', () => this.$wire.set(model, editor.value, false));
            this.$wire.$watch(model, (v) => { if (editor.editor && editor.value !== v) editor.editor.loadHTML(v ?? ''); });
        },
    }));
});
