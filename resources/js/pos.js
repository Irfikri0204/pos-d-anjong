/**
 * Perilaku keyboard layar kasir.
 * F2 cari produk · F4 pelanggan · F8 tahan · F9 bayar · Esc batal/tutup · P cetak struk (di layar sukses)
 */
export default function registerPos(Alpine, Livewire) {
    Alpine.data('posTerminal', (salesUrl) => ({
        init() {
            this.focusSearch();

            // Setelah setiap update Livewire, kembalikan fokus ke kotak scan
            // bila tidak ada modal dan tidak ada input lain yang sedang dipakai.
            Livewire.hook('commit', ({ component, succeed }) => {
                if (component.id !== this.$wire.$id) return;
                succeed(() => queueMicrotask(() => {
                    const active = document.activeElement;
                    if (!this.$wire.modal && (!active || active === document.body)) this.focusSearch();
                }));
            });
        },

        focusSearch() {
            requestAnimationFrame(() => {
                if (!this.$wire.modal) this.$refs.search?.focus();
            });
        },

        printReceipt(url) {
            const win = window.open(url, 'struk', 'width=420,height=680');
            if (!win) window.toast('Popup diblokir browser. Izinkan popup untuk mencetak struk.', 'warning');
        },

        handleKey(e) {
            const modal = this.$wire.modal;

            switch (e.key) {
                case 'F2':
                    e.preventDefault();
                    if (modal && modal !== 'success') this.$wire.closeModal();
                    this.$refs.search?.focus();
                    this.$refs.search?.select();
                    break;
                case 'F4':
                    e.preventDefault();
                    if (!modal) this.$wire.openCustomer();
                    break;
                case 'F8':
                    e.preventDefault();
                    if (!modal) this.$wire.openHold();
                    break;
                case 'F9':
                    e.preventDefault();
                    if (!modal) this.$wire.openPayment();
                    else if (modal === 'payment') this.$wire.pay();
                    break;
                case 'Escape':
                    if (modal === 'success') {
                        e.preventDefault();
                        this.$wire.newTransaction();
                    } else if (modal) {
                        e.preventDefault();
                        this.$wire.closeModal();
                    } else if (this.$wire.search) {
                        this.$wire.set('search', '');
                    }
                    break;
                case 'p':
                case 'P':
                    if (modal === 'success' && this.$wire.lastSaleId && e.target.tagName !== 'INPUT') {
                        e.preventDefault();
                        this.printReceipt(`${salesUrl}/${this.$wire.lastSaleId}/receipt?print=1`);
                    }
                    break;
            }
        },
    }));
}
