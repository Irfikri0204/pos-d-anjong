import './bootstrap';

// Livewire 3 sudah membawa Alpine.js (beserta plugin persist, focus, collapse, dll).
// Menggunakan bundle ESM agar hanya ada SATU instance Alpine di halaman.
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import Chart from 'chart.js/auto';
import registerCharts from './charts';
import registerPos from './pos';

registerCharts(Alpine, Chart);
registerPos(Alpine, Livewire);

/**
 * Toast global.
 * Pemakaian dari JS  : window.toast('Pesan', 'success' | 'error' | 'warning' | 'info')
 * Dari Livewire      : $this->dispatch('toast', message: '...', type: 'success')
 */
Alpine.store('toasts', {
    items: [],
    counter: 0,
    push(message, type = 'success', timeout = 4000) {
        const id = ++this.counter;
        this.items.push({ id, message, type });
        setTimeout(() => this.remove(id), timeout);
    },
    remove(id) {
        this.items = this.items.filter((t) => t.id !== id);
    },
});

window.toast = (message, type = 'success') => Alpine.store('toasts').push(message, type);

window.addEventListener('toast', (e) => {
    const detail = Array.isArray(e.detail) ? e.detail[0] : e.detail;
    window.toast(detail.message, detail.type ?? 'success');
});

/**
 * Dialog konfirmasi global.
 * Tambahkan atribut data-confirm="Pesan konfirmasi" pada <form> mana pun.
 */
Alpine.store('confirm', {
    open: false,
    title: 'Konfirmasi',
    message: '',
    confirmText: 'Ya, lanjutkan',
    danger: true,
    onConfirm: null,
    ask({ title = 'Konfirmasi', message, confirmText = 'Ya, lanjutkan', danger = true, onConfirm }) {
        Object.assign(this, { title, message, confirmText, danger, onConfirm, open: true });
    },
    accept() {
        const cb = this.onConfirm;
        this.open = false;
        this.onConfirm = null;
        if (cb) cb();
    },
    cancel() {
        this.open = false;
        this.onConfirm = null;
    },
});

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') {
        return;
    }
    e.preventDefault();
    Alpine.store('confirm').ask({
        title: form.dataset.confirmTitle ?? 'Konfirmasi',
        message: form.dataset.confirm,
        confirmText: form.dataset.confirmButton ?? 'Ya, hapus',
        onConfirm: () => {
            form.dataset.confirmed = '1';
            form.requestSubmit ? form.requestSubmit() : form.submit();
        },
    });
});

Livewire.start();
