@extends('layouts.dashboard')

@section('title', 'POS Kasir - Royall Coffe')
@section('page-title', 'Point of Sale (POS)')

@section('content')
<div x-data="posTerminal()" x-init="init()" class="flex flex-col gap-4 h-[calc(100vh-8rem)]">

    <!-- Waiter Call Alert Bar -->
    <div x-show="callingTables.length > 0" x-cloak
         class="bg-amber-600 text-white rounded-xl px-4 py-2.5 flex items-center justify-between shadow-md flex-shrink-0 no-print">
        <div class="flex items-center gap-2 text-xs font-bold">
            <span class="w-2 h-2 rounded-full bg-white animate-ping"></span>
            <span>Meja Memanggil Pelayan: <span x-text="callingTables.map(t => t.table_number).join(', ')"></span></span>
        </div>
        <div class="flex gap-2">
            <template x-for="t in callingTables" :key="t.id">
                <button @click="clearWaiterCall(t.id)" class="px-2.5 py-1 bg-white text-amber-800 rounded-lg text-[11px] font-bold cursor-pointer hover:bg-amber-50">
                    Selesai (<span x-text="t.table_number"></span>)
                </button>
            </template>
        </div>
    </div>

    <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-5 min-h-0 no-print">
        <!-- Left: Product Catalog -->
        <div class="lg:col-span-8 flex flex-col gap-4 min-h-0">
            <!-- Search & Barcode Bar -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-shrink-0">
                <input type="text" x-model="searchQuery" placeholder="Cari menu atau barcode..."
                       class="px-4 py-2.5 bg-white border border-stone-200 rounded-xl text-sm focus:outline-none focus:border-coffee-700">
                <form @submit.prevent="handleBarcodeSubmit()" class="flex gap-2">
                    <input type="text" x-model="barcodeQuery" placeholder="Scan Barcode lalu Enter..."
                           class="flex-1 px-4 py-2.5 bg-white border border-stone-200 rounded-xl text-sm focus:outline-none focus:border-coffee-700">
                    <button type="submit" class="px-4 py-2.5 bg-coffee-700 text-white rounded-xl text-xs font-bold cursor-pointer">Scan</button>
                </form>
            </div>

            <!-- Categories -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1 flex-shrink-0">
                <button @click="selectedCategoryId = 'all'"
                        :class="selectedCategoryId === 'all' ? 'bg-coffee-700 text-white' : 'bg-white text-stone-600 border border-stone-200'"
                        class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap cursor-pointer">Semua Menu</button>
                <template x-for="cat in categories" :key="cat.id">
                    <button @click="selectedCategoryId = cat.id"
                            :class="selectedCategoryId === cat.id ? 'bg-coffee-700 text-white' : 'bg-white text-stone-600 border border-stone-200'"
                            class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap cursor-pointer"
                            x-text="cat.name"></button>
                </template>
            </div>

            <!-- Product Grid -->
            <div class="flex-1 overflow-y-auto pr-1 grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3 content-start">
                <template x-for="product in filteredProducts" :key="product.id">
                    <button @click="addToCart(product)" :disabled="product.stock <= 0"
                            class="bg-white rounded-2xl border border-stone-200/80 p-3 text-left hover:border-coffee-500 hover:shadow-md transition-all flex flex-col justify-between cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        <div>
                            <div class="aspect-square rounded-xl bg-stone-100 overflow-hidden mb-2.5 relative">
                                <img :src="product.image_url || 'https://images.unsplash.com/photo-1510707577719-07f13625edd0?w=400&auto=format&fit=crop&q=60'"
                                     class="w-full h-full object-cover" alt="">
                                <span class="absolute top-2 right-2 px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/90 text-stone-700 shadow-sm"
                                      x-text="'Stok: ' + product.stock"></span>
                            </div>
                            <h4 class="font-bold text-stone-900 text-xs line-clamp-2" x-text="product.name"></h4>
                        </div>
                        <p class="text-sm font-bold text-coffee-700 mt-2" x-text="window.formatRupiah(product.price)"></p>
                    </button>
                </template>
            </div>
        </div>

        <!-- Right: Cart & Checkout -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-stone-200 shadow-sm flex flex-col min-h-0 overflow-hidden">
            <div class="p-4 border-b border-stone-100 flex items-center justify-between">
                <h3 class="font-bold text-coffee-950 text-sm">Keranjang Kasir (<span x-text="cart.length"></span>)</h3>
                <button @click="isHistoryOpen = true" class="text-xs font-bold text-coffee-700 hover:underline cursor-pointer">Riwayat</button>
            </div>

            <!-- Cart Items -->
            <div class="flex-1 overflow-y-auto p-4 space-y-3">
                <template x-for="item in cart" :key="item.product.id">
                    <div class="p-3 rounded-xl bg-stone-50 border border-stone-100 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-stone-900 truncate" x-text="item.product.name"></p>
                                <p class="text-[11px] text-coffee-700 font-semibold" x-text="window.formatRupiah(item.product.price)"></p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button @click="updateQty(item.product.id, item.qty - 1)" class="w-6 h-6 rounded-lg bg-white border border-stone-200 text-xs font-bold cursor-pointer">-</button>
                                <span class="w-6 text-center text-xs font-bold" x-text="item.qty"></span>
                                <button @click="updateQty(item.product.id, item.qty + 1)" class="w-6 h-6 rounded-lg bg-white border border-stone-200 text-xs font-bold cursor-pointer">+</button>
                            </div>
                        </div>
                        <input type="text" x-model="item.notes" placeholder="Catatan (misal: less sugar)..."
                               class="w-full px-2.5 py-1.5 bg-white border border-stone-200 rounded-lg text-[11px]">
                    </div>
                </template>
                <div x-show="cart.length === 0" class="text-center py-12 text-xs text-stone-400">
                    Pilih menu di sebelah kiri untuk memulai transaksi.
                </div>
            </div>

            <!-- Checkout Form -->
            <div class="p-4 border-t border-stone-100 bg-stone-50/60 space-y-3">
                <div class="grid grid-cols-2 gap-2">
                    <select x-model="selectedTableId" class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs">
                        <option value="">Takeaway / Tanpa Meja</option>
                        <template x-for="t in tables" :key="t.id">
                            <option :value="t.id" x-text="t.table_number + ' (' + t.status + ')'"></option>
                        </template>
                    </select>
                    <input type="text" x-model="customerName" placeholder="Nama Pelanggan"
                           class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <select x-model="paymentMethod" class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs font-semibold">
                        <option value="cash">Cash (Tunai)</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                    <div class="flex items-center gap-1.5 bg-white border border-stone-200 rounded-xl px-3 py-2">
                        <span class="text-[11px] text-stone-400 font-semibold">Diskon %</span>
                        <input type="number" min="0" max="100" x-model.number="discountPercent" class="w-full text-xs font-bold focus:outline-none">
                    </div>
                </div>

                <div class="space-y-1 text-xs pt-1">
                    <div class="flex justify-between text-stone-500">
                        <span>Subtotal</span>
                        <span x-text="window.formatRupiah(subtotal)"></span>
                    </div>
                    <div class="flex justify-between text-stone-500">
                        <span>Pajak (10%)</span>
                        <span x-text="window.formatRupiah(tax)"></span>
                    </div>
                    <div class="flex justify-between text-sm font-bold text-coffee-950 pt-1 border-t border-stone-200">
                        <span>Total Bayar</span>
                        <span x-text="window.formatRupiah(total)"></span>
                    </div>
                </div>

                <button @click="handleCheckout()" :disabled="submitting || cart.length === 0"
                        class="w-full py-3 bg-coffee-700 hover:bg-coffee-800 disabled:opacity-50 text-white rounded-xl font-bold text-xs shadow-md cursor-pointer transition-all">
                    <span x-text="submitting ? 'Memproses...' : 'Bayar & Kirim ke Dapur'"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Checkout Success Modal -->
    <div x-show="checkoutSuccessOrder" x-cloak class="fixed inset-0 z-50 bg-stone-900/50 backdrop-blur-sm flex items-center justify-center p-4 no-print">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
            <div class="text-center">
                <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-3 font-bold text-xl">&#10003;</div>
                <h3 class="text-lg font-bold text-coffee-950">Transaksi Berhasil!</h3>
                <p class="text-xs text-stone-500" x-text="checkoutSuccessOrder?.invoice_number"></p>
            </div>
            <div class="bg-stone-50 p-4 rounded-xl text-xs space-y-1.5">
                <div class="flex justify-between"><span>Pelanggan</span><strong x-text="checkoutSuccessOrder?.customer_name"></strong></div>
                <div class="flex justify-between"><span>Metode</span><strong class="uppercase" x-text="checkoutSuccessOrder?.payment_method"></strong></div>
                <div class="flex justify-between text-sm font-bold text-coffee-900 pt-2 border-t border-stone-200">
                    <span>Total</span>
                    <span x-text="window.formatRupiah(checkoutSuccessOrder?.total)"></span>
                </div>
            </div>
            <div class="flex gap-2">
                <button @click="window.print()" class="flex-1 py-2.5 bg-coffee-700 text-white rounded-xl text-xs font-bold cursor-pointer">Cetak Struk</button>
                <button @click="checkoutSuccessOrder = null" class="flex-1 py-2.5 bg-stone-100 text-stone-700 rounded-xl text-xs font-bold cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>

    <!-- History Modal -->
    <div x-show="isHistoryOpen" x-cloak class="fixed inset-0 z-50 bg-stone-900/50 backdrop-blur-sm flex items-center justify-center p-4 no-print">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-4 max-h-[80vh] flex flex-col">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-coffee-950">Riwayat Transaksi Terakhir</h3>
                <button @click="isHistoryOpen = false" class="text-stone-400 hover:text-stone-700 font-bold cursor-pointer">&times;</button>
            </div>
            <div class="flex-1 overflow-y-auto space-y-2">
                <template x-for="tx in sessionTransactions" :key="tx.id">
                    <div class="p-3 rounded-xl bg-stone-50 border border-stone-100 flex items-center justify-between text-xs">
                        <div>
                            <p class="font-bold text-coffee-900" x-text="tx.invoice_number"></p>
                            <p class="text-stone-500" x-text="tx.customer_name + ' • ' + (tx.payment_method || '').toUpperCase()"></p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-stone-900" x-text="window.formatRupiah(tx.total)"></p>
                            <button @click="checkoutSuccessOrder = tx; isHistoryOpen = false" class="text-[11px] text-coffee-700 font-bold hover:underline cursor-pointer">Struk</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Thermal Receipt -->
    <div id="thermal-receipt" class="print-only" x-show="checkoutSuccessOrder">
        <div class="text-center border-b border-dashed border-black pb-2 mb-2">
            <h2 class="font-bold text-base">ROYALL COFFE</h2>
            <p class="text-[10px]">Coffee Shop &amp; Eatery</p>
        </div>
        <template x-if="checkoutSuccessOrder">
            <div class="text-[11px] space-y-1">
                <p>Invoice: <span x-text="checkoutSuccessOrder.invoice_number"></span></p>
                <p>Pelanggan: <span x-text="checkoutSuccessOrder.customer_name"></span></p>
                <p>Meja: <span x-text="checkoutSuccessOrder.table ? checkoutSuccessOrder.table.table_number : 'Takeaway'"></span></p>
                <hr class="border-dashed border-black my-1.5">
                <template x-for="item in (checkoutSuccessOrder.order_items || [])" :key="item.id">
                    <div class="flex justify-between">
                        <span x-text="item.qty + 'x ' + (item.product ? item.product.name : 'Item')"></span>
                        <span x-text="window.formatRupiah(item.subtotal)"></span>
                    </div>
                </template>
                <hr class="border-dashed border-black my-1.5">
                <div class="flex justify-between"><span>Subtotal</span><span x-text="window.formatRupiah(checkoutSuccessOrder.subtotal)"></span></div>
                <div class="flex justify-between"><span>Pajak (10%)</span><span x-text="window.formatRupiah(checkoutSuccessOrder.tax)"></span></div>
                <div class="flex justify-between font-bold"><span>TOTAL</span><span x-text="window.formatRupiah(checkoutSuccessOrder.total)"></span></div>
                <p class="text-center mt-3 text-[10px]">Terima kasih atas kunjungan Anda!</p>
            </div>
        </template>
    </div>
