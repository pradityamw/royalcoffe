@extends('layouts.dashboard')

@section('title', 'Produk & Kategori - Te_NangCoffee')
@section('page-title', 'Produk & Kategori')

@section('content')
<div x-data="productsManager()" x-init="loadData()" class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-coffee-950">Manajemen Produk &amp; Kategori</h1>
            <p class="text-sm text-stone-500">Kelola daftar menu, stok, harga, dan kategori produk.</p>
        </div>
        <div class="flex items-center gap-2">
            <button @click="openCategoryModal(null)" class="px-4 py-2 bg-white border border-stone-200 hover:bg-stone-50 text-stone-700 rounded-xl font-bold text-xs shadow-sm cursor-pointer">
                + Tambah Kategori
            </button>
            <button @click="openProductModal(null)" class="px-4 py-2 bg-coffee-700 hover:bg-coffee-800 text-white rounded-xl font-bold text-xs shadow-sm cursor-pointer">
                + Tambah Produk
            </button>
        </div>
    </div>

    <!-- Tab Switcher: Tabel Produk / Tabel Kategori -->
    <div class="inline-flex bg-white border border-stone-200 p-1 rounded-2xl shadow-sm">
        <button @click="activeTab = 'products'"
                :class="activeTab === 'products' ? 'bg-coffee-700 text-white shadow-sm' : 'text-stone-600 hover:text-stone-900'"
                class="px-4 py-2 rounded-xl text-xs font-bold flex items-center gap-2 transition-all cursor-pointer">
            <span>Tabel Produk</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                  :class="activeTab === 'products' ? 'bg-white/20 text-white' : 'bg-coffee-100 text-coffee-800'"
                  x-text="filteredProducts.length"></span>
        </button>
        <button @click="activeTab = 'categories'"
                :class="activeTab === 'categories' ? 'bg-coffee-700 text-white shadow-sm' : 'text-stone-600 hover:text-stone-900'"
                class="px-4 py-2 rounded-xl text-xs font-bold flex items-center gap-2 transition-all cursor-pointer">
            <span>Tabel Kategori</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                  :class="activeTab === 'categories' ? 'bg-white/20 text-white' : 'bg-coffee-100 text-coffee-800'"
                  x-text="filteredCategories.length"></span>
        </button>
    </div>

    <!-- SECTION 1: TABEL PRODUK -->
    <section x-show="activeTab === 'products'" class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-coffee-950">
                Tabel Produk
                <span class="ml-1.5 text-xs font-semibold px-2.5 py-0.5 rounded-full bg-coffee-100 text-coffee-800" x-text="filteredProducts.length"></span>
            </h2>

            <div class="flex flex-wrap items-center gap-2.5">
                <input type="text" x-model="searchQuery" @input="prodPage = 1" placeholder="Cari nama produk atau barcode..."
                       class="w-full sm:w-64 px-3.5 py-2 bg-white border border-stone-200 rounded-xl text-xs focus:outline-none focus:border-coffee-700">

                <select x-model="selectedCategoryFilter" @change="prodPage = 1"
                        class="px-3.5 py-2 bg-white border border-stone-200 rounded-xl text-xs font-semibold text-stone-700 focus:outline-none focus:border-coffee-700">
                    <option value="all">Semua Kategori</option>
                    <template x-for="cat in categories" :key="cat.id">
                        <option :value="cat.id" x-text="cat.name"></option>
                    </template>
                </select>

                <select x-model.number="prodPerPage" @change="prodPage = 1"
                        class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs font-semibold text-stone-700">
                    <option value="10">10 / hal</option>
                    <option value="25">25 / hal</option>
                    <option value="50">50 / hal</option>
                </select>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200/70 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-stone-50 border-b border-stone-100 text-stone-500 uppercase">
                        <tr>
                            <th class="p-4">Produk</th>
                            <th class="p-4">Kategori</th>
                            <th class="p-4">Barcode</th>
                            <th class="p-4">Harga</th>
                            <th class="p-4">Stok</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <template x-for="p in paginatedProducts" :key="p.id">
                            <tr class="hover:bg-stone-50/70">
                                <td class="p-4 flex items-center gap-3">
                                    <template x-if="p.image_url">
                                        <img :src="p.image_url" class="w-10 h-10 rounded-lg object-cover bg-stone-100 flex-shrink-0" alt="">
                                    </template>
                                    <template x-if="!p.image_url">
                                        <div class="w-10 h-10 rounded-lg bg-coffee-100 text-coffee-800 flex items-center justify-center font-bold text-xs flex-shrink-0"
                                             x-text="p.name.substring(0, 2).toUpperCase()"></div>
                                    </template>
                                    <div>
                                        <p class="font-bold text-stone-900" x-text="p.name"></p>
                                        <p class="text-[11px] text-stone-400 truncate max-w-xs" x-text="p.description || '-'"></p>
                                    </div>
                                </td>
                                <td class="p-4 font-medium text-stone-600" x-text="getCategoryName(p.category_id)"></td>
                                <td class="p-4 font-mono text-stone-500" x-text="p.barcode || '-'"></td>
                                <td class="p-4 font-bold text-coffee-900" x-text="window.formatRupiah(p.price)"></td>
                                <td class="p-4 font-bold" :class="p.stock <= 10 ? 'text-rose-600' : 'text-stone-800'" x-text="p.stock"></td>
                                <td class="p-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                          :class="p.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500'"
                                          x-text="p.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                </td>
                                <td class="p-4 text-right space-x-2 whitespace-nowrap">
                                    <button @click="openProductModal(p)" class="px-3 py-1.5 bg-stone-100 hover:bg-stone-200 rounded-lg font-bold text-stone-700 cursor-pointer">Edit</button>
                                    <button @click="deleteProduct(p)" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 rounded-lg font-bold text-rose-600 cursor-pointer">Hapus</button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="paginatedProducts.length === 0">
                            <td colspan="7" class="p-8 text-center text-stone-400 font-semibold">Tidak ada produk yang cocok.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Product Pagination -->
            <div class="px-4 py-3 border-t border-stone-100 bg-stone-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <p class="text-stone-500">
                    Menampilkan
                    <strong x-text="filteredProducts.length === 0 ? 0 : ((prodPage - 1) * prodPerPage) + 1"></strong>
                    -
                    <strong x-text="Math.min(prodPage * prodPerPage, filteredProducts.length)"></strong>
                    dari <strong x-text="filteredProducts.length"></strong> produk
                </p>
                <div class="flex items-center gap-1.5">
                    <button @click="prodPage = Math.max(1, prodPage - 1)" :disabled="prodPage <= 1"
                            class="px-3 py-1.5 rounded-lg border border-stone-200 bg-white font-bold text-stone-700 disabled:opacity-40 cursor-pointer">
                        &laquo; Prev
                    </button>
                    <span class="px-3 py-1.5 font-semibold text-stone-600">
                        Hal <span x-text="prodPage"></span> / <span x-text="prodTotalPages"></span>
                    </span>
                    <button @click="prodPage = Math.min(prodTotalPages, prodPage + 1)" :disabled="prodPage >= prodTotalPages"
                            class="px-3 py-1.5 rounded-lg border border-stone-200 bg-white font-bold text-stone-700 disabled:opacity-40 cursor-pointer">
                        Next &raquo;
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: TABEL KATEGORI -->
    <section x-show="activeTab === 'categories'" x-cloak class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-coffee-950">
                Tabel Kategori
                <span class="ml-1.5 text-xs font-semibold px-2.5 py-0.5 rounded-full bg-coffee-100 text-coffee-800" x-text="filteredCategories.length"></span>
            </h2>

            <div class="flex flex-wrap items-center gap-2.5">
                <input type="text" x-model="catSearchQuery" @input="catPage = 1" placeholder="Cari nama kategori..."
                       class="w-full sm:w-64 px-3.5 py-2 bg-white border border-stone-200 rounded-xl text-xs focus:outline-none focus:border-coffee-700">

                <select x-model.number="catPerPage" @change="catPage = 1"
                        class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs font-semibold text-stone-700">
                    <option value="10">10 / hal</option>
                    <option value="25">25 / hal</option>
                    <option value="50">50 / hal</option>
                </select>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200/70 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-stone-50 border-b border-stone-100 text-stone-500 uppercase">
                        <tr>
                            <th class="p-4 w-16">No</th>
                            <th class="p-4">Nama Kategori</th>
                            <th class="p-4">Jumlah Produk</th>
                            <th class="p-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <template x-for="(cat, idx) in paginatedCategories" :key="cat.id">
                            <tr class="hover:bg-stone-50/70">
                                <td class="p-4 text-stone-400 font-semibold" x-text="((catPage - 1) * catPerPage) + idx + 1"></td>
                                <td class="p-4 font-bold text-stone-900" x-text="cat.name"></td>
                                <td class="p-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-stone-100 text-stone-700"
                                          x-text="countProductsInCategory(cat.id) + ' produk'"></span>
                                </td>
                                <td class="p-4 text-right space-x-2 whitespace-nowrap">
                                    <button @click="openCategoryModal(cat)" class="px-3 py-1.5 bg-stone-100 hover:bg-stone-200 rounded-lg font-bold text-stone-700 cursor-pointer">Edit</button>
                                    <button @click="deleteCategory(cat)" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 rounded-lg font-bold text-rose-600 cursor-pointer">Hapus</button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="paginatedCategories.length === 0">
                            <td colspan="4" class="p-8 text-center text-stone-400 font-semibold">Tidak ada kategori yang cocok.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Category Pagination -->
            <div class="px-4 py-3 border-t border-stone-100 bg-stone-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <p class="text-stone-500">
                    Menampilkan
                    <strong x-text="filteredCategories.length === 0 ? 0 : ((catPage - 1) * catPerPage) + 1"></strong>
                    -
                    <strong x-text="Math.min(catPage * catPerPage, filteredCategories.length)"></strong>
                    dari <strong x-text="filteredCategories.length"></strong> kategori
                </p>
                <div class="flex items-center gap-1.5">
                    <button @click="catPage = Math.max(1, catPage - 1)" :disabled="catPage <= 1"
                            class="px-3 py-1.5 rounded-lg border border-stone-200 bg-white font-bold text-stone-700 disabled:opacity-40 cursor-pointer">
                        &laquo; Prev
                    </button>
                    <span class="px-3 py-1.5 font-semibold text-stone-600">
                        Hal <span x-text="catPage"></span> / <span x-text="catTotalPages"></span>
                    </span>
                    <button @click="catPage = Math.min(catTotalPages, catPage + 1)" :disabled="catPage >= catTotalPages"
                            class="px-3 py-1.5 rounded-lg border border-stone-200 bg-white font-bold text-stone-700 disabled:opacity-40 cursor-pointer">
                        Next &raquo;
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- Category Modal -->
    <div x-show="isCategoryModalOpen" x-cloak class="fixed inset-0 z-50 bg-stone-900/50 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-xl space-y-4">
            <h3 class="font-bold text-coffee-950" x-text="editingCategory ? 'Edit Kategori' : 'Tambah Kategori'"></h3>
            <form @submit.prevent="saveCategory()" class="space-y-4">
                <input type="text" x-model="categoryName" required placeholder="Nama Kategori" class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm">
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 py-2.5 bg-coffee-700 text-white rounded-xl text-xs font-bold cursor-pointer">Simpan</button>
                    <button type="button" @click="isCategoryModalOpen = false" class="flex-1 py-2.5 bg-stone-100 text-stone-700 rounded-xl text-xs font-bold cursor-pointer">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Product Modal -->
    <div x-show="isProductModalOpen" x-cloak class="fixed inset-0 z-50 bg-stone-900/50 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
            <h3 class="font-bold text-coffee-950" x-text="editingProduct ? 'Edit Produk' : 'Tambah Produk'"></h3>
            <form @submit.prevent="saveProduct()" class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Nama Produk</label>
                        <input type="text" x-model="form.name" required class="w-full px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Barcode</label>
                        <input type="text" x-model="form.barcode" class="w-full px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Kategori</label>
                        <select x-model="form.category_id" class="w-full px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs">
                            <option value="">Tanpa Kategori</option>
                            <template x-for="cat in categories" :key="cat.id">
                                <option :value="cat.id" x-text="cat.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Harga (Rp)</label>
                        <input type="number" min="0" x-model="form.price" required class="w-full px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700 mb-1">Stok</label>
                        <input type="number" min="0" x-model="form.stock" required class="w-full px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Deskripsi</label>
                    <textarea x-model="form.description" rows="2" class="w-full px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">URL Gambar / Upload</label>
                    <div class="flex gap-2">
                        <input type="text" x-model="form.image_url" placeholder="https://..." class="flex-1 px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs">
                        <label class="px-3 py-2 bg-stone-100 hover:bg-stone-200 rounded-xl text-xs font-bold cursor-pointer">
                            Upload
                            <input type="file" accept="image/*" @change="uploadImage($event)" class="hidden">
                        </label>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold text-stone-700">
                    <input type="checkbox" x-model="form.is_active"> Produk Aktif Dijual
                </label>
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 py-2.5 bg-coffee-700 text-white rounded-xl text-xs font-bold cursor-pointer">Simpan Produk</button>
                    <button type="button" @click="isProductModalOpen = false" class="flex-1 py-2.5 bg-stone-100 text-stone-700 rounded-xl text-xs font-bold cursor-pointer">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function productsManager() {
    return {
        activeTab: 'products',
        products: [],
        categories: [],
        searchQuery: '',
        selectedCategoryFilter: 'all',
        prodPage: 1,
        prodPerPage: 10,

        catSearchQuery: '',
        catPage: 1,
        catPerPage: 10,

        isCategoryModalOpen: false,
        editingCategory: null,
        categoryName: '',
        isProductModalOpen: false,
        editingProduct: null,
        form: { name: '', barcode: '', category_id: '', price: '', stock: '', description: '', image_url: '', is_active: true },

        get filteredProducts() {
            const q = this.searchQuery.toLowerCase();
            return this.products.filter(p => {
                const matchCat = this.selectedCategoryFilter === 'all' || p.category_id === this.selectedCategoryFilter;
                const matchSearch = p.name.toLowerCase().includes(q) || (p.barcode || '').toLowerCase().includes(q);
                return matchCat && matchSearch;
            });
        },

        get prodTotalPages() {
            return Math.max(1, Math.ceil(this.filteredProducts.length / this.prodPerPage));
        },

        get paginatedProducts() {
            if (this.prodPage > this.prodTotalPages) this.prodPage = this.prodTotalPages;
            const start = (this.prodPage - 1) * this.prodPerPage;
            return this.filteredProducts.slice(start, start + this.prodPerPage);
        },

        get filteredCategories() {
            const q = this.catSearchQuery.toLowerCase();
            return this.categories.filter(c => c.name.toLowerCase().includes(q));
        },

        get catTotalPages() {
            return Math.max(1, Math.ceil(this.filteredCategories.length / this.catPerPage));
        },

        get paginatedCategories() {
            if (this.catPage > this.catTotalPages) this.catPage = this.catTotalPages;
            const start = (this.catPage - 1) * this.catPerPage;
            return this.filteredCategories.slice(start, start + this.catPerPage);
        },

        getCategoryName(catId) {
            return this.categories.find(c => c.id === catId)?.name || '-';
        },

        countProductsInCategory(catId) {
            return this.products.filter(p => p.category_id === catId).length;
        },

        async loadData() {
            try {
                const res = await window.apiFetch('/api/products');
                this.products = res.products || [];
                this.categories = res.categories || [];
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        openCategoryModal(cat) {
            this.editingCategory = cat;
            this.categoryName = cat ? cat.name : '';
            this.isCategoryModalOpen = true;
        },

        async saveCategory() {
            try {
                if (this.editingCategory) {
                    await window.apiFetch(`/api/categories/${this.editingCategory.id}`, {
                        method: 'PUT',
                        body: JSON.stringify({ name: this.categoryName }),
                    });
                    window.toast.success('Kategori diperbarui');
                } else {
                    await window.apiFetch('/api/categories', {
                        method: 'POST',
                        body: JSON.stringify({ name: this.categoryName }),
                    });
                    window.toast.success('Kategori ditambahkan');
                }
                this.isCategoryModalOpen = false;
                await this.loadData();
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        async deleteCategory(cat) {
            if (!confirm(`Hapus kategori "${cat.name}"?`)) return;
            try {
                await window.apiFetch(`/api/categories/${cat.id}`, { method: 'DELETE' });
                window.toast.info('Kategori dihapus');
                await this.loadData();
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        openProductModal(p) {
            this.editingProduct = p;
            if (p) {
                this.form = { ...p, category_id: p.category_id || '', barcode: p.barcode || '', description: p.description || '', image_url: p.image_url || '' };
            } else {
                this.form = { name: '', barcode: '', category_id: this.categories[0]?.id || '', price: '', stock: '100', description: '', image_url: '', is_active: true };
            }
            this.isProductModalOpen = true;
        },

        async uploadImage(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            const fd = new FormData();
            fd.append('image', file);
            try {
                const res = await window.apiFetch('/api/products/upload', { method: 'POST', body: fd });
                this.form.image_url = res.url;
                window.toast.success('Gambar berhasil diunggah!');
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        async saveProduct() {
            try {
                const payload = { ...this.form, category_id: this.form.category_id || null, barcode: this.form.barcode || null };
                if (this.editingProduct) {
                    await window.apiFetch(`/api/products/${this.editingProduct.id}`, {
                        method: 'PUT',
                        body: JSON.stringify(payload),
                    });
                    window.toast.success('Produk diperbarui');
                } else {
                    await window.apiFetch('/api/products', {
                        method: 'POST',
                        body: JSON.stringify(payload),
                    });
                    window.toast.success('Produk ditambahkan');
                }
                this.isProductModalOpen = false;
                await this.loadData();
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        async deleteProduct(p) {
            if (!confirm(`Hapus produk "${p.name}"?`)) return;
            try {
                await window.apiFetch(`/api/products/${p.id}`, { method: 'DELETE' });
                window.toast.info('Produk dihapus');
                await this.loadData();
            } catch (err) {
                window.toast.error(err.message);
            }
        }
    };
}
</script>
@endpush
