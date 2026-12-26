@extends('layouts.app')

@section('title', 'Pesan Menu - Te_NangCoffee')

@section('body')
<div x-data="customerOrder()" x-init="init()" class="min-h-screen bg-coffee-50 pb-24">
    <!-- Locked Sticky Top Header + Search & Categories -->
    <div class="sticky top-0 z-30 bg-coffee-50/95 backdrop-blur-md border-b border-coffee-200/60 shadow-sm">
        <header class="bg-white/90 border-b border-coffee-200/40 px-4 py-3.5">
            <div class="max-w-3xl mx-auto flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-coffee-700 text-white flex items-center justify-center font-bold">T</div>
                    <div>
                        <h1 class="font-bold text-coffee-950 text-sm leading-tight">Te_NangCoffee</h1>
                        <p class="text-xs text-stone-500" x-text="table ? table.table_number : 'Meja Tidak Ditemukan'"></p>
                    </div>
                </div>

                <button x-show="table" @click="callWaiter()" :disabled="callingWaiter || table?.calling_waiter"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold shadow-sm transition-all cursor-pointer"
                        :class="table?.calling_waiter ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-amber-600 hover:bg-amber-700 text-white'">
                    <span x-text="table?.calling_waiter ? 'Pelayan Dipanggil...' : 'Panggil Pelayan'"></span>
                </button>
            </div>
        </header>

        @if($table)
            <div x-show="!submittedOrder" class="max-w-3xl mx-auto px-4 py-3 space-y-3">
                <input type="text" x-model="searchQuery" placeholder="Cari kopi, teh, atau makanan..."
                       class="w-full px-4 py-2.5 bg-white border border-stone-200 rounded-2xl text-sm shadow-sm focus:outline-none focus:border-coffee-700">

                <div class="flex items-center gap-2 overflow-x-auto pb-1">
                    <button @click="selectedCategory = 'all'"
                            :class="selectedCategory === 'all' ? 'bg-coffee-700 text-white' : 'bg-white text-stone-600 border border-stone-200'"
                            class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap cursor-pointer">Semua</button>
                    <template x-for="cat in categories" :key="cat.id">
                        <button @click="selectedCategory = cat.id"
                                :class="selectedCategory === cat.id ? 'bg-coffee-700 text-white' : 'bg-white text-stone-600 border border-stone-200'"
                                class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap cursor-pointer"
                                x-text="cat.name"></button>
                    </template>
                </div>
            </div>
        @endif
    </div>

    <main class="max-w-3xl mx-auto p-4 space-y-5">
        @if(!$table)
            <div class="bg-white rounded-2xl border border-rose-200 p-8 text-center">
                <h2 class="text-lg font-bold text-rose-700">Meja Tidak Valid</h2>
                <p class="text-xs text-stone-500 mt-1">QR Code "{{ $tableIdParam }}" tidak ditemukan dalam sistem.</p>
            </div>
        @else
            <!-- Submitted Order Success -->
            <template x-if="submittedOrder">
                <div class="bg-white rounded-2xl border border-emerald-200 p-8 text-center space-y-4 shadow-sm">
                    <div class="w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto text-2xl font-bold">&#10003;</div>
                    <h2 class="text-xl font-bold text-coffee-950">Pesanan Diterima!</h2>
                    <p class="text-xs text-stone-500">
                        Invoice <strong x-text="submittedOrder.invoice_number"></strong> telah dikirim ke pelayan.
                        Silakan lakukan pembayaran (<span class="uppercase font-bold" x-text="submittedOrder.payment_method"></span>) agar pesanan segera diproses dapur.
                    </p>
                    <p class="text-lg font-bold text-coffee-800" x-text="window.formatRupiah(submittedOrder.total)"></p>
                    <button @click="submittedOrder = null" class="px-6 py-2.5 bg-coffee-700 text-white rounded-xl text-xs font-bold cursor-pointer">
                        Pesan Lagi
                    </button>
                </div>
            </template>

            <!-- Menu Catalog -->
            <div x-show="!submittedOrder" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <template x-for="p in filteredProducts" :key="p.id">
                        <div class="bg-white rounded-2xl border border-stone-200/80 p-3.5 flex gap-3.5 shadow-sm">
                            <img :src="p.image_url || 'https://images.unsplash.com/photo-1510707577719-07f13625edd0?w=400&auto=format&fit=crop&q=60'"
                                 class="w-24 h-24 rounded-xl object-cover flex-shrink-0 bg-stone-100" alt="">
                            <div class="flex-1 flex flex-col justify-between min-w-0">
                                <div>
                                    <h3 class="font-bold text-stone-900 text-sm truncate" x-text="p.name"></h3>
                                    <p class="text-[11px] text-stone-500 line-clamp-2 mt-0.5" x-text="p.description"></p>
                                </div>
                                <div class="flex items-center justify-between mt-2">
                                    <span class="font-bold text-coffee-700 text-sm" x-text="window.formatRupiah(p.price)"></span>
                                    <button @click="addToCart(p)" :disabled="p.stock <= 0"
                                            class="px-3 py-1.5 bg-coffee-700 hover:bg-coffee-800 disabled:opacity-40 text-white rounded-xl text-xs font-bold cursor-pointer">
                                        + Tambah
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        @endif
    </main>

    <!-- Floating Cart Button -->
    <div x-show="cart.length > 0 && !submittedOrder" x-cloak class="fixed bottom-4 inset-x-0 px-4 z-40">
        <div class="max-w-3xl mx-auto">
            <button @click="isCartOpen = true"
                    class="w-full py-3.5 px-5 bg-coffee-800 hover:bg-coffee-900 text-white rounded-2xl shadow-xl flex items-center justify-between font-bold text-sm cursor-pointer">
                <span>Keranjang (<span x-text="cartCount"></span> item)</span>
                <span x-text="window.formatRupiah(cartTotal)"></span>
            </button>
        </div>
    </div>

    <!-- Cart & Checkout Modal -->
    <div x-show="isCartOpen" x-cloak class="fixed inset-0 z-50 bg-stone-900/50 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div class="bg-white rounded-t-3xl sm:rounded-2xl max-w-lg w-full p-6 max-h-[90vh] flex flex-col space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-lg text-coffee-950">Pesanan Anda</h3>
                <button @click="isCartOpen = false" class="text-stone-400 font-bold text-xl cursor-pointer">&times;</button>
            </div>

            <div class="flex-1 overflow-y-auto space-y-3">
                <template x-for="item in cart" :key="item.product.id">
                    <div class="p-3 rounded-xl bg-stone-50 border border-stone-100 space-y-2">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-bold text-stone-900" x-text="item.product.name"></p>
                                <p class="text-[11px] text-coffee-700 font-semibold" x-text="window.formatRupiah(item.product.price)"></p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button @click="updateQty(item.product.id, item.qty - 1)" class="w-7 h-7 rounded-lg bg-white border border-stone-200 font-bold text-xs cursor-pointer">-</button>
                                <span class="text-xs font-bold" x-text="item.qty"></span>
                                <button @click="updateQty(item.product.id, item.qty + 1)" class="w-7 h-7 rounded-lg bg-white border border-stone-200 font-bold text-xs cursor-pointer">+</button>
                            </div>
                        </div>
                        <input type="text" x-model="item.notes" placeholder="Catatan (misal: tanpa es)..."
                               class="w-full px-3 py-1.5 bg-white border border-stone-200 rounded-lg text-xs">
                    </div>
                </template>
            </div>

            <form @submit.prevent="submitOrder()" class="space-y-3 pt-2 border-t border-stone-100">
                <input type="text" x-model="customerName" required placeholder="Nama Anda"
                       class="w-full px-4 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm">
                <select x-model="paymentMethod" class="w-full px-4 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm font-semibold">
                    <option value="cash">Bayar Tunai (Cash ke Kasir/Pelayan)</option>
                    <option value="qris">QRIS</option>
                    <option value="transfer">Transfer Bank</option>
                </select>
                <div class="text-xs space-y-1">
                    <div class="flex justify-between text-stone-500"><span>Subtotal</span><span x-text="window.formatRupiah(cartSubtotal)"></span></div>
                    <div class="flex justify-between text-stone-500"><span>Pajak (10%)</span><span x-text="window.formatRupiah(cartSubtotal * 0.10)"></span></div>
                    <div class="flex justify-between text-stone-500"><span>Service (5%)</span><span x-text="window.formatRupiah(cartSubtotal * 0.05)"></span></div>
                    <div class="flex justify-between font-bold text-sm text-coffee-950"><span>Total</span><span x-text="window.formatRupiah(cartTotal)"></span></div>
                </div>
                <button type="submit" :disabled="submitting" class="w-full py-3 bg-coffee-700 hover:bg-coffee-800 text-white rounded-xl font-bold text-sm cursor-pointer">
                    <span x-text="submitting ? 'Mengirim...' : 'Kirim Pesanan'"></span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function customerOrder() {
    return {
        table: {{ \Illuminate\Support\Js::from($table) }},
        categories: {{ \Illuminate\Support\Js::from($categories) }},
        products: {{ \Illuminate\Support\Js::from($products) }},
        selectedCategory: 'all',
        searchQuery: '',
        cart: [],
        isCartOpen: false,
        customerName: '',
        paymentMethod: 'cash',
        submitting: false,
        callingWaiter: false,
        submittedOrder: null,

        get filteredProducts() {
            const q = this.searchQuery.toLowerCase();
            return this.products.filter(p => {
                const matchCat = this.selectedCategory === 'all' || p.category_id === this.selectedCategory;
                const matchSearch = p.name.toLowerCase().includes(q) || (p.description || '').toLowerCase().includes(q);
                return matchCat && matchSearch;
            });
        },

        get cartCount() {
            return this.cart.reduce((s, i) => s + i.qty, 0);
        },

        get cartSubtotal() {
            return this.cart.reduce((s, i) => s + Number(i.product.price) * i.qty, 0);
        },

        get cartTotal() {
            return this.cartSubtotal * 1.15;
        },

        init() {
            if (this.table && window.Echo) {
                window.Echo.channel(`table.${this.table.id}`)
                    .listen('.TableUpdated', (e) => {
                        this.table = e.table;
                    });
            }
        },

        async callWaiter() {
            if (!this.table) return;
            this.callingWaiter = true;
            try {
                this.table = await window.apiFetch(`/api/public/tables/${this.table.id}/call-waiter`, { method: 'POST' });
                window.toast.success('Pelayan sedang menuju ke meja Anda');
            } catch (err) {
                window.toast.error(err.message);
            } finally {
                this.callingWaiter = false;
            }
        },

        addToCart(product) {
            const idx = this.cart.findIndex(i => i.product.id === product.id);
            if (idx > -1) {
                if (this.cart[idx].qty >= product.stock) {
                    window.toast.error(`Maksimal ${product.stock} porsi`);
                    return;
                }
                this.cart[idx].qty += 1;
            } else {
                this.cart.push({ product, qty: 1, notes: '' });
            }
            window.toast.success(`${product.name} ditambahkan`);
        },

        updateQty(productId, newQty) {
            const idx = this.cart.findIndex(i => i.product.id === productId);
            if (idx === -1) return;
            if (newQty <= 0) {
                this.cart.splice(idx, 1);
                if (this.cart.length === 0) this.isCartOpen = false;
                return;
            }
            if (newQty > this.cart[idx].product.stock) return;
            this.cart[idx].qty = newQty;
        },

        async submitOrder() {
            if (!this.customerName.trim() || this.cart.length === 0) return;
            this.submitting = true;
            try {
                const order = await window.apiFetch('/api/public/orders', {
                    method: 'POST',
                    body: JSON.stringify({
                        idempotency_key: (crypto.randomUUID ? crypto.randomUUID() : Date.now() + '-' + Math.random()),
                        table_id: this.table ? this.table.id : null,
                        customer_name: this.customerName.trim(),
                        payment_method: this.paymentMethod,
                        source: 'qr',
                        items: this.cart.map(i => ({
                            product_id: i.product.id,
                            qty: i.qty,
                            notes: i.notes || null,
                        })),
                    }),
                });
                this.submittedOrder = order;
                this.cart = [];
                this.isCartOpen = false;
                if (window.confetti) {
                    window.confetti({ particleCount: 90, spread: 70, origin: { y: 0.6 } });
                }
                window.toast.success('Pesanan berhasil dikirim!');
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
