@extends('layouts.dashboard')

@section('title', 'Kelola Meja & QR - Te_NangCoffee')
@section('page-title', 'Manajemen Meja & QR Code')

@section('content')
<div x-data="tablesManager()" x-init="init()" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 no-print">
        <div>
            <h1 class="text-2xl font-bold text-coffee-950">Manajemen Meja &amp; QR Code</h1>
            <p class="text-sm text-stone-500">Kelola daftar meja, status ketersediaan realtime, dan cetak QR Code pemesanan.</p>
        </div>
        <div class="flex items-center gap-2">
            <button @click="printAllQR()" :disabled="tables.length === 0"
                    class="px-4 py-2 bg-white border border-stone-200 hover:bg-stone-50 text-stone-700 rounded-xl font-bold text-xs shadow-sm cursor-pointer disabled:opacity-50">
                Cetak Semua QR
            </button>
            <button @click="openAddModal()"
                    class="px-4 py-2 bg-coffee-700 hover:bg-coffee-800 text-white rounded-xl font-bold text-xs shadow-sm cursor-pointer">
                + Tambah Meja Baru
            </button>
        </div>
    </div>

    <!-- Search -->
    <div class="no-print">
        <input type="text" x-model="searchQuery" placeholder="Cari nomor meja atau slug QR..."
               class="w-full max-w-sm px-4 py-2.5 bg-white border border-stone-200 rounded-xl text-sm focus:outline-none focus:border-coffee-700">
    </div>

    <!-- Tables Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 no-print">
        <template x-for="t in filteredTables" :key="t.id">
            <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="font-bold text-lg text-coffee-950" x-text="t.table_number"></h3>
                        <p class="text-xs text-stone-400" x-text="'/order/' + t.qr_code"></p>
                    </div>
                    <select :value="t.status" @change="updateStatus(t.id, $event.target.value)"
                            class="px-2.5 py-1 rounded-full text-[11px] font-bold border uppercase cursor-pointer"
                            :class="{
                                'bg-emerald-50 border-emerald-200 text-emerald-700': t.status === 'available',
                                'bg-rose-50 border-rose-200 text-rose-700': t.status === 'occupied',
                                'bg-amber-50 border-amber-200 text-amber-700': t.status === 'reserved'
                            }">
                        <option value="available">Available</option>
                        <option value="occupied">Occupied</option>
                        <option value="reserved">Reserved</option>
                    </select>
                </div>

                <!-- QR Preview -->
                <div class="bg-stone-50 rounded-xl p-4 flex flex-col items-center justify-center border border-stone-100">
                    <img :src="qrImages[t.id]" x-show="qrImages[t.id]" class="w-32 h-32 rounded-lg" alt="QR">
                    <a :href="'/order/' + t.qr_code" target="_blank" class="mt-2 text-[11px] font-bold text-coffee-700 hover:underline">
                        Buka Halaman Order &rarr;
                    </a>
                </div>

                <div class="flex items-center gap-2">
                    <button @click="printSingleQR(t)" class="flex-1 py-2 bg-stone-100 hover:bg-stone-200 text-stone-800 rounded-xl text-xs font-bold cursor-pointer">
                        Cetak QR
                    </button>
                    <button @click="deleteTable(t)" class="py-2 px-3 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl text-xs font-bold cursor-pointer">
                        Hapus
                    </button>
                </div>
            </div>
        </template>
    </div>

    <!-- Add Modal -->
    <div x-show="isAddModalOpen" x-cloak class="fixed inset-0 z-50 bg-stone-900/50 backdrop-blur-sm flex items-center justify-center p-4 no-print">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-coffee-950">Tambah Meja Baru</h3>
                <button @click="isAddModalOpen = false" class="text-stone-400 font-bold cursor-pointer">&times;</button>
            </div>
            <form @submit.prevent="addTable()" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Nomor / Nama Meja</label>
                    <input type="text" x-model="tableNumber" @input="suggestSlug()" required placeholder="Contoh: Meja 11"
                           class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Slug QR Code</label>
                    <input type="text" x-model="qrCodeSlug" required placeholder="table-11"
                           class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm">
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="submit" :disabled="submitting" class="flex-1 py-2.5 bg-coffee-700 text-white rounded-xl text-xs font-bold cursor-pointer">Simpan</button>
                    <button type="button" @click="isAddModalOpen = false" class="flex-1 py-2.5 bg-stone-100 text-stone-700 rounded-xl text-xs font-bold cursor-pointer">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Print QR Section -->
    <div id="qr-print-section" class="print-only">
        <div class="grid grid-cols-2 gap-6">
            <template x-for="t in printList" :key="t.id">
                <div class="border-2 border-black rounded-xl p-6 text-center page-break-inside-avoid">
                    <h2 class="text-xl font-bold mb-1">Te_NangCoffee</h2>
                    <p class="text-sm font-semibold mb-3" x-text="t.table_number"></p>
                    <img :src="qrImages[t.id]" class="w-44 h-44 mx-auto mb-3" alt="QR">
                    <p class="text-xs">Scan untuk melihat menu &amp; memesan</p>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function tablesManager() {
    return {
        tables: [],
        qrImages: {},
        searchQuery: '',
        isAddModalOpen: false,
        tableNumber: '',
        qrCodeSlug: '',
        submitting: false,
        printList: [],

        get filteredTables() {
            const q = this.searchQuery.toLowerCase();
            return this.tables.filter(t =>
                t.table_number.toLowerCase().includes(q) || (t.qr_code || '').toLowerCase().includes(q)
            );
        },

        async init() {
            await this.fetchTables();
            if (window.Echo) {
                window.Echo.channel('tables')
                    .listen('.TableUpdated', () => this.fetchTables());
            }
        },

        async fetchTables() {
            try {
                this.tables = await window.apiFetch('/api/tables');
                await this.generateAllQRs();
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        async generateAllQRs() {
            if (!window.QRCode) return;
            for (const t of this.tables) {
                const url = `${window.location.origin}/order/${t.qr_code}`;
                this.qrImages[t.id] = await window.QRCode.toDataURL(url, { width: 220, margin: 1 });
            }
        },

        openAddModal() {
            this.tableNumber = '';
            this.qrCodeSlug = '';
            this.isAddModalOpen = true;
        },

        suggestSlug() {
            const s = this.tableNumber.toLowerCase().trim().replace(/meja\s+/g, 'table-').replace(/\s+/g, '-');
            this.qrCodeSlug = s.startsWith('table-') ? s : `table-${s}`;
        },

        async addTable() {
            this.submitting = true;
            try {
                await window.apiFetch('/api/tables', {
                    method: 'POST',
                    body: JSON.stringify({ table_number: this.tableNumber, qr_code: this.qrCodeSlug }),
                });
                window.toast.success(`${this.tableNumber} berhasil ditambahkan!`);
                this.isAddModalOpen = false;
                await this.fetchTables();
            } catch (err) {
                window.toast.error(err.message);
            } finally {
                this.submitting = false;
            }
        },

        async updateStatus(tableId, status) {
            try {
                await window.apiFetch(`/api/tables/${tableId}/status`, {
                    method: 'PATCH',
                    body: JSON.stringify({ status }),
                });
                window.toast.success('Status meja diperbarui');
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        async deleteTable(table) {
            if (!confirm(`Hapus ${table.table_number}?`)) return;
            try {
                await window.apiFetch(`/api/tables/${table.id}`, { method: 'DELETE' });
                window.toast.info('Meja telah dihapus');
                await this.fetchTables();
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        printSingleQR(table) {
            this.printList = [table];
            setTimeout(() => window.print(), 250);
        },

        printAllQR() {
            this.printList = this.tables;
            setTimeout(() => window.print(), 250);
        }
    };
}
</script>
@endpush
