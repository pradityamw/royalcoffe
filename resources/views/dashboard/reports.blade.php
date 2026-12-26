@extends('layouts.dashboard')

@section('title', 'Laporan Keuangan - Te_NangCoffee')
@section('page-title', 'Laporan Keuangan')

@section('content')
<div x-data="reportsPage()" x-init="loadData()" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-coffee-950">Laporan Keuangan</h1>
            <p class="text-sm text-stone-500">Analisis omzet penjualan, pengeluaran operasional, dan laba bersih.</p>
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
        startDate: d30.toISOString().split('T')[0],
        endDate: today,
        isExpenseModalOpen: false,
        expForm: { title: '', amount: '', category: 'operational', expense_date: today },
        barChart: null,
        pieChart: null,

        get totalRevenue() { return this.orders.reduce((s, o) => s + Number(o.total), 0); },
        get totalExpense() { return this.expenses.reduce((s, e) => s + Number(e.amount), 0); },
        get netProfit() { return this.totalRevenue - this.totalExpense; },

        async loadData() {
            try {
                const res = await window.apiFetch(`/api/reports?start_date=${this.startDate}&end_date=${this.endDate}`);
                this.orders = res.orders || [];
                this.expenses = res.expenses || [];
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

        exportExcel() {
            if (!window.XLSX) return;
            const wb = window.XLSX.utils.book_new();
            const wsOrders = window.XLSX.utils.json_to_sheet(this.orders.map(o => ({
                Invoice: o.invoice_number, Pelanggan: o.customer_name, Total: o.total, Metode: o.payment_method, Tanggal: o.created_at
            })));
            const wsExp = window.XLSX.utils.json_to_sheet(this.expenses.map(e => ({
                Tanggal: e.expense_date, Keterangan: e.title, Kategori: e.category, Nominal: e.amount
            })));
            window.XLSX.utils.book_append_sheet(wb, wsOrders, 'Penjualan');
            window.XLSX.utils.book_append_sheet(wb, wsExp, 'Pengeluaran');
            window.XLSX.writeFile(wb, `Laporan-Te_NangCoffee-${this.startDate}.xlsx`);
        },

        exportPDF() {
            if (!window.jsPDF) return;
            const doc = new window.jsPDF();
            doc.text(`Laporan Keuangan Te_NangCoffee (${this.startDate} s/d ${this.endDate})`, 14, 15);
            window.autoTable(doc, {
                startY: 22,
                head: [['Keterangan', 'Nilai']],
                body: [
                    ['Total Pemasukan', window.formatRupiah(this.totalRevenue)],
                    ['Total Pengeluaran', window.formatRupiah(this.totalExpense)],
                    ['Laba Bersih', window.formatRupiah(this.netProfit)],
                ]
            });
            doc.save(`Laporan-Te_NangCoffee-${this.startDate}.pdf`);
        }
    };
}
</script>
@endpush
