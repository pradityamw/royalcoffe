@extends('layouts.dashboard')

@section('title', 'Kitchen Display System - Te_NangCoffee')
@section('page-title', 'Kitchen Display (KDS)')

@section('content')
<div x-data="kdsBoard()" x-init="init()" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-coffee-950">Kitchen Display System (KDS)</h1>
            <p class="text-sm text-stone-500">Antrean pesanan dapur secara realtime.</p>
        </div>

        <div class="flex items-center gap-2">
            <div class="flex bg-white border border-stone-200 p-1 rounded-xl shadow-sm">
                <button @click="setFilter('active')"
                        :class="filter === 'active' ? 'bg-coffee-700 text-white' : 'text-stone-600'"
                        class="px-4 py-1.5 rounded-lg text-xs font-bold cursor-pointer transition-all">Pesanan Aktif</button>
                <button @click="setFilter('completed')"
                        :class="filter === 'completed' ? 'bg-coffee-700 text-white' : 'text-stone-600'"
                        class="px-4 py-1.5 rounded-lg text-xs font-bold cursor-pointer transition-all">Selesai / Batal</button>
            </div>
            <button @click="fetchOrders()" class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs font-bold text-stone-700 hover:bg-stone-50 cursor-pointer">
                Refresh
            </button>
        </div>
    </div>

    <!-- Orders Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <template x-for="order in orders" :key="order.id">
            <div class="bg-white rounded-2xl border-2 shadow-sm overflow-hidden flex flex-col"
                 :class="{
                     'border-rose-300': order.order_status === 'new',
                     'border-amber-300': order.order_status === 'preparing',
                     'border-emerald-300': order.order_status === 'ready',
                     'border-stone-200': order.order_status === 'completed' || order.order_status === 'cancelled'
                 }">
                <div class="p-4 border-b border-stone-100 flex items-center justify-between bg-stone-50/70">
                    <div>
                        <span class="text-xs font-bold text-coffee-800" x-text="order.invoice_number"></span>
                        <h3 class="font-bold text-stone-900 text-base" x-text="order.table ? order.table.table_number : (order.order_type === 'dine_in' ? 'Dine In' : 'Take Away')"></h3>
                        <p class="text-xs text-stone-500" x-text="order.customer_name || 'Pelanggan'"></p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase"
                          :class="{
                              'bg-rose-100 text-rose-700': order.order_status === 'new',
                              'bg-amber-100 text-amber-700': order.order_status === 'preparing',
                              'bg-emerald-100 text-emerald-700': order.order_status === 'ready' || order.order_status === 'completed',
                              'bg-stone-200 text-stone-700': order.order_status === 'cancelled'
                          }"
                          x-text="formatStatus(order.order_status)"></span>
                </div>

                <div class="p-4 flex-1 space-y-2.5">
                    <template x-for="item in (order.order_items || [])" :key="item.id">
                        <div class="flex items-start justify-between gap-2 p-2.5 rounded-xl bg-stone-50 border border-stone-100">
                            <div>
                                <p class="text-sm font-bold text-stone-900">
                                    <span class="text-coffee-700" x-text="item.qty + 'x'"></span>
                                    <span x-text="item.product ? item.product.name : 'Produk'"></span>
                                </p>
                                <p x-show="item.notes" class="text-xs text-amber-700 font-medium mt-0.5" x-text="'Catatan: ' + item.notes"></p>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-show="filter === 'active'" class="p-4 border-t border-stone-100 bg-stone-50/40 flex items-center gap-2">
                    <button @click="setOrderStatus(order, 'preparing')"
                            :disabled="order.order_status !== 'new'"
                            class="flex-1 py-2.5 px-3 rounded-xl font-bold text-xs shadow-sm cursor-pointer transition-all disabled:opacity-40 disabled:cursor-not-allowed bg-amber-600 hover:bg-amber-700 text-white">
                        Sedang Dibuat
                    </button>
                    <button @click="setOrderStatus(order, 'completed')"
                            class="flex-1 py-2.5 px-3 rounded-xl font-bold text-xs shadow-sm cursor-pointer transition-all bg-emerald-600 hover:bg-emerald-700 text-white">
                        Sudah Selesai
                    </button>
                </div>
            </div>
        </template>
    </div>

    <div x-show="!loading && orders.length === 0" x-cloak class="bg-white rounded-2xl border border-stone-200 p-12 text-center">
        <p class="text-sm font-bold text-stone-500">Tidak ada pesanan pada tab ini.</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
