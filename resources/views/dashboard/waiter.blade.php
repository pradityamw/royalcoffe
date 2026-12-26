@extends('layouts.dashboard')

@section('title', 'Dashboard Pelayan - Te_NangCoffee')
@section('page-title', 'Dashboard Pelayan')

@section('content')
<div x-data="waiterBoard()" x-init="init()" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 no-print">
        <div>
            <h1 class="text-2xl font-bold text-coffee-950">Dashboard Pelayan</h1>
            <p class="text-sm text-stone-500">Pantau panggilan meja dan konfirmasi pembayaran pesanan QR secara realtime.</p>
        </div>
        <button @click="loadData()" class="px-4 py-2 bg-white border border-stone-200 hover:bg-stone-50 rounded-xl text-xs font-bold text-stone-700 shadow-sm cursor-pointer">
            Refresh Data
        </button>
    </div>

    <!-- Calling Waiter Alerts -->
    <div x-show="callingTables.length > 0" x-cloak class="bg-amber-50 border-2 border-amber-300 rounded-2xl p-5 space-y-3 no-print">
        <h2 class="text-sm font-bold text-amber-900 flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-600 animate-ping"></span>
            Meja Memanggil Pelayan (<span x-text="callingTables.length"></span>)
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <template x-for="t in callingTables" :key="t.id">
                <div class="bg-white p-4 rounded-xl border border-amber-200 flex items-center justify-between shadow-sm">
                    <div>
                        <p class="font-bold text-coffee-950" x-text="t.table_number"></p>
                        <p class="text-xs text-amber-700 font-medium">Membutuhkan bantuan pelayan</p>
                    </div>
                    <button @click="clearCall(t.id)" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-bold cursor-pointer">
                        Selesai
                    </button>
                </div>
            </template>
        </div>
    </div>

    <!-- Pending QR Orders -->
    <div class="space-y-4 no-print">
        <h2 class="text-lg font-bold text-coffee-950">Pesanan QR Menunggu Konfirmasi (<span x-text="pendingOrders.length"></span>)</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            <template x-for="order in pendingOrders" :key="order.id">
                <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden flex flex-col">
                    <div class="p-4 border-b border-stone-100 bg-stone-50/60 flex items-center justify-between">
                        <div>
                            <p class="text-xs font-bold text-coffee-700" x-text="order.invoice_number"></p>
                            <h3 class="font-bold text-stone-900" x-text="order.table ? order.table.table_number : 'QR Takeaway'"></h3>
                            <p class="text-xs text-stone-500" x-text="order.customer_name"></p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 uppercase" x-text="order.payment_method || 'cash'"></span>
                    </div>

                    <div class="p-4 flex-1 space-y-2">
                        <template x-for="item in (order.order_items || [])" :key="item.id">
                            <div class="flex justify-between text-xs">
                                <span class="text-stone-700"><strong x-text="item.qty + 'x'"></strong> <span x-text="item.product ? item.product.name : 'Produk'"></span></span>
                                <span class="font-semibold text-stone-900" x-text="window.formatRupiah(item.subtotal)"></span>
                            </div>
                        </template>
                    </div>

                    <div class="p-4 border-t border-stone-100 bg-stone-50/40 space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="text-xs text-stone-500 font-medium">Total Tagihan (incl. Pajak 10% + Service 5%)</span>
                            <span class="text-base font-bold text-coffee-900" x-text="window.formatRupiah(order.total)"></span>
                        </div>
                        <div class="flex gap-2">
                            <button @click="confirmPayment(order)" class="flex-1 py-2.5 px-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold cursor-pointer">
                                Konfirmasi Bayar & Kirim Dapur
                            </button>
                            <button @click="printReceipt(order)" class="py-2.5 px-3 bg-white border border-stone-200 hover:bg-stone-50 text-stone-700 rounded-xl text-xs font-bold cursor-pointer">
                                Struk
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <div x-show="!loading && pendingOrders.length === 0" x-cloak class="bg-white rounded-2xl border border-stone-200 p-10 text-center text-xs font-semibold text-stone-400">
            Tidak ada pesanan QR yang menunggu konfirmasi pembayaran.
        </div>
    </div>

    <!-- Thermal Receipt Print Target -->
    <div id="thermal-receipt" class="print-only" x-show="activePrintOrder">
        <div class="text-center border-b border-dashed border-black pb-1.5 mb-1.5">
            <h2 class="font-bold text-base tracking-tight">Te_NangCoffee</h2>
            <p class="text-[11px] font-semibold">Struk Pembayaran Pelanggan</p>
        </div>
        <template x-if="activePrintOrder">
            <div class="text-xs font-medium space-y-0.5 leading-snug">
                <p>Invoice: <span class="font-bold" x-text="activePrintOrder.invoice_number"></span></p>
                <p>Meja: <span x-text="activePrintOrder.table ? activePrintOrder.table.table_number : 'Takeaway'"></span></p>
                <p>Pelanggan: <span class="font-bold" x-text="activePrintOrder.customer_name"></span></p>
                <p>Pembayaran: <strong class="uppercase" x-text="activePrintOrder.payment_method || 'cash'"></strong></p>
                <hr class="border-t border-dashed border-black my-1.5">
                <template x-for="item in (activePrintOrder.order_items || [])" :key="item.id">
                    <div class="flex justify-between gap-2">
                        <span class="min-w-0 break-words" x-text="item.qty + 'x ' + (item.product ? item.product.name : 'Item')"></span>
                        <span class="font-semibold whitespace-nowrap flex-shrink-0" x-text="window.formatRupiah(item.subtotal)"></span>
                    </div>
                </template>
                <hr class="border-t border-dashed border-black my-1.5">
                <div class="flex justify-between gap-2 text-sm font-bold pt-1">
                    <span>TOTAL</span>
                    <span class="whitespace-nowrap" x-text="window.formatRupiah(activePrintOrder.total)"></span>
                </div>
                <p class="text-center mt-3 text-[11px] font-semibold">Terima kasih atas kunjungan Anda!</p>
            </div>
        </template>
    </div>