</div>
@endsection

@push('scripts')
<script>
function posTerminal() {
    return {
        products: [],
        categories: [],
        tables: [],
        sessionTransactions: [],
        selectedCategoryId: 'all',
        searchQuery: '',
        barcodeQuery: '',
        cart: [],
        selectedTableId: '',
        customerName: '',
        discountPercent: 0,
        paymentMethod: 'cash',
        submitting: false,
        checkoutSuccessOrder: null,
        isHistoryOpen: false,

        get callingTables() {
            return this.tables.filter(t => t.calling_waiter);
        },

        get filteredProducts() {
            return this.products.filter(p => {
                const matchCat = this.selectedCategoryId === 'all' || p.category_id === this.selectedCategoryId;
                const q = this.searchQuery.toLowerCase();
                const matchSearch = p.name.toLowerCase().includes(q) || (p.barcode && p.barcode.includes(this.searchQuery));
                return matchCat && matchSearch;
            });
        },

        get subtotal() {
            return this.cart.reduce((s, i) => s + Number(i.product.price) * i.qty, 0);
        },

        get tax() {
            const disc = this.subtotal * ((this.discountPercent || 0) / 100);
            return (this.subtotal - disc) * 0.1;
        },

        get total() {
            const disc = this.subtotal * ((this.discountPercent || 0) / 100);
            return (this.subtotal - disc) + this.tax;
        },

        playBeep(freq = 1000, duration = 0.08) {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, ctx.currentTime);
                gain.gain.setValueAtTime(0.04, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + duration);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + duration);
            } catch (e) {}
        },

        async init() {
            await this.loadData();

            if (window.Echo) {
                window.Echo.channel('tables')
                    .listen('.TableUpdated', (e) => {
                        const updated = e.table;
                        const idx = this.tables.findIndex(t => t.id === updated.id);
                        if (idx > -1) {
                            this.tables.splice(idx, 1, updated);
                        }
                        if (updated.calling_waiter) {
                            this.playBeep(800, 0.2);
                            window.toast.info(`${updated.table_number} memanggil pelayan!`);
                        }
                    });
            }
        },

        async loadData() {
            try {
                const [prodRes, tablesRes, ordersRes] = await Promise.all([
                    window.apiFetch('/api/products?active_only=1'),
                    window.apiFetch('/api/tables'),
                    window.apiFetch('/api/orders?payment_status=paid&limit=10'),
                ]);
                this.products = prodRes.products || [];
                this.categories = prodRes.categories || [];
                this.tables = tablesRes || [];
                this.sessionTransactions = ordersRes || [];
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        addToCart(product) {
            if (product.stock <= 0) {
                window.toast.error('Stok produk habis');
                return;
            }
            const idx = this.cart.findIndex(i => i.product.id === product.id);
            if (idx > -1) {
                if (this.cart[idx].qty + 1 > product.stock) {
                    window.toast.error(`Stok tidak cukup. Tersisa ${product.stock}`);
                    return;
                }
                this.cart[idx].qty += 1;
            } else {
                this.cart.push({ product, qty: 1, notes: '' });
            }
            this.playBeep(1200, 0.05);
        },

        updateQty(productId, newQty) {
            const idx = this.cart.findIndex(i => i.product.id === productId);
            if (idx === -1) return;
            if (newQty <= 0) {
                this.cart.splice(idx, 1);
                return;
            }
            if (newQty > this.cart[idx].product.stock) {
                window.toast.error(`Stok terbatas (${this.cart[idx].product.stock})`);
                return;
            }
            this.cart[idx].qty = newQty;
        },

        handleBarcodeSubmit() {
            const q = this.barcodeQuery.trim();
            if (!q) return;
            const match = this.products.find(p => p.barcode === q);
            if (match) {
                this.addToCart(match);
                window.toast.success(`Barcode cocok: ${match.name}`);
                this.barcodeQuery = '';
            } else {
                this.playBeep(300, 0.25);
                window.toast.error(`Barcode "${q}" tidak ditemukan`);
            }
        },

        async clearWaiterCall(tableId) {
            try {
                await window.apiFetch(`/api/tables/${tableId}/clear-call`, { method: 'POST' });
                window.toast.success('Panggilan pelayan selesai');
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        async handleCheckout() {
            if (this.cart.length === 0) return;
            this.submitting = true;
            try {
                const order = await window.apiFetch('/api/orders', {
                    method: 'POST',
                    body: JSON.stringify({
                        idempotency_key: (crypto.randomUUID ? crypto.randomUUID() : Date.now() + '-' + Math.random()),
                        table_id: this.selectedTableId || null,
                        customer_name: this.customerName || 'Pelanggan Kasir',
                        payment_method: this.paymentMethod,
                        discount_percent: this.discountPercent || 0,
                        source: 'pos',
                        items: this.cart.map(i => ({
                            product_id: i.product.id,
                            qty: i.qty,
                            notes: i.notes || null,
                        })),
                    }),
                });

                // Update local stocks
                this.cart.forEach(c => {
                    const p = this.products.find(x => x.id === c.product.id);
                    if (p) p.stock = Math.max(0, p.stock - c.qty);
                });

                this.checkoutSuccessOrder = order;
                this.sessionTransactions.unshift(order);
                this.cart = [];
                this.selectedTableId = '';
                this.customerName = '';
                this.discountPercent = 0;

                if (window.confetti) {
                    window.confetti({ particleCount: 80, spread: 60, origin: { y: 0.6 } });
                }
                window.toast.success('Transaksi POS berhasil diselesaikan!');
            } catch (err) {
                window.toast.error(err.message);
            } finally {
                this.submitting = false;
            }
        }
    };
}
</script>
@endpush
