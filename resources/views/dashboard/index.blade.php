@extends('layouts.dashboard')

@section('title', 'Dashboard Owner - Te_NangCoffee')
@section('page-title', 'Dashboard Analytics')

@section('content')
<div x-data="ownerDashboard()" x-init="init()" class="space-y-6">
    <!-- Demo Banner -->
    <div x-show="isDemoData" x-cloak class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-center justify-between shadow-sm">
        <div class="flex items-center gap-3 text-xs text-amber-800 font-bold">
            <span>Belum ada transaksi nyata. Menampilkan data analitik demo visual.</span>
        </div>
        <button @click="loadData()" class="px-3 py-1.5 bg-white border border-amber-200 rounded-xl text-xs font-bold text-amber-800 hover:bg-amber-100 cursor-pointer">
            Refresh
        </button>
    </div>

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-coffee-950">Ringkasan Operasional</h1>
            <p class="text-sm text-stone-500">Pantau penjualan, status meja, dan pesanan secara realtime.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard.pos') }}" class="px-4 py-2 bg-coffee-700 hover:bg-coffee-800 text-white rounded-xl text-xs font-bold shadow-sm">Buka POS</a>
            <button @click="loadData()" class="px-3 py-2 bg-white border border-stone-200 hover:bg-stone-50 text-stone-700 rounded-xl text-xs font-bold shadow-sm cursor-pointer">
                Refresh
            </button>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-stone-200/70 shadow-sm">
            <p class="text-xs font-semibold text-stone-400 uppercase tracking-wider">Penjualan Hari Ini</p>
            <p class="text-2xl font-bold text-coffee-950 mt-2" x-text="window.formatRupiah(stats.salesToday)"></p>
            <p class="text-xs text-emerald-600 font-semibold mt-1">Realtime terbayar</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-stone-200/70 shadow-sm">
            <p class="text-xs font-semibold text-stone-400 uppercase tracking-wider">Penjualan Bulan Ini</p>
            <p class="text-2xl font-bold text-coffee-950 mt-2" x-text="window.formatRupiah(stats.salesThisMonth)"></p>
            <p class="text-xs text-stone-500 font-medium mt-1">Akumulasi bulan berjalan</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-stone-200/70 shadow-sm">
            <p class="text-xs font-semibold text-stone-400 uppercase tracking-wider">Total Pesanan</p>
            <p class="text-2xl font-bold text-coffee-950 mt-2" x-text="stats.totalOrdersCount"></p>
            <p class="text-xs text-stone-500 font-medium mt-1">Semua pesanan tercatat</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-stone-200/70 shadow-sm">
            <p class="text-xs font-semibold text-stone-400 uppercase tracking-wider">Okupansi Meja</p>
            <p class="text-2xl font-bold text-coffee-950 mt-2">
                <span x-text="stats.occupiedTables"></span> / <span x-text="stats.totalTablesCount"></span>
            </p>
            <p class="text-xs text-stone-500 font-medium mt-1">Meja terisi saat ini</p>
        </div>
    </div>

    <!-- Cashflow Kasir Hari Ini (Live) -->
    <div class="bg-white p-6 rounded-2xl border border-stone-200/70 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="font-bold text-coffee-950 text-base">Cashflow Kasir Hari Ini (Live)</h3>
                <p class="text-xs text-stone-400">Pantauan uang masuk, uang keluar, kembalian, dan saldo cash di mesin kasir secara realtime.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                Auto-Update Aktif
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="p-4 rounded-xl bg-stone-50 border border-stone-100">
                <p class="text-[11px] font-semibold text-stone-400 uppercase">Saldo Awal Kasir</p>
                <p class="text-lg font-bold text-stone-900 mt-1" x-text="window.formatRupiah(cashflow.opening_cash || 0)"></p>
            </div>
            <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-100">
                <p class="text-[11px] font-semibold text-emerald-700 uppercase">Cash Masuk (Net)</p>
                <p class="text-lg font-bold text-emerald-800 mt-1" x-text="window.formatRupiah(cashflow.cash_in || 0)"></p>
                <p class="text-[10px] text-emerald-700/80 mt-0.5">
                    Terima: <span x-text="window.formatRupiah(cashflow.cash_received_total || 0)"></span> •
                    Kembali: <span x-text="window.formatRupiah(cashflow.cash_change_total || 0)"></span>
                </p>
            </div>
            <div class="p-4 rounded-xl bg-sky-50/70 border border-sky-100">
                <p class="text-[11px] font-semibold text-sky-700 uppercase">Non-Cash (QRIS/TF)</p>
                <p class="text-lg font-bold text-sky-800 mt-1" x-text="window.formatRupiah(cashflow.non_cash_in || 0)"></p>
            </div>
            <div class="p-4 rounded-xl bg-rose-50/70 border border-rose-100">
                <p class="text-[11px] font-semibold text-rose-700 uppercase">Keluar / Rollback</p>
                <p class="text-lg font-bold text-rose-800 mt-1" x-text="window.formatRupiah((cashflow.expenses_today || 0) + (cashflow.rolled_back_total || 0))"></p>
                <p class="text-[10px] text-rose-700/80 mt-0.5">
                    Biaya: <span x-text="window.formatRupiah(cashflow.expenses_today || 0)"></span> •
                    Rollback: <span x-text="cashflow.rolled_back_count || 0"></span>x
                </p>
            </div>
            <div class="p-4 rounded-xl bg-coffee-50 border border-coffee-200">
                <p class="text-[11px] font-semibold text-coffee-800 uppercase">Uang Cash di Kasir</p>
                <p class="text-lg font-bold text-coffee-950 mt-1" x-text="window.formatRupiah(cashflow.cash_in_drawer || 0)"></p>
                <p class="text-[10px] text-coffee-700 mt-0.5">
                    Net setelah biaya: <strong x-text="window.formatRupiah(cashflow.net_cashflow || 0)"></strong>
                </p>
            </div>
        </div>

        <!-- Active/Today Cashier Shifts -->
        <div x-show="shiftsToday.length > 0" class="overflow-x-auto pt-2">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-stone-100 text-stone-400 uppercase">
                        <th class="pb-2 font-semibold">Kasir</th>
                        <th class="pb-2 font-semibold">Status</th>
                        <th class="pb-2 font-semibold">Kas Awal</th>
                        <th class="pb-2 font-semibold">Cash Masuk</th>
                        <th class="pb-2 font-semibold">Non-Cash</th>
                        <th class="pb-2 font-semibold">Estimasi Uang di Mesin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <template x-for="s in shiftsToday" :key="s.id">
                        <tr>
                            <td class="py-2.5 font-bold text-stone-900" x-text="s.user_name"></td>
                            <td class="py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                      :class="s.status === 'open' ? 'bg-emerald-100 text-emerald-700' : 'bg-stone-100 text-stone-600'"
                                      x-text="s.status === 'open' ? 'Aktif' : 'Ditutup'"></span>
                            </td>
                            <td class="py-2.5" x-text="window.formatRupiah(s.opening_cash)"></td>
                            <td class="py-2.5 text-emerald-700 font-semibold" x-text="window.formatRupiah(s.cash_in)"></td>
                            <td class="py-2.5 text-sky-700 font-semibold" x-text="window.formatRupiah(s.non_cash_in)"></td>
                            <td class="py-2.5 font-bold text-coffee-950" x-text="window.formatRupiah(s.expected_cash)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Chart + Top Selling -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-stone-200/70 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-coffee-950">Grafik Penjualan Mingguan</h3>
                    <p class="text-xs text-stone-400">Total omzet terbayar per hari</p>
                </div>
            </div>
            <div class="h-72">
                <canvas id="ownerSalesChart"></canvas>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-stone-200/70 shadow-sm flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-coffee-950">Menu Terlaris</h3>
                <div class="flex bg-stone-100 p-1 rounded-xl">
                    <button @click="activeTopTab = 'drinks'"
                            :class="activeTopTab === 'drinks' ? 'bg-white text-coffee-800 shadow-sm' : 'text-stone-500'"
                            class="px-3 py-1 rounded-lg text-xs font-bold cursor-pointer">Minuman</button>
                    <button @click="activeTopTab = 'foods'"
                            :class="activeTopTab === 'foods' ? 'bg-white text-coffee-800 shadow-sm' : 'text-stone-500'"
                            class="px-3 py-1 rounded-lg text-xs font-bold cursor-pointer">Makanan</button>
                </div>
            </div>

            <div class="space-y-3 flex-1">
                <template x-for="(item, idx) in (activeTopTab === 'drinks' ? topDrinks : topFoods)" :key="item.name">
                    <div class="flex items-center justify-between p-3 rounded-xl bg-stone-50 border border-stone-100">
                        <div class="flex items-center gap-3">
                            <span class="w-7 h-7 rounded-lg bg-coffee-100 text-coffee-800 font-bold text-xs flex items-center justify-center" x-text="idx + 1"></span>
                            <div>
                                <p class="text-sm font-bold text-stone-900" x-text="item.name"></p>
                                <p class="text-[11px] text-stone-400" x-text="item.category + ' • ' + window.formatRupiah(item.price)"></p>
                            </div>
                        </div>
                        <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-coffee-700 text-white" x-text="item.qty + 'x'"></span>
                    </div>
                </template>
                <div x-show="(activeTopTab === 'drinks' ? topDrinks : topFoods).length === 0" class="text-center py-8 text-xs text-stone-400">
                    Belum ada data penjualan kategori ini.
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders & Tables -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-stone-200/70 shadow-sm">
            <h3 class="font-bold text-coffee-950 mb-4">Pesanan Terbaru</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-stone-100 text-stone-400 uppercase">
                            <th class="pb-3 font-semibold">Invoice</th>
                            <th class="pb-3 font-semibold">Pelanggan / Meja</th>
                            <th class="pb-3 font-semibold">Total</th>
                            <th class="pb-3 font-semibold">Pembayaran</th>
                            <th class="pb-3 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <template x-for="o in orders.slice(0, 8)" :key="o.id">
                            <tr class="hover:bg-stone-50/70">
                                <td class="py-3 font-bold text-coffee-900" x-text="o.invoice_number"></td>
                                <td class="py-3">
                                    <p class="font-semibold text-stone-800" x-text="o.customer_name || 'Guest'"></p>
                                    <p class="text-[11px] text-stone-400" x-text="o.table ? o.table.table_number : 'Takeaway / Kasir'"></p>
                                </td>
                                <td class="py-3 font-bold text-stone-900" x-text="window.formatRupiah(o.total)"></td>
                                <td class="py-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                          :class="o.payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                                          x-text="o.payment_status + (o.payment_method ? ' (' + o.payment_method + ')' : '')"></span>
                                </td>
                                <td class="py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border uppercase"
                                          :class="{
                                              'bg-rose-50 border-rose-200 text-rose-700': o.order_status === 'new',
                                              'bg-amber-50 border-amber-200 text-amber-700': o.order_status === 'preparing',
                                              'bg-emerald-50 border-emerald-200 text-emerald-700': o.order_status === 'ready',
                                              'bg-stone-100 border-stone-200 text-stone-600': o.order_status === 'completed' || o.order_status === 'cancelled'
                                          }"
                                          x-text="o.order_status"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-stone-200/70 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-coffee-950">Status Meja Live</h3>
                <a href="{{ route('dashboard.tables') }}" class="text-xs font-bold text-coffee-700 hover:underline">Kelola</a>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <template x-for="t in tables" :key="t.id">
                    <div class="p-3 rounded-xl border text-xs flex items-center justify-between"
                         :class="{
                             'bg-emerald-50 border-emerald-200 text-emerald-800': t.status === 'available',
                             'bg-rose-50 border-rose-200 text-rose-800': t.status === 'occupied',
                             'bg-amber-50 border-amber-200 text-amber-800': t.status === 'reserved'
                         }">
                        <div>
                            <p class="font-bold" x-text="t.table_number"></p>
                            <p class="text-[10px] uppercase font-semibold opacity-75" x-text="t.status"></p>
                        </div>
                        <span x-show="t.calling_waiter" class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-ping" title="Memanggil pelayan"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ownerDashboard() {
    return {
        orders: [],
        tables: [],
        products: [],
        categories: [],
        shiftsToday: [],
        cashflow: {},
        activeTopTab: 'drinks',
        isDemoData: false,
        chartInstance: null,

        get stats() {
            const today = new Date().toISOString().split('T')[0];
            const firstDay = new Date();
            firstDay.setDate(1);
            const startOfMonth = firstDay.toISOString().split('T')[0];

            const salesToday = this.orders
                .filter(o => (o.created_at || '').startsWith(today) && o.payment_status === 'paid' && o.order_status !== 'cancelled')
                .reduce((s, o) => s + Number(o.total), 0);

            const salesThisMonth = this.orders
                .filter(o => (o.created_at || '') >= startOfMonth && o.payment_status === 'paid' && o.order_status !== 'cancelled')
                .reduce((s, o) => s + Number(o.total), 0);

            return {
                salesToday: salesToday || (this.isDemoData ? 134200 : 0),
                salesThisMonth: salesThisMonth || (this.isDemoData ? 435200 : 0),
                totalOrdersCount: this.orders.length,
                occupiedTables: this.tables.filter(t => t.status === 'occupied').length,
                totalTablesCount: this.tables.length,
            };
        },

        get topDrinks() {
            return this.computeTop('drink');
        },

        get topFoods() {
            return this.computeTop('food');
        },

        computeTop(type) {
            if (this.isDemoData) {
                return type === 'drink'
                    ? [
                        { name: 'Kopi Susu Gula Aren', qty: 42, category: 'Coffee', price: 24000 },
                        { name: 'Iced Americano', qty: 35, category: 'Coffee', price: 22000 },
                        { name: 'Matcha Latte', qty: 28, category: 'Tea & Milk', price: 28000 },
                    ]
                    : [
                        { name: 'Butter Croissant', qty: 22, category: 'Pastry & Bakery', price: 20000 },
                        { name: 'Cinnamon Roll', qty: 15, category: 'Pastry & Bakery', price: 25000 },
                        { name: 'Nasi Goreng Kampung', qty: 12, category: 'Main Course', price: 35000 },
                    ];
            }

            const map = {};
            this.orders.forEach(o => {
                (o.order_items || []).forEach(item => {
                    const p = item.product;
                    if (!p) return;
                    if (!map[p.id]) {
                        const cat = this.categories.find(c => c.id === p.category_id);
                        map[p.id] = { name: p.name, qty: 0, category: cat ? cat.name : 'Uncategorized', price: Number(p.price) };
                    }
                    map[p.id].qty += Number(item.qty);
                });
            });

            const list = Object.values(map);
            const drinkKeys = ['coffee', 'tea', 'milk', 'drink', 'beverage', 'minuman'];
            const foodKeys = ['pastry', 'bakery', 'food', 'course', 'snack', 'camilan', 'makanan'];
            const keys = type === 'drink' ? drinkKeys : foodKeys;

            return list
                .filter(p => keys.some(k => p.category.toLowerCase().includes(k)))
                .sort((a, b) => b.qty - a.qty)
                .slice(0, 3);
        },

        async init() {
            await this.loadData();
            setInterval(() => this.loadData(), 10000);

            if (window.Echo) {
                window.Echo.channel('orders')
                    .listen('.OrderCreated', () => this.loadData())
                    .listen('.OrderUpdated', () => this.loadData());

                window.Echo.channel('tables')
                    .listen('.TableUpdated', () => this.loadData());
            }
        },

        async loadData() {
            try {
                const res = await window.apiFetch('/api/dashboard');
                this.tables = res.tables || [];
                this.products = res.products || [];
                this.categories = res.categories || [];
                this.shiftsToday = res.shifts_today || [];
                this.cashflow = res.cashflow_today || {};

                if (!res.orders || res.orders.length === 0) {
                    this.isDemoData = true;
                    const today = new Date().toISOString().split('T')[0];
                    this.orders = [
                        { id: '1', invoice_number: 'INV-DEMO-4821', customer_name: 'Aditya Pratama', total: 85800, payment_method: 'qris', payment_status: 'paid', order_status: 'completed', created_at: `${today}T10:15:00Z`, table: { table_number: 'Meja 1' } },
                        { id: '2', invoice_number: 'INV-DEMO-9844', customer_name: 'Siti Rahma', total: 48400, payment_method: 'cash', payment_status: 'paid', order_status: 'completed', created_at: `${today}T11:40:00Z`, table: { table_number: 'Meja 2' } },
                    ];
                } else {
                    this.isDemoData = false;
                    this.orders = res.orders;
                }
                this.renderChart();
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        renderChart() {
            const ctx = document.getElementById('ownerSalesChart');
            if (!ctx || !window.Chart) return;

            const weekdayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            let labels = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
            let data = [240000, 310000, 290000, 420000, 580000, 850000, 920000];

            if (!this.isDemoData) {
                const groups = {};
                this.orders.forEach(o => {
                    if (o.payment_status !== 'paid' || o.order_status === 'cancelled') return;
                    const dayName = weekdayNames[new Date(o.created_at).getDay()];
                    groups[dayName] = (groups[dayName] || 0) + Number(o.total);
                });
                labels = weekdayNames;
                data = weekdayNames.map(n => groups[n] || 0);
            }

            if (this.chartInstance) this.chartInstance.destroy();
            this.chartInstance = new window.Chart(ctx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                        label: 'Penjualan (Rp)',
                        data,
                        borderColor: '#6f4225',
                        backgroundColor: 'rgba(111, 66, 37, 0.12)',
                        fill: true,
                        tension: 0.35,
                        pointRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }
    };
}
</script>
@endpush
