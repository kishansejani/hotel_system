import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Chart = Chart;

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

/** Small JSON helper used by every live screen. */
window.api = async (url, method = 'GET', body = null) => {
    const res = await fetch(url, {
        method,
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: body ? JSON.stringify(body) : null,
        credentials: 'same-origin',
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        const msg = data.message || (data.errors && Object.values(data.errors)[0]?.[0]) || 'Something went wrong';
        throw new Error(msg);
    }
    return data;
};

window.money = (n) => {
    const cur = document.querySelector('meta[name="currency"]')?.content || 'Rs';
    return cur + ' ' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
};

/** Minutes:seconds since an ISO timestamp. */
window.elapsed = (iso, now = Date.now()) => {
    const s = Math.max(0, Math.floor((now - new Date(iso).getTime()) / 1000));
    const m = Math.floor(s / 60);
    return `${m}:${String(s % 60).padStart(2, '0')}`;
};

/** Short "ding" using WebAudio (no sound file needed). */
window.ding = () => {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        [880, 1320].forEach((f, i) => {
            const o = ctx.createOscillator();
            const g = ctx.createGain();
            o.frequency.value = f;
            o.connect(g);
            g.connect(ctx.destination);
            const t = ctx.currentTime + i * 0.18;
            g.gain.setValueAtTime(0.25, t);
            g.gain.exponentialRampToValueAtTime(0.001, t + 0.3);
            o.start(t);
            o.stop(t + 0.3);
        });
    } catch (e) { /* audio blocked until user interacts */ }
};

/** Global toast store: $store.toast.show('Saved') */
document.addEventListener('alpine:init', () => {
    Alpine.store('toast', {
        msg: '',
        type: 'success',
        visible: false,
        timer: null,
        show(msg, type = 'success') {
            this.msg = msg;
            this.type = type;
            this.visible = true;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => (this.visible = false), 3200);
        },
    });

    /** Cart persisted per table in localStorage. */
    Alpine.store('cart', {
        key: null,
        lines: [],
        init() {},
        load(tableCode) {
            this.key = 'cart:' + tableCode;
            try { this.lines = JSON.parse(localStorage.getItem(this.key)) || []; } catch { this.lines = []; }
        },
        save() { localStorage.setItem(this.key, JSON.stringify(this.lines)); },
        qty(id) { return this.lines.find((l) => l.id === id)?.qty || 0; },
        add(item, qty = 1) {
            const line = this.lines.find((l) => l.id === item.id);
            if (line) line.qty += qty;
            else this.lines.push({ id: item.id, name: item.name, price: item.price, qty, notes: '' });
            this.save();
        },
        dec(id) {
            const line = this.lines.find((l) => l.id === id);
            if (!line) return;
            line.qty--;
            if (line.qty <= 0) this.lines = this.lines.filter((l) => l.id !== id);
            this.save();
        },
        clear() { this.lines = []; this.save(); },
        get count() { return this.lines.reduce((s, l) => s + l.qty, 0); },
        get subtotal() { return this.lines.reduce((s, l) => s + l.qty * l.price, 0); },
    });
});

window.Alpine = Alpine;
Alpine.start();
