@extends('layouts.dashboard')

@section('title', 'User Management - Te_NangCoffee')
@section('page-title', 'User Management')

@section('content')
<div x-data="usersManager()" x-init="fetchUsers()" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-coffee-950">Manajemen Karyawan &amp; Akun</h1>
            <p class="text-sm text-stone-500">Kelola akun Owner, Kasir, Dapur (KDS), dan Pelayan.</p>
        </div>
        <button @click="openAddModal()" class="px-4 py-2 bg-coffee-700 hover:bg-coffee-800 text-white rounded-xl font-bold text-xs shadow-sm cursor-pointer">
            + Tambah Karyawan
        </button>
    </div>

    <input type="text" x-model="searchQuery" placeholder="Cari nama, email, atau role..."
           class="w-full max-w-sm px-4 py-2.5 bg-white border border-stone-200 rounded-xl text-sm">

    <div class="bg-white rounded-2xl border border-stone-200/70 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-stone-50 border-b border-stone-100 text-stone-500 uppercase">
                    <tr>
                        <th class="p-4">Nama Lengkap</th>
                        <th class="p-4">Email</th>
                        <th class="p-4">Role</th>
                        <th class="p-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <template x-for="u in filteredUsers" :key="u.id">
                        <tr class="hover:bg-stone-50/70">
                            <td class="p-4 font-bold text-stone-900" x-text="u.fullname"></td>
                            <td class="p-4 text-stone-600" x-text="u.email"></td>
                            <td class="p-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-coffee-100 text-coffee-800" x-text="u.role"></span>
                            </td>
                            <td class="p-4 text-right space-x-2">
                                <button @click="openEditModal(u)" class="px-3 py-1.5 bg-stone-100 hover:bg-stone-200 rounded-lg font-bold text-stone-700 cursor-pointer">Edit</button>
                                <button @click="deleteUser(u)" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 rounded-lg font-bold text-rose-600 cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal -->
    <div x-show="isModalOpen" x-cloak class="fixed inset-0 z-50 bg-stone-900/50 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
            <h3 class="font-bold text-coffee-950" x-text="editingUser ? 'Edit Karyawan' : 'Tambah Karyawan Baru'"></h3>
            <form @submit.prevent="saveUser()" class="space-y-3">
                <input type="text" x-model="form.fullname" required placeholder="Nama Lengkap" class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm">
                <input type="email" x-model="form.email" :disabled="!!editingUser" required placeholder="Email" class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm disabled:opacity-60">
                <input type="password" x-model="form.password" :required="!editingUser" :placeholder="editingUser ? 'Password baru (opsional)' : 'Password (min 6 karakter)'" class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm">
                <select x-model="form.role" class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm">
                    <option value="cashier">Kasir (Cashier)</option>
                    <option value="kitchen">Dapur (Kitchen)</option>
                    <option value="waiter">Pelayan (Waiter)</option>
                    <option value="owner">Owner (Admin)</option>
                </select>
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 py-2.5 bg-coffee-700 text-white rounded-xl text-xs font-bold cursor-pointer">Simpan</button>
                    <button type="button" @click="isModalOpen = false" class="flex-1 py-2.5 bg-stone-100 text-stone-700 rounded-xl text-xs font-bold cursor-pointer">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function usersManager() {
    return {
        users: [],
        searchQuery: '',
        isModalOpen: false,
        editingUser: null,
        form: { fullname: '', email: '', password: '', role: 'cashier' },

        get filteredUsers() {
            const q = this.searchQuery.toLowerCase();
            return this.users.filter(u =>
                u.fullname.toLowerCase().includes(q) || u.email.toLowerCase().includes(q) || u.role.toLowerCase().includes(q)
            );
        },

        async fetchUsers() {
            try {
                this.users = await window.apiFetch('/api/users');
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        openAddModal() {
            this.editingUser = null;
            this.form = { fullname: '', email: '', password: '', role: 'cashier' };
            this.isModalOpen = true;
        },

        openEditModal(u) {
            this.editingUser = u;
            this.form = { fullname: u.fullname, email: u.email, password: '', role: u.role };
            this.isModalOpen = true;
        },

        async saveUser() {
            try {
                if (this.editingUser) {
                    await window.apiFetch(`/api/users/${this.editingUser.id}`, {
                        method: 'PUT',
                        body: JSON.stringify(this.form),
                    });
                    window.toast.success('Profil karyawan diperbarui');
                } else {
                    await window.apiFetch('/api/users', {
                        method: 'POST',
                        body: JSON.stringify(this.form),
                    });
                    window.toast.success('Karyawan berhasil ditambahkan');
                }
                this.isModalOpen = false;
                await this.fetchUsers();
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        async deleteUser(u) {
            if (!confirm(`Hapus karyawan "${u.fullname}"?`)) return;
            try {
                await window.apiFetch(`/api/users/${u.id}`, { method: 'DELETE' });
                window.toast.info('Karyawan dihapus');
                await this.fetchUsers();
            } catch (err) {
                window.toast.error(err.message);
            }
        }
    };
}
</script>
@endpush