</div>
@endsection

@push('scripts')
<script>
function waiterBoard() {
    return {
        tables: [],
        pendingOrders: [],
        loading: true,
        activePrintOrder: null,

        get callingTables() {
            return this.tables.filter(t => t.calling_waiter);
        },

        playAlert(freq = 660, duration = 0.2) {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, ctx.currentTime);
                osc.frequency.setValueAtTime(freq * 1.4, ctx.currentTime + 0.08);
                gain.gain.setValueAtTime(0.06, ctx.currentTime);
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
                            const old = this.tables[idx];
                            if (!old.calling_waiter && updated.calling_waiter) {
                                this.playAlert(784, 0.25);
                                window.toast.info(`${updated.table_number} memanggil pelayan!`);
                            }
                            this.tables.splice(idx, 1, updated);
                        } else if (e.action !== 'deleted') {
                            this.tables.push(updated);
                        }
                    });

                window.Echo.channel('orders')
                    .listen('.OrderCreated', (e) => {
                        if (!e.order.is_continued) {
                            if (!this.pendingOrders.some(o => o.id === e.order.id)) {
                                this.pendingOrders.unshift(e.order);
                                this.playAlert(523, 0.3);
                                window.toast.success('Ada pesanan meja baru masuk!');
                            }
                        }
                    })
                    .listen('.OrderUpdated', (e) => {
                        if (e.order.is_continued) {
                            this.pendingOrders = this.pendingOrders.filter(o => o.id !== e.order.id);
                        }
                    });
            }
        },

        async loadData() {
            this.loading = true;
            try {
                const [t, o] = await Promise.all([
                    window.apiFetch('/api/tables'),
                    window.apiFetch('/api/orders?is_continued=0'),
                ]);
                this.tables = t;
                this.pendingOrders = o;
            } catch (err) {
                window.toast.error(err.message);
            } finally {
                this.loading = false;
            }
        },

        async clearCall(tableId) {
            try {
                await window.apiFetch(`/api/tables/${tableId}/clear-call`, { method: 'POST' });
                window.toast.success('Panggilan pelayan diselesaikan');
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        async confirmPayment(order) {
            try {
                await window.apiFetch(`/api/orders/${order.id}`, {
                    method: 'PATCH',
                    body: JSON.stringify({
                        payment_status: 'paid',
                        payment_method: order.payment_method || 'cash',
                        is_continued: true,
                    }),
                });
                this.pendingOrders = this.pendingOrders.filter(o => o.id !== order.id);
                this.playAlert(880, 0.2);
                window.toast.success('Pembayaran terkonfirmasi! Pesanan diteruskan ke dapur.');
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        printReceipt(order) {
            this.activePrintOrder = order;
            setTimeout(() => window.print(), 200);
        }
    };
}
</script>
@endpush