function kdsBoard() {
    return {
        orders: [],
        filter: 'active',
        loading: true,

        playChime() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, ctx.currentTime);
                osc.frequency.setValueAtTime(880.00, ctx.currentTime + 0.12);
                gain.gain.setValueAtTime(0.08, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.35);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.35);
            } catch (e) {}
        },

        async init() {
            await this.fetchOrders();

            if (window.Echo) {
                window.Echo.channel('orders')
                    .listen('.OrderCreated', (e) => {
                        const order = e.order;
                        if (this.filter === 'active' && order.is_continued && ['new', 'preparing', 'ready'].includes(order.order_status)) {
                            if (!this.orders.some(o => o.id === order.id)) {
                                this.orders.push(order);
                                this.playChime();
                                window.toast.info(`Pesanan baru masuk: ${order.invoice_number}`);
                            }
                        }
                    })
                    .listen('.OrderUpdated', (e) => {
                        const updated = e.order;
                        const matchesActive = updated.is_continued && ['new', 'preparing', 'ready'].includes(updated.order_status);
                        const isActiveTab = this.filter === 'active';

                        if ((isActiveTab && !matchesActive) || (!isActiveTab && matchesActive)) {
                            this.orders = this.orders.filter(o => o.id !== updated.id);
                        } else {
                            const idx = this.orders.findIndex(o => o.id === updated.id);
                            if (idx > -1) {
                                this.orders.splice(idx, 1, updated);
                            } else if (isActiveTab && matchesActive) {
                                this.orders.push(updated);
                                this.playChime();
                                window.toast.info(`Pesanan diteruskan ke dapur: ${updated.invoice_number}`);
                            }
                        }
                    });
            }

            setInterval(() => {
                if (document.visibilityState === 'visible') {
                    this.fetchOrders(true);
                }
            }, 3000);
        },

        async setFilter(newFilter) {
            this.filter = newFilter;
            await this.fetchOrders();
        },

        async fetchOrders(silent = false) {
            if (!silent) {
                this.loading = true;
            }
            try {
                const freshOrders = await window.apiFetch(`/api/orders?filter=${this.filter}&is_continued=1`);
                if (silent && this.filter === 'active') {
                    const existingIds = new Set(this.orders.map(o => o.id));
                    const newlyAdded = freshOrders.filter(o => !existingIds.has(o.id));
                    if (newlyAdded.length > 0) {
                        this.playChime();
                        window.toast.info(`Pesanan baru masuk: ${newlyAdded[0].invoice_number}`);
                    }
                }
                this.orders = freshOrders;
            } catch (err) {
                if (!silent) {
                    window.toast.error(err.message);
                }
            } finally {
                if (!silent) {
                    this.loading = false;
                }
            }
        },

        formatStatus(status) {
            const map = {
                new: 'Baru',
                preparing: 'Sedang Dibuat',
                ready: 'Siap Saji',
                completed: 'Sudah Selesai',
                cancelled: 'Dibatalkan',
            };
            return map[status] || status;
        },

        async setOrderStatus(order, nextStatus) {
            if (!nextStatus) return;

            try {
                await window.apiFetch(`/api/orders/${order.id}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ order_status: nextStatus }),
                });
                await this.fetchOrders();
                window.toast.success(`Status diperbarui: ${this.formatStatus(nextStatus)}`);
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        async cancelOrder(orderId) {
            if (!confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')) return;
            try {
                await window.apiFetch(`/api/orders/${orderId}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ order_status: 'cancelled' }),
                });
                window.toast.info('Pesanan telah dibatalkan');
            } catch (err) {
                window.toast.error(err.message);
            }
        }
    };
}
</script>
@endpush
