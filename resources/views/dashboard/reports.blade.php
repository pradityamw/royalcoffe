@extends('layouts.dashboard')

@section('title', 'Laporan Keuangan - Te_NangCoffee')
@section('page-title', 'Laporan Keuangan')

@section('content')
<div x-data="reportsPage()" x-init="init()" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-bold text-coffee-950">Laporan Keuangan</h1>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Live
                </span>
            </div>
            <p class="text-sm text-stone-500">Analisis omzet penjualan, cashflow kasir, pengeluaran operasional, dan laba bersih secara realtime.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <input type="date" x-model="startDate" @change="loadData()" class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs">
            <span class="text-xs text-stone-400">s/d</span>
            <input type="date" x-model="endDate" @change="loadData()" class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs">
            <button @click="exportExcel()" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold cursor-pointer">Export Excel</button>
            <button @click="exportPDF()" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold cursor-pointer">Export PDF</button>
            <button @click="isExpenseModalOpen = true" class="px-3.5 py-2 bg-coffee-700 hover:bg-coffee-800 text-white rounded-xl text-xs font-bold cursor-pointer">+ Catat Pengeluaran</button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-stone-200/70 shadow-sm">
            <p class="text-xs font-semibold text-stone-400 uppercase">Total Pemasukan</p>
            <p class="text-2xl font-bold text-emerald-700 mt-2" x-text="window.formatRupiah(totalRevenue)"></p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-stone-200/70 shadow-sm">
            <p class="text-xs font-semibold text-stone-400 uppercase">Total Pengeluaran</p>
            <p class="text-2xl font-bold text-rose-600 mt-2" x-text="window.formatRupiah(totalExpense)"></p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-stone-200/70 shadow-sm">
            <p class="text-xs font-semibold text-stone-400 uppercase">Laba Bersih</p>
            <p class="text-2xl font-bold mt-2" :class="netProfit >= 0 ? 'text-coffee-900' : 'text-rose-600'" x-text="window.formatRupiah(netProfit)"></p>
        </div>
    </div>

    <!-- Payment Method Breakdown (Cash, QRIS, Transfer) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-emerald-50/60 p-5 rounded-2xl border border-emerald-200/70 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-emerald-800 uppercase">Cash (Tunai)</p>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800"
                      x-text="(paymentBreakdown.cash?.count || 0) + ' transaksi'"></span>
            </div>
            <p class="text-2xl font-bold text-emerald-900 mt-2" x-text="window.formatRupiah(paymentBreakdown.cash?.total || 0)"></p>
            <p class="text-[11px] text-emerald-700 mt-1">
                Uang Masuk: <strong x-text="window.formatRupiah(paymentBreakdown.cash?.received || 0)"></strong> •
                Kembalian Keluar: <strong x-text="window.formatRupiah(paymentBreakdown.cash?.change || 0)"></strong>
            </p>
        </div>

        <div class="bg-sky-50/60 p-5 rounded-2xl border border-sky-200/70 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-sky-800 uppercase">QRIS</p>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800"
                      x-text="(paymentBreakdown.qris?.count || 0) + ' transaksi'"></span>
            </div>
            <p class="text-2xl font-bold text-sky-900 mt-2" x-text="window.formatRupiah(paymentBreakdown.qris?.total || 0)"></p>
            <p class="text-[11px] text-sky-700 mt-1">Pembayaran non-tunai via QRIS</p>
        </div>

        <div class="bg-amber-50/60 p-5 rounded-2xl border border-amber-200/70 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-amber-800 uppercase">Transfer Bank</p>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800"
                      x-text="(paymentBreakdown.transfer?.count || 0) + ' transaksi'"></span>
            </div>
            <p class="text-2xl font-bold text-amber-900 mt-2" x-text="window.formatRupiah(paymentBreakdown.transfer?.total || 0)"></p>
            <p class="text-[11px] text-amber-700 mt-1">Pembayaran non-tunai via Transfer</p>
        </div>
    </div>

    <!-- Cashflow Kasir & Shift Tracking -->
    <div class="bg-white rounded-2xl border border-stone-200/70 shadow-sm p-6 space-y-4">
        <div>
            <h3 class="font-bold text-coffee-950 text-base">Cashflow Uang Cash &amp; Shift Kasir</h3>
            <p class="text-xs text-stone-400">Lacak saldo awal mesin kasir, uang cash masuk/keluar, pengeluaran, dan selisih tutup shift pada periode dipilih.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="p-4 rounded-xl bg-stone-50 border border-stone-100">
                <p class="text-[11px] font-semibold text-stone-400 uppercase">Saldo Awal Kasir</p>
                <p class="text-lg font-bold text-stone-900 mt-1" x-text="window.formatRupiah(cashflow.opening_cash || 0)"></p>
            </div>
            <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-100">
                <p class="text-[11px] font-semibold text-emerald-700 uppercase">Cash Masuk (Net)</p>
                <p class="text-lg font-bold text-emerald-800 mt-1" x-text="window.formatRupiah(cashflow.cash_in || 0)"></p>
            </div>
            <div class="p-4 rounded-xl bg-rose-50/70 border border-rose-100">
                <p class="text-[11px] font-semibold text-rose-700 uppercase">Keluar / Pengeluaran</p>
                <p class="text-lg font-bold text-rose-800 mt-1" x-text="window.formatRupiah(cashflow.expenses_total || 0)"></p>
                <p class="text-[10px] text-rose-700/80 mt-0.5">
                    Rollback/Batal: <span x-text="(cashflow.rolled_back_count || 0) + 'x (' + window.formatRupiah(cashflow.rolled_back_total || 0) + ')'"></span>
                </p>
            </div>
            <div class="p-4 rounded-xl bg-coffee-50 border border-coffee-200">
                <p class="text-[11px] font-semibold text-coffee-800 uppercase">Cash di Mesin Kasir</p>
                <p class="text-lg font-bold text-coffee-950 mt-1" x-text="window.formatRupiah(cashflow.cash_in_drawer || 0)"></p>
                <p class="text-[10px] text-coffee-700 mt-0.5">Saldo Awal + Cash Masuk</p>
            </div>
            <div class="p-4 rounded-xl bg-stone-900 text-white">
                <p class="text-[11px] font-semibold text-stone-300 uppercase">Net Cashflow</p>
                <p class="text-lg font-bold mt-1" x-text="window.formatRupiah(cashflow.net_cashflow || 0)"></p>
                <p class="text-[10px] text-stone-300 mt-0.5">Setelah dikurangi pengeluaran</p>
            </div>
        </div>

        <div x-show="shifts.length > 0" class="overflow-x-auto pt-2">
            <table class="w-full text-left text-xs">
                <thead class="bg-stone-50 text-stone-500 uppercase">
                    <tr>
                        <th class="p-3">Tanggal Buka</th>
                        <th class="p-3">Kasir</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Kas Awal</th>
                        <th class="p-3">Cash Masuk</th>
                        <th class="p-3">QRIS</th>
                        <th class="p-3">Transfer</th>
                        <th class="p-3">Estimasi Kasir</th>
                        <th class="p-3">Kas Aktual Tutup</th>
                        <th class="p-3">Selisih</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <template x-for="s in shifts" :key="s.id">
                        <tr>
                            <td class="p-3 text-stone-600" x-text="formatDateTime(s.opened_at)"></td>
                            <td class="p-3 font-bold text-stone-900" x-text="s.user_name"></td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                      :class="s.status === 'open' ? 'bg-emerald-100 text-emerald-700' : 'bg-stone-100 text-stone-600'"
                                      x-text="s.status === 'open' ? 'Aktif' : 'Ditutup'"></span>
                            </td>
                            <td class="p-3" x-text="window.formatRupiah(s.opening_cash)"></td>
                            <td class="p-3 font-semibold text-emerald-700" x-text="window.formatRupiah(s.cash_in)"></td>
                            <td class="p-3 font-semibold text-sky-700" x-text="window.formatRupiah(s.qris_in)"></td>
                            <td class="p-3 font-semibold text-amber-700" x-text="window.formatRupiah(s.transfer_in)"></td>
                            <td class="p-3 font-bold text-coffee-950" x-text="window.formatRupiah(s.expected_cash)"></td>
                            <td class="p-3" x-text="s.closing_cash !== null ? window.formatRupiah(s.closing_cash) : '-'"></td>
                            <td class="p-3 font-bold"
                                :class="s.variance === null ? 'text-stone-400' : (s.variance >= 0 ? 'text-emerald-700' : 'text-rose-600')"
                                x-text="s.variance !== null ? window.formatRupiah(s.variance) : '-'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-stone-200/70 shadow-sm">
            <h3 class="font-bold text-coffee-950 mb-4">Tren Pemasukan vs Pengeluaran</h3>
            <div class="h-72"><canvas id="reportBarChart"></canvas></div>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-stone-200/70 shadow-sm">
            <h3 class="font-bold text-coffee-950 mb-4">Distribusi Pengeluaran</h3>
            <div class="h-72"><canvas id="reportPieChart"></canvas></div>
        </div>
    </div>

    <!-- Transactions Breakdown by Payment Method -->
    <div class="bg-white rounded-2xl border border-stone-200/70 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-stone-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-coffee-950">Rincian Transaksi Masuk</h3>
                <p class="text-xs text-stone-400">Filter berdasarkan metode pembayaran Cash, QRIS, atau Transfer.</p>
            </div>
            <div class="flex flex-wrap gap-1.5 bg-stone-100 p-1 rounded-xl">
                <button @click="paymentFilter = 'all'"
                        :class="paymentFilter === 'all' ? 'bg-white text-coffee-900 shadow-sm' : 'text-stone-500'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer">Semua (<span x-text="orders.length"></span>)</button>
                <button @click="paymentFilter = 'cash'"
                        :class="paymentFilter === 'cash' ? 'bg-emerald-600 text-white shadow-sm' : 'text-stone-500'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer">Cash (<span x-text="paymentBreakdown.cash?.count || 0"></span>)</button>
                <button @click="paymentFilter = 'qris'"
                        :class="paymentFilter === 'qris' ? 'bg-sky-600 text-white shadow-sm' : 'text-stone-500'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer">QRIS (<span x-text="paymentBreakdown.qris?.count || 0"></span>)</button>
                <button @click="paymentFilter = 'transfer'"
                        :class="paymentFilter === 'transfer' ? 'bg-amber-600 text-white shadow-sm' : 'text-stone-500'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer">Transfer (<span x-text="paymentBreakdown.transfer?.count || 0"></span>)</button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-stone-50 text-stone-500 uppercase">
                    <tr>
                        <th class="p-4">Tanggal</th>
                        <th class="p-4">Invoice</th>
                        <th class="p-4">Pelanggan</th>
                        <th class="p-4">Metode</th>
                        <th class="p-4">Tunai / Kembalian</th>
                        <th class="p-4 text-right">Total Masuk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <template x-for="o in filteredOrders" :key="o.id">
                        <tr>
                            <td class="p-4 text-stone-600" x-text="formatDateTime(o.created_at)"></td>
                            <td class="p-4 font-bold text-coffee-900" x-text="o.invoice_number"></td>
                            <td class="p-4 text-stone-800" x-text="o.customer_name || '-'"></td>
                            <td class="p-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                      :class="{
                                          'bg-emerald-100 text-emerald-800': o.payment_method === 'cash',
                                          'bg-sky-100 text-sky-800': o.payment_method === 'qris',
                                          'bg-amber-100 text-amber-800': o.payment_method === 'transfer'
                                      }"
                                      x-text="o.payment_method"></span>
                            </td>
                            <td class="p-4 text-stone-600">
                                <template x-if="o.payment_method === 'cash' && o.cash_received !== null">
                                    <span>
                                        Bayar <strong x-text="window.formatRupiah(o.cash_received)"></strong> •
                                        Kembali <strong x-text="window.formatRupiah(o.cash_change || 0)"></strong>
                                    </span>
                                </template>
                                <template x-if="o.payment_method !== 'cash' || o.cash_received === null">
                                    <span class="text-stone-400">-</span>
                                </template>
                            </td>
                            <td class="p-4 text-right font-bold text-emerald-700" x-text="window.formatRupiah(o.total)"></td>
                        </tr>
                    </template>
                    <tr x-show="filteredOrders.length === 0">
                        <td colspan="6" class="p-8 text-center text-stone-400">Belum ada transaksi pada kategori ini.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Expenses List -->
    <div class="bg-white rounded-2xl border border-stone-200/70 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-stone-100">
            <h3 class="font-bold text-coffee-950">Daftar Pengeluaran</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-stone-50 text-stone-500 uppercase">
                    <tr>
                        <th class="p-4">Tanggal</th>
                        <th class="p-4">Keterangan</th>
                        <th class="p-4">Kategori</th>
                        <th class="p-4">Nominal</th>
                        <th class="p-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <template x-for="exp in expenses" :key="exp.id">
                        <tr>
                            <td class="p-4 text-stone-600" x-text="exp.expense_date"></td>
                            <td class="p-4 font-bold text-stone-900" x-text="exp.title"></td>
                            <td class="p-4 uppercase text-[11px] font-semibold text-coffee-700" x-text="exp.category"></td>
                            <td class="p-4 font-bold text-rose-600" x-text="window.formatRupiah(exp.amount)"></td>
                            <td class="p-4 text-right">
                                <button @click="deleteExpense(exp.id)" class="px-3 py-1 bg-rose-50 text-rose-600 rounded-lg font-bold cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Expense Modal -->
    <div x-show="isExpenseModalOpen" x-cloak class="fixed inset-0 z-50 bg-stone-900/50 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
            <h3 class="font-bold text-coffee-950">Catat Pengeluaran Baru</h3>
            <form @submit.prevent="addExpense()" class="space-y-3">
                <input type="text" x-model="expForm.title" required placeholder="Judul pengeluaran (misal: Beli Biji Kopi)" class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm">
                <input type="number" min="1" x-model="expForm.amount" required placeholder="Nominal (Rp)" class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm">
                <select x-model="expForm.category" class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm">
                    <option value="operational">Operasional</option>
                    <option value="ingredients">Bahan Baku</option>
                    <option value="salary">Gaji Karyawan</option>
                </select>
                <input type="date" x-model="expForm.expense_date" required class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm">
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 py-2.5 bg-coffee-700 text-white rounded-xl text-xs font-bold cursor-pointer">Simpan</button>
                    <button type="button" @click="isExpenseModalOpen = false" class="flex-1 py-2.5 bg-stone-100 text-stone-700 rounded-xl text-xs font-bold cursor-pointer">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function reportsPage() {
    const today = new Date().toISOString().split('T')[0];
    const d30 = new Date();
    d30.setDate(d30.getDate() - 30);

    return {
        orders: [],
        expenses: [],
        shifts: [],
        paymentBreakdown: {},
        cashflow: {},
        paymentFilter: 'all',
        startDate: d30.toISOString().split('T')[0],
        endDate: today,
        isExpenseModalOpen: false,
        expForm: { title: '', amount: '', category: 'operational', expense_date: today },
        barChart: null,
        pieChart: null,

        get totalRevenue() { return this.orders.reduce((s, o) => s + Number(o.total), 0); },
        get totalExpense() { return this.expenses.reduce((s, e) => s + Number(e.amount), 0); },
        get netProfit() { return this.totalRevenue - this.totalExpense; },
        get filteredOrders() {
            if (this.paymentFilter === 'all') return this.orders;
            return this.orders.filter(o => o.payment_method === this.paymentFilter);
        },

        formatDateTime(iso) {
            if (!iso) return '-';
            return new Date(iso).toLocaleString('id-ID', {
                day: '2-digit', month: '2-digit', year: 'numeric',
                hour: '2-digit', minute: '2-digit',
            });
        },

        async init() {
            await this.loadData();

            if (window.Echo) {
                window.Echo.channel('orders')
                    .listen('.OrderCreated', () => this.loadData())
                    .listen('.OrderUpdated', () => this.loadData());
            }

            setInterval(() => {
                if (document.visibilityState === 'visible') {
                    this.loadData();
                }
            }, 5000);
        },

        async loadData() {
            try {
                const res = await window.apiFetch(`/api/reports?start_date=${this.startDate}&end_date=${this.endDate}`);
                this.orders = res.orders || [];
                this.expenses = res.expenses || [];
                this.shifts = res.shifts || [];
                this.paymentBreakdown = res.payment_breakdown || {};
                this.cashflow = res.cashflow_summary || {};
                this.renderCharts();
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        renderCharts() {
            if (!window.Chart) return;

            // Bar chart
            const map = {};
            this.orders.forEach(o => {
                const d = (o.created_at || '').split('T')[0];
                if (!map[d]) map[d] = { date: d, rev: 0, exp: 0 };
                map[d].rev += Number(o.total);
            });
            this.expenses.forEach(e => {
                const d = e.expense_date;
                if (!map[d]) map[d] = { date: d, rev: 0, exp: 0 };
                map[d].exp += Number(e.amount);
            });
            const trend = Object.values(map).sort((a, b) => a.date.localeCompare(b.date));

            const barCtx = document.getElementById('reportBarChart');
            if (barCtx) {
                if (this.barChart) this.barChart.destroy();
                this.barChart = new window.Chart(barCtx, {
                    type: 'bar',
                    data: {
                        labels: trend.map(t => t.date),
                        datasets: [
                            { label: 'Penjualan', data: trend.map(t => t.rev), backgroundColor: '#6f4225' },
                            { label: 'Pengeluaran', data: trend.map(t => t.exp), backgroundColor: '#ef4444' },
                        ]
                    },
                    options: { responsive: true, maintainAspectRatio: false }
                });
            }

            // Pie chart
            const op = this.expenses.filter(e => e.category === 'operational').reduce((s, e) => s + Number(e.amount), 0);
            const ing = this.expenses.filter(e => e.category === 'ingredients').reduce((s, e) => s + Number(e.amount), 0);
            const sal = this.expenses.filter(e => e.category === 'salary').reduce((s, e) => s + Number(e.amount), 0);

            const pieCtx = document.getElementById('reportPieChart');
            if (pieCtx) {
                if (this.pieChart) this.pieChart.destroy();
                this.pieChart = new window.Chart(pieCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Operasional', 'Bahan Baku', 'Gaji'],
                        datasets: [{ data: [op, ing, sal], backgroundColor: ['#a06a42', '#dcbaa2', '#55311b'] }]
                    },
                    options: { responsive: true, maintainAspectRatio: false }
                });
            }
        },

        async addExpense() {
            try {
                await window.apiFetch('/api/expenses', { method: 'POST', body: JSON.stringify(this.expForm) });
                window.toast.success('Pengeluaran dicatat');
                this.expForm.title = '';
                this.expForm.amount = '';
                this.isExpenseModalOpen = false;
                await this.loadData();
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        async deleteExpense(id) {
            if (!confirm('Hapus catatan pengeluaran ini?')) return;
            try {
                await window.apiFetch(`/api/expenses/${id}`, { method: 'DELETE' });
                window.toast.info('Pengeluaran dihapus');
                await this.loadData();
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        formatExcelNumber(val) {
            if (val === null || val === undefined || val === '') return '';
            return Math.round(Number(val)).toLocaleString('id-ID');
        },

        formatExcelDateTime(iso) {
            if (!iso) return '-';
            const d = new Date(iso);
            if (isNaN(d.getTime())) return String(iso).slice(0, 16).replace('T', ' ');
            const pad = (n) => String(n).padStart(2, '0');
            return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
        },

        chunkArray(arr, size = 100) {
            const chunks = [];
            for (let i = 0; i < arr.length; i += size) {
                chunks.push(arr.slice(i, i + size));
            }
            return chunks.length > 0 ? chunks : [[]];
        },

        async exportExcel() {
            if (!window.XLSX) return;
            const orderChunks = this.chunkArray(this.orders, 100);
            const totalParts = orderChunks.length;

            if (totalParts > 1) {
                window.toast.info(`Memecah ${this.orders.length} data menjadi ${totalParts} file (maks. 100 data/file)...`);
            }

            for (let idx = 0; idx < totalParts; idx++) {
                const chunk = orderChunks[idx];
                const startRow = idx * 100 + 1;
                const endRow = idx * 100 + chunk.length;
                const wb = window.XLSX.utils.book_new();

                const wsOrders = window.XLSX.utils.json_to_sheet(chunk.map(o => ({
                    Invoice: o.invoice_number,
                    Pelanggan: o.customer_name || '-',
                    Tipe: o.table ? o.table.table_number : (o.order_type === 'dine_in' ? 'Dine In' : 'Take Away'),
                    Metode: (o.payment_method || '').toUpperCase(),
                    Subtotal: this.formatExcelNumber(o.subtotal),
                    'Tax_10%': this.formatExcelNumber(o.tax),
                    'Service_5%': this.formatExcelNumber(o.service ?? (Number(o.subtotal || 0) * 0.05)),
                    Total: this.formatExcelNumber(o.total),
                    Tunai_Dibayar: o.payment_method === 'cash' && o.cash_received !== null ? this.formatExcelNumber(o.cash_received) : '-',
                    Kembalian: o.payment_method === 'cash' && o.cash_change !== null ? this.formatExcelNumber(o.cash_change) : '-',
                    Waktu: this.formatExcelDateTime(o.created_at),
                })));
                wsOrders['!cols'] = [
                    { wch: 18 }, { wch: 18 }, { wch: 12 }, { wch: 10 },
                    { wch: 14 }, { wch: 12 }, { wch: 12 }, { wch: 14 },
                    { wch: 15 }, { wch: 13 }, { wch: 18 },
                ];
                window.XLSX.utils.book_append_sheet(wb, wsOrders, 'Penjualan');

                // Include Pengeluaran & Cashflow_Shift on the first part (or only file)
                if (idx === 0) {
                    const wsExp = window.XLSX.utils.json_to_sheet(this.expenses.map(e => ({
                        Tanggal: e.expense_date,
                        Keterangan: e.title,
                        Kategori: e.category,
                        Nominal: this.formatExcelNumber(e.amount),
                    })));
                    wsExp['!cols'] = [
                        { wch: 14 }, { wch: 28 }, { wch: 16 }, { wch: 15 },
                    ];

                    const wsShifts = window.XLSX.utils.json_to_sheet(this.shifts.map(s => ({
                        Waktu_Buka: this.formatExcelDateTime(s.opened_at),
                        Kasir: s.user_name,
                        Status: s.status === 'open' ? 'Aktif' : 'Ditutup',
                        Kas_Awal: this.formatExcelNumber(s.opening_cash),
                        Cash_Masuk: this.formatExcelNumber(s.cash_in),
                        QRIS: this.formatExcelNumber(s.qris_in),
                        Transfer: this.formatExcelNumber(s.transfer_in),
                        Estimasi_Kasir: this.formatExcelNumber(s.expected_cash),
                        Kas_Aktual_Tutup: s.closing_cash !== null ? this.formatExcelNumber(s.closing_cash) : '-',
                        Selisih: s.variance !== null ? this.formatExcelNumber(s.variance) : '-',
                    })));
                    wsShifts['!cols'] = [
                        { wch: 18 }, { wch: 18 }, { wch: 10 }, { wch: 14 },
                        { wch: 14 }, { wch: 14 }, { wch: 14 }, { wch: 16 },
                        { wch: 18 }, { wch: 14 },
                    ];

                    window.XLSX.utils.book_append_sheet(wb, wsExp, 'Pengeluaran');
                    window.XLSX.utils.book_append_sheet(wb, wsShifts, 'Cashflow_Shift');
                }

                const suffix = totalParts > 1 ? `-Part${idx + 1}_${startRow}-${endRow}` : '';
                window.XLSX.writeFile(wb, `Laporan-Te_NangCoffee-${this.startDate}${suffix}.xlsx`);

                if (idx < totalParts - 1) {
                    await new Promise(r => setTimeout(r, 250));
                }
            }
        },

        async exportPDF() {
            if (!window.jsPDF) return;
            const orderChunks = this.chunkArray(this.orders, 100);
            const totalParts = orderChunks.length;

            if (totalParts > 1) {
                window.toast.info(`Memecah ${this.orders.length} data PDF menjadi ${totalParts} file (maks. 100 data/file)...`);
            }

            for (let idx = 0; idx < totalParts; idx++) {
                const chunk = orderChunks[idx];
                const startRow = idx * 100 + 1;
                const endRow = idx * 100 + chunk.length;
                const doc = new window.jsPDF();

                const partLabel = totalParts > 1 ? ` [Bagian ${idx + 1}/${totalParts}: ${startRow}-${endRow}]` : '';
                doc.text(`Laporan Keuangan Te_NangCoffee (${this.startDate} s/d ${this.endDate})${partLabel}`, 14, 15);

                let nextY = 22;
                if (idx === 0) {
                    window.autoTable(doc, {
                        startY: nextY,
                        head: [['Keterangan', 'Nilai']],
                        body: [
                            ['Total Pemasukan', window.formatRupiah(this.totalRevenue)],
                            ['- Pemasukan Cash (Tunai)', window.formatRupiah(this.paymentBreakdown.cash?.total || 0)],
                            ['- Pemasukan QRIS', window.formatRupiah(this.paymentBreakdown.qris?.total || 0)],
                            ['- Pemasukan Transfer Bank', window.formatRupiah(this.paymentBreakdown.transfer?.total || 0)],
                            ['Total Pengeluaran', window.formatRupiah(this.totalExpense)],
                            ['Laba Bersih', window.formatRupiah(this.netProfit)],
                            ['Saldo Awal Mesin Kasir', window.formatRupiah(this.cashflow.opening_cash || 0)],
                            ['Estimasi Cash di Mesin Kasir', window.formatRupiah(this.cashflow.cash_in_drawer || 0)],
                        ]
                    });
                    nextY = (doc.lastAutoTable?.finalY || 90) + 8;
                }

                if (chunk.length > 0) {
                    window.autoTable(doc, {
                        startY: nextY,
                        head: [['Invoice', 'Pelanggan', 'Metode', 'Total', 'Waktu']],
                        body: chunk.map(o => [
                            o.invoice_number,
                            o.customer_name || '-',
                            (o.payment_method || '').toUpperCase(),
                            window.formatRupiah(o.total),
                            this.formatExcelDateTime(o.created_at),
                        ]),
                    });
                }

                const suffix = totalParts > 1 ? `-Part${idx + 1}_${startRow}-${endRow}` : '';
                doc.save(`Laporan-Te_NangCoffee-${this.startDate}${suffix}.pdf`);

                if (idx < totalParts - 1) {
                    await new Promise(r => setTimeout(r, 250));
                }
            }
        }
    };
}
</script>
@endpush
