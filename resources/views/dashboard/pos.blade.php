@extends('layouts.dashboard')

@section('title', 'POS Kasir - Te_NangCoffee')
@section('page-title', 'Point of Sale (POS)')

@section('content')
@php
    $isOwner = auth()->user()->role === 'owner';
@endphp
<div x-data="posTerminal({ isOwner: {{ $isOwner ? 'true' : 'false' }} })" x-init="init()" class="flex flex-col gap-4 lg:h-[calc(100vh-8rem)]">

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

    <!-- Top Shift Cashflow & Reprint Bar -->
    <div class="bg-white rounded-2xl border border-stone-200 px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 flex-shrink-0 shadow-sm no-print">
        <div class="flex flex-wrap items-center gap-4 text-xs">
            <template x-if="currentShift">
                <div class="flex flex-wrap items-center gap-4">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="font-bold text-stone-700">Shift Aktif</span>
                    </div>
                    <div class="text-stone-500">
                        Kas Awal: <strong class="text-stone-900" x-text="window.formatRupiah(currentShift.opening_cash)"></strong>
                    </div>
                    <div class="text-stone-500">
                        Penjualan Cash: <strong class="text-emerald-700" x-text="window.formatRupiah(currentShift.cash_sales || 0)"></strong>
                    </div>
                    <div class="text-stone-500">
                        Kas di Mesin: <strong class="text-coffee-800" x-text="window.formatRupiah(currentShift.expected_cash || currentShift.opening_cash)"></strong>
                    </div>
                </div>
            </template>
            <template x-if="shiftLoaded && !currentShift">
                <div class="flex items-center gap-2 text-amber-700 font-semibold">
                    <span>Shift kasir belum dibuka</span>
                    <button @click="isOpenShiftModal = true" class="px-2.5 py-1 bg-coffee-700 text-white rounded-lg text-[11px] font-bold cursor-pointer">
                        Buka Shift
                    </button>
                </div>
            </template>
        </div>

        <div class="flex items-center gap-2">
            <button @click="openReprintModal()"
                    class="px-3.5 py-1.5 bg-stone-100 hover:bg-stone-200 text-stone-800 rounded-xl text-xs font-bold cursor-pointer transition-all">
                Cetak Struk Ulang
            </button>
            <button x-show="currentShift" @click="isCloseShiftModal = true"
                    class="px-3.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-bold cursor-pointer transition-all">
                Tutup Shift
            </button>
        </div>
    </div>

    <!-- Mobile Tab Switcher (Menu vs Keranjang) -->
    <div class="grid grid-cols-2 gap-2 bg-white p-1.5 rounded-2xl border border-stone-200 shadow-sm lg:hidden flex-shrink-0 no-print">
        <button type="button" @click="mobileTab = 'menu'"
                :class="mobileTab === 'menu' ? 'bg-coffee-700 text-white shadow-sm' : 'text-stone-600'"
                class="py-2.5 px-3 rounded-xl text-xs font-bold transition-all cursor-pointer">
            Pilih Menu
        </button>
        <button type="button" @click="mobileTab = 'cart'"
                :class="mobileTab === 'cart' ? 'bg-coffee-700 text-white shadow-sm' : 'text-stone-600'"
                class="py-2.5 px-3 rounded-xl text-xs font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5">
            <span>Keranjang &amp; Bayar</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                  :class="mobileTab === 'cart' ? 'bg-white/20 text-white' : 'bg-coffee-100 text-coffee-800'"
                  x-text="cartCount"></span>
        </button>
    </div>

    <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-5 lg:min-h-0 no-print">
        <!-- Left: Product Catalog -->
        <div :class="mobileTab === 'menu' ? 'flex' : 'hidden lg:flex'"
             class="lg:col-span-8 flex-col gap-4 lg:min-h-0 pb-24 lg:pb-0">
            <!-- Search Bar -->
            <div class="flex-shrink-0">
                <input type="text" x-model="searchQuery" placeholder="Cari menu..."
                       class="w-full px-4 py-2.5 bg-white border border-stone-200 rounded-xl text-sm focus:outline-none focus:border-coffee-700">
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
            <div class="lg:flex-1 lg:overflow-y-auto lg:pr-1 grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3 content-start">
                <template x-for="product in filteredProducts" :key="product.id">
                    <button type="button" @click="addToCart(product)" :disabled="product.stock <= 0"
                            class="min-w-0 bg-white rounded-2xl border border-stone-200/80 p-3 text-left hover:border-coffee-500 hover:shadow-md transition-all flex flex-col justify-between cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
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
        <div :class="mobileTab === 'cart' ? 'flex' : 'hidden lg:flex'"
             class="lg:col-span-4 bg-white rounded-2xl border border-stone-200 shadow-sm flex-col lg:min-h-0 lg:overflow-hidden mb-6 lg:mb-0">
            <div class="p-4 border-b border-stone-100 flex items-center justify-between">
                <h3 class="font-bold text-coffee-950 text-sm">Keranjang Kasir (<span x-text="cart.length"></span>)</h3>
                <button type="button" @click="openReprintModal()" class="text-xs font-bold text-coffee-700 hover:underline cursor-pointer">Riwayat &amp; Cetak Ulang</button>
            </div>

            <!-- Cart Items -->
            <div class="lg:flex-1 lg:overflow-y-auto p-4 space-y-3">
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
                    <select x-model="orderType" class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs font-semibold">
                        <option value="dine_in">Dine In</option>
                        <option value="take_away">Take Away</option>
                    </select>
                    <div>
                        <input type="text" x-model="customerName" required placeholder="Nama Pelanggan (Wajib) *"
                               :class="!customerName.trim() && cart.length > 0 ? 'border-amber-400 focus:border-rose-500' : 'border-stone-200 focus:border-coffee-700'"
                               class="w-full px-3 py-2 bg-white border rounded-xl text-xs focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <select x-model="paymentMethod" @change="if (paymentMethod !== 'cash') cashReceived = ''" class="px-3 py-2 bg-white border border-stone-200 rounded-xl text-xs font-semibold">
                        <option value="cash">Cash (Tunai)</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                    <div class="flex items-center gap-1.5 bg-white border border-stone-200 rounded-xl px-3 py-2">
                        <span class="text-[11px] text-stone-400 font-semibold whitespace-nowrap">Diskon %</span>
                        <input type="number" min="0" max="100" x-model.number="discountPercent" class="w-full min-w-0 text-xs font-bold focus:outline-none">
                    </div>
                </div>

                <!-- Cash Payment Input & Live Change -->
                <div x-show="paymentMethod === 'cash'" class="p-3 rounded-xl bg-white border border-stone-200 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-[11px] font-bold text-stone-600">Uang Cash Dibayar</label>
                        <div class="flex gap-1">
                            <button type="button" @click="cashReceived = Math.ceil(total)" :disabled="cart.length === 0"
                                    class="px-2 py-0.5 rounded bg-stone-100 hover:bg-coffee-100 text-[10px] font-bold text-stone-700 cursor-pointer disabled:opacity-40">
                                Uang Pas
                            </button>
                            <button type="button" @click="cashReceived = 50000"
                                    class="px-2 py-0.5 rounded bg-stone-100 hover:bg-coffee-100 text-[10px] font-bold text-stone-700 cursor-pointer">
                                50rb
                            </button>
                            <button type="button" @click="cashReceived = 100000"
                                    class="px-2 py-0.5 rounded bg-stone-100 hover:bg-coffee-100 text-[10px] font-bold text-stone-700 cursor-pointer">
                                100rb
                            </button>
                        </div>
                    </div>
                    <input type="number" min="0" step="500" x-model.number="cashReceived" placeholder="Masukkan nominal cash..."
                           class="w-full px-3 py-2 bg-stone-50 border border-stone-200 rounded-lg text-xs font-bold focus:outline-none focus:border-coffee-700">
                    <div x-show="cart.length > 0 && cashReceived !== '' && cashReceived !== null" class="flex justify-between items-center text-xs pt-1">
                        <span class="font-semibold" :class="cashChange >= 0 ? 'text-emerald-700' : 'text-rose-600'"
                              x-text="cashChange >= 0 ? 'Kembalian' : 'Kurang Bayar'"></span>
                        <span class="font-bold text-sm" :class="cashChange >= 0 ? 'text-emerald-700' : 'text-rose-600'"
                              x-text="window.formatRupiah(Math.abs(cashChange))"></span>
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
                    <div class="flex justify-between text-stone-500">
                        <span>Service (5%)</span>
                        <span x-text="window.formatRupiah(service)"></span>
                    </div>
                    <div class="flex justify-between text-sm font-bold text-coffee-950 pt-1 border-t border-stone-200">
                        <span>Total Bayar</span>
                        <span x-text="window.formatRupiah(total)"></span>
                    </div>
                </div>

                <button @click="handleCheckout()"
                        :disabled="submitting || cart.length === 0 || !customerName.trim() || (paymentMethod === 'cash' && (cashReceived === '' || cashReceived === null || Number(cashReceived) < total))"
                        class="w-full py-3 bg-coffee-700 hover:bg-coffee-800 disabled:opacity-50 disabled:cursor-not-allowed text-white rounded-xl font-bold text-xs shadow-md cursor-pointer transition-all">
                    <span x-text="submitting ? 'Memproses...' : (!customerName.trim() && cart.length > 0 ? 'Isi Nama Pelanggan Dahulu' : 'Bayar & Kirim ke Dapur')"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Sticky Cart Summary Bar -->
    <div x-show="mobileTab === 'menu' && cart.length > 0" x-cloak
         class="fixed bottom-4 inset-x-4 z-30 lg:hidden no-print">
        <button type="button" @click="mobileTab = 'cart'"
                class="w-full py-3.5 px-5 bg-coffee-800 hover:bg-coffee-900 text-white rounded-2xl shadow-xl flex items-center justify-between text-xs font-bold cursor-pointer">
            <span>Keranjang (<span x-text="cartCount"></span> item)</span>
            <span class="flex items-center gap-2">
                <span x-text="window.formatRupiah(total)"></span>
                <span>&rarr; Bayar</span>
            </span>
        </button>
    </div>

    <!-- Opening Cash Modal (Mandatory on Cashier Login) -->
    <div x-show="isOpenShiftModal" x-cloak class="fixed inset-0 z-50 bg-stone-900/60 backdrop-blur-sm flex items-center justify-center p-4 no-print">
        <div class="bg-white rounded-2xl max-w-md w-full max-h-[90vh] overflow-y-auto p-6 shadow-xl space-y-4">
            <div>
                <h3 class="text-lg font-bold text-coffee-950">Buka Shift Kasir</h3>
                <p class="text-xs text-stone-500 mt-1">Masukkan jumlah nominal uang tunai awal yang ada di dalam mesin kasir untuk tracking cashflow.</p>
            </div>
            <form @submit.prevent="openShift()" class="space-y-3">
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1.5">Nominal Kas Awal Mesin Kasir (Rp)</label>
                    <input type="number" min="0" step="1000" x-model.number="openingCashInput" required placeholder="Contoh: 500000"
                           class="w-full px-4 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm font-bold focus:outline-none focus:border-coffee-700">
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" @click="openingCashInput = 0" class="px-2.5 py-1 bg-stone-100 hover:bg-coffee-100 rounded-lg text-[11px] font-bold cursor-pointer">Rp 0</button>
                    <button type="button" @click="openingCashInput = 200000" class="px-2.5 py-1 bg-stone-100 hover:bg-coffee-100 rounded-lg text-[11px] font-bold cursor-pointer">Rp 200.000</button>
                    <button type="button" @click="openingCashInput = 500000" class="px-2.5 py-1 bg-stone-100 hover:bg-coffee-100 rounded-lg text-[11px] font-bold cursor-pointer">Rp 500.000</button>
                    <button type="button" @click="openingCashInput = 1000000" class="px-2.5 py-1 bg-stone-100 hover:bg-coffee-100 rounded-lg text-[11px] font-bold cursor-pointer">Rp 1.000.000</button>
                </div>
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">Catatan (Opsional)</label>
                    <input type="text" x-model="shiftNotesInput" placeholder="Shift Pagi / Kasir 1..."
                           class="w-full px-3.5 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs">
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="submit" :disabled="shiftSubmitting" class="flex-1 py-2.5 bg-coffee-700 hover:bg-coffee-800 text-white rounded-xl text-xs font-bold cursor-pointer">
                        <span x-text="shiftSubmitting ? 'Menyimpan...' : 'Mulai Shift Kasir'"></span>
                    </button>
                    <button x-show="isOwner" type="button" @click="isOpenShiftModal = false" class="px-4 py-2.5 bg-stone-100 text-stone-700 rounded-xl text-xs font-bold cursor-pointer">
                        Lewati
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Close Shift Modal -->
    <div x-show="isCloseShiftModal" x-cloak class="fixed inset-0 z-50 bg-stone-900/60 backdrop-blur-sm flex items-center justify-center p-4 no-print">
        <div class="bg-white rounded-2xl max-w-md w-full max-h-[90vh] overflow-y-auto p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-coffee-950">Tutup Shift Kasir</h3>
                <button @click="isCloseShiftModal = false" class="text-stone-400 hover:text-stone-700 font-bold cursor-pointer">&times;</button>
            </div>
            <template x-if="currentShift">
                <div class="bg-stone-50 p-4 rounded-xl text-xs space-y-1.5">
                    <div class="flex justify-between"><span>Kas Awal</span><strong x-text="window.formatRupiah(currentShift.opening_cash)"></strong></div>
                    <div class="flex justify-between"><span>Penjualan Cash</span><strong class="text-emerald-700" x-text="window.formatRupiah(currentShift.cash_sales || 0)"></strong></div>
                    <div class="flex justify-between"><span>Penjualan Non-Cash</span><strong x-text="window.formatRupiah(currentShift.non_cash_sales || 0)"></strong></div>
                    <div class="flex justify-between font-bold text-sm text-coffee-950 pt-2 border-t border-stone-200">
                        <span>Estimasi Uang Cash di Mesin</span>
                        <span x-text="window.formatRupiah(currentShift.expected_cash || currentShift.opening_cash)"></span>
                    </div>
                </div>
            </template>
            <form @submit.prevent="closeShift()" class="space-y-3">
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1.5">Nominal Uang Cash Aktual di Mesin (Rp)</label>
                    <input type="number" min="0" step="1000" x-model.number="closingCashInput" required placeholder="Hitung uang fisik di mesin kasir..."
                           class="w-full px-4 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm font-bold">
                </div>
                <div class="flex gap-2">
                    <button type="submit" :disabled="shiftSubmitting" class="flex-1 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold cursor-pointer">
                        Tutup Shift
                    </button>
                    <button type="button" @click="isCloseShiftModal = false" class="flex-1 py-2.5 bg-stone-100 text-stone-700 rounded-xl text-xs font-bold cursor-pointer">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Checkout Success Modal -->
    <div x-show="checkoutSuccessOrder" x-cloak class="fixed inset-0 z-50 bg-stone-900/50 backdrop-blur-sm flex items-center justify-center p-4 no-print">
        <div class="bg-white rounded-2xl max-w-md w-full max-h-[90vh] overflow-y-auto p-6 shadow-xl space-y-4">
            <div class="text-center">
                <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-3 font-bold text-xl">&#10003;</div>
                <h3 class="text-lg font-bold text-coffee-950" x-text="isReprint ? 'Preview Cetak Struk Ulang' : 'Transaksi Berhasil!'"></h3>
                <p class="text-xs text-stone-500" x-text="checkoutSuccessOrder?.invoice_number"></p>
            </div>
            <div class="bg-stone-50 p-4 rounded-xl text-xs space-y-1.5">
                <div class="flex justify-between"><span>Pelanggan</span><strong x-text="checkoutSuccessOrder?.customer_name"></strong></div>
                <div class="flex justify-between"><span>Tipe Pesanan</span><strong x-text="formatOrderType(checkoutSuccessOrder)"></strong></div>
                <div class="flex justify-between"><span>Metode Pembayaran</span><strong x-text="formatPaymentMethod(checkoutSuccessOrder?.payment_method)"></strong></div>
                <div class="flex justify-between text-sm font-bold text-coffee-900 pt-2 border-t border-stone-200">
                    <span>Total</span>
                    <span x-text="window.formatRupiah(checkoutSuccessOrder?.total)"></span>
                </div>
                <template x-if="checkoutSuccessOrder?.payment_method === 'cash' && checkoutSuccessOrder?.cash_received !== null">
                    <div class="space-y-1 pt-1 border-t border-dashed border-stone-300">
                        <div class="flex justify-between text-stone-600">
                            <span>Tunai Dibayar</span>
                            <span x-text="window.formatRupiah(checkoutSuccessOrder?.cash_received)"></span>
                        </div>
                        <div class="flex justify-between text-emerald-700 font-bold">
                            <span>Kembalian</span>
                            <span x-text="window.formatRupiah(checkoutSuccessOrder?.cash_change || 0)"></span>
                        </div>
                    </div>
                </template>
            </div>
            <div class="flex gap-2">
                <button @click="printReceipt()" class="flex-1 py-2.5 bg-coffee-700 text-white rounded-xl text-xs font-bold cursor-pointer">Cetak Struk</button>
                <button @click="checkoutSuccessOrder = null; isReprint = false" class="flex-1 py-2.5 bg-stone-100 text-stone-700 rounded-xl text-xs font-bold cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Interrupted Transaction Recovery Modal (System Crash / Mid-Transaction Recovery) -->
    <div x-show="interruptedOrder" x-cloak class="fixed inset-0 z-50 bg-stone-900/60 backdrop-blur-sm flex items-center justify-center p-4 no-print">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4 border-2 border-amber-300">
            <div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 uppercase">Pemulihan Transaksi Terputus</span>
                <h3 class="text-lg font-bold text-coffee-950 mt-2">Sistem Terputus Saat Transaksi</h3>
                <p class="text-xs text-stone-500 mt-1">
                    Transaksi <strong x-text="interruptedOrder?.invoice_number"></strong> (<span x-text="window.formatRupiah(interruptedOrder?.total)"></span>) sempat tercatat sebelum sistem terputus. Pilih apakah transaksi ini dilanjutkan atau di-rollback (batal &amp; kembalikan stok).
                </p>
            </div>
            <div class="flex gap-2">
                <button @click="rollbackInterruptedOrder()" class="flex-1 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold cursor-pointer">
                    Rollback Transaksi
                </button>
                <button @click="keepInterruptedOrder()" class="flex-1 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold cursor-pointer">
                    Tetap Simpan
                </button>
            </div>
        </div>
    </div>

    <!-- Reprint Receipt Modal (Cetak Struk Ulang) -->
    <div x-show="isReprintOpen" x-cloak class="fixed inset-0 z-50 bg-stone-900/50 backdrop-blur-sm flex items-center justify-center p-4 no-print">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl space-y-4 max-h-[85vh] flex flex-col">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-coffee-950 text-base">Cetak Struk Ulang</h3>
                    <p class="text-xs text-stone-500">Cari transaksi berdasarkan nomor invoice, nama pelanggan, atau tanggal.</p>
                </div>
                <button @click="isReprintOpen = false" class="text-stone-400 hover:text-stone-700 font-bold text-xl cursor-pointer">&times;</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <input type="text" x-model="reprintSearch" @input.debounce.300ms="searchTransactions()"
                       placeholder="Cari invoice / nama pelanggan..."
                       class="sm:col-span-2 px-3.5 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs focus:outline-none focus:border-coffee-700">
                <input type="date" x-model="reprintDate" @change="searchTransactions()"
                       class="px-3.5 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs focus:outline-none focus:border-coffee-700">
            </div>

            <div class="flex-1 overflow-y-auto space-y-2 pr-1">
                <template x-for="tx in reprintResults" :key="tx.id">
                    <div class="p-3.5 rounded-xl bg-stone-50 border border-stone-100 flex items-center justify-between gap-3 text-xs">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <p class="font-bold text-coffee-900" x-text="tx.invoice_number"></p>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-coffee-100 text-coffee-800" x-text="formatOrderType(tx)"></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-stone-200 text-stone-700 uppercase" x-text="tx.payment_method"></span>
                            </div>
                            <p class="text-stone-600 mt-0.5" x-text="tx.customer_name + ' • ' + formatDateTime(tx.created_at)"></p>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <p class="font-bold text-stone-900 mr-1" x-text="window.formatRupiah(tx.total)"></p>
                            <button @click="triggerReprint(tx)"
                                    class="px-3 py-1.5 bg-coffee-700 hover:bg-coffee-800 text-white rounded-lg text-[11px] font-bold cursor-pointer">
                                Cetak Ulang
                            </button>
                            <button x-show="tx.order_status !== 'cancelled'" @click="rollbackOrder(tx)"
                                    class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-bold cursor-pointer">
                                Rollback
                            </button>
                        </div>
                    </div>
                </template>
                <div x-show="reprintResults.length === 0" class="text-center py-10 text-xs text-stone-400">
                    Tidak ada transaksi ditemukan.
                </div>
            </div>
        </div>
    </div>

    <!-- Thermal Receipt -->
    <div id="thermal-receipt" class="print-only" x-show="checkoutSuccessOrder">
        <div class="text-center border-b border-dashed border-black pb-1.5 mb-1.5">
            <h2 class="font-bold text-base tracking-tight">Te_NangCoffee</h2>
            <p class="text-[11px] font-semibold">Coffee Shop &amp; Eatery</p>
            <p x-show="isReprint" class="text-[11px] font-bold mt-0.5">[SALINAN / CETAK ULANG]</p>
        </div>
        <template x-if="checkoutSuccessOrder">
            <div class="text-xs font-medium space-y-0.5 leading-snug">
                <p>Invoice: <span class="font-bold" x-text="checkoutSuccessOrder.invoice_number"></span></p>
                <p>Tanggal: <span x-text="formatDateTime(checkoutSuccessOrder.created_at)"></span></p>
                <p>Pelanggan: <span class="font-bold" x-text="checkoutSuccessOrder.customer_name"></span></p>
                <p>Tipe: <span x-text="formatOrderType(checkoutSuccessOrder)"></span></p>
                <p>Pembayaran: <strong x-text="formatPaymentMethod(checkoutSuccessOrder.payment_method)"></strong></p>
                <hr class="border-t border-dashed border-black my-1.5">
                <template x-for="item in (checkoutSuccessOrder.order_items || [])" :key="item.id">
                    <div class="flex justify-between gap-2">
                        <span class="min-w-0 break-words" x-text="item.qty + 'x ' + (item.product ? item.product.name : 'Item')"></span>
                        <span class="font-semibold whitespace-nowrap flex-shrink-0" x-text="window.formatRupiah(item.subtotal)"></span>
                    </div>
                </template>
                <hr class="border-t border-dashed border-black my-1.5">
                <div class="flex justify-between gap-2"><span>Subtotal</span><span class="whitespace-nowrap" x-text="window.formatRupiah(checkoutSuccessOrder.subtotal)"></span></div>
                <div class="flex justify-between gap-2"><span>Pajak (10%)</span><span class="whitespace-nowrap" x-text="window.formatRupiah(checkoutSuccessOrder.tax)"></span></div>
                <div class="flex justify-between gap-2"><span>Service (5%)</span><span class="whitespace-nowrap" x-text="window.formatRupiah(checkoutSuccessOrder.service || 0)"></span></div>
                <div class="flex justify-between gap-2 text-sm font-bold pt-1"><span>TOTAL</span><span class="whitespace-nowrap" x-text="window.formatRupiah(checkoutSuccessOrder.total)"></span></div>
                <template x-if="checkoutSuccessOrder.payment_method === 'cash' && checkoutSuccessOrder.cash_received !== null">
                    <div class="space-y-0.5 pt-1 border-t border-dashed border-black">
                        <div class="flex justify-between gap-2"><span>Tunai</span><span class="whitespace-nowrap" x-text="window.formatRupiah(checkoutSuccessOrder.cash_received)"></span></div>
                        <div class="flex justify-between gap-2 font-bold"><span>Kembalian</span><span class="whitespace-nowrap" x-text="window.formatRupiah(checkoutSuccessOrder.cash_change || 0)"></span></div>
                    </div>
                </template>
                <p class="text-center mt-3 text-[11px] font-semibold">Terima kasih atas kunjungan Anda!</p>
            </div>
        </template>
    </div>
</div>
@endsection

@push('scripts')
<script>
function posTerminal(config = {}) {
    return {
        isOwner: Boolean(config.isOwner),
        products: [],
        categories: [],
        tables: [],
        sessionTransactions: [],
        selectedCategoryId: 'all',
        searchQuery: '',
        barcodeQuery: '',
        cart: [],
        orderType: 'dine_in',
        customerName: '',
        discountPercent: 0,
        paymentMethod: 'cash',
        cashReceived: '',
        submitting: false,
        checkoutSuccessOrder: null,
        isReprint: false,

        // Shift / Cashflow
        currentShift: null,
        shiftLoaded: false,
        isOpenShiftModal: false,
        isCloseShiftModal: false,
        openingCashInput: '',
        closingCashInput: '',
        shiftNotesInput: '',
        shiftSubmitting: false,

        // Reprint modal
        isReprintOpen: false,
        reprintSearch: '',
        reprintDate: '',
        reprintResults: [],
        interruptedOrder: null,
        mobileTab: 'menu',

        get cartCount() {
            return this.cart.reduce((s, i) => s + i.qty, 0);
        },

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
            return (this.subtotal - disc) * 0.10;
        },

        get service() {
            const disc = this.subtotal * ((this.discountPercent || 0) / 100);
            return (this.subtotal - disc) * 0.05;
        },

        get total() {
            const disc = this.subtotal * ((this.discountPercent || 0) / 100);
            return (this.subtotal - disc) + this.tax + this.service;
        },

        get cashChange() {
            const paid = Number(this.cashReceived || 0);
            return paid - this.total;
        },

        formatOrderType(order) {
            if (!order) return '-';
            if (order.table && order.table.table_number) return order.table.table_number;
            return order.order_type === 'dine_in' ? 'Dine In' : 'Take Away';
        },

        formatPaymentMethod(method) {
            if (!method) return '-';
            const map = {
                cash: 'Cash (Tunai)',
                qris: 'QRIS',
                transfer: 'Transfer Bank',
            };
            return map[method] || method.toUpperCase();
        },

        formatDateTime(iso) {
            if (!iso) return '-';
            return new Date(iso).toLocaleString('id-ID', {
                day: '2-digit', month: '2-digit', year: 'numeric',
                hour: '2-digit', minute: '2-digit',
            });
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
            await Promise.all([this.loadData(), this.loadCurrentShift(), this.checkInterruptedTransaction()]);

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

        async loadCurrentShift() {
            try {
                const res = await window.apiFetch('/api/shifts/current');
                this.currentShift = res.shift || null;
                this.shiftLoaded = true;
                if (!this.currentShift && !this.isOwner) {
                    this.isOpenShiftModal = true;
                }
            } catch (err) {
                this.shiftLoaded = true;
                window.toast.error(err.message);
            }
        },

        async openShift() {
            if (this.openingCashInput === '' || this.openingCashInput === null || Number(this.openingCashInput) < 0) {
                window.toast.error('Masukkan nominal kas awal mesin kasir yang valid');
                return;
            }
            this.shiftSubmitting = true;
            try {
                const res = await window.apiFetch('/api/shifts/open', {
                    method: 'POST',
                    body: JSON.stringify({
                        opening_cash: Number(this.openingCashInput),
                        notes: this.shiftNotesInput || null,
                    }),
                });
                this.currentShift = res.shift;
                this.isOpenShiftModal = false;
                this.openingCashInput = '';
                this.shiftNotesInput = '';
                window.toast.success('Shift kasir dibuka. Cashflow siap dicatat!');
            } catch (err) {
                window.toast.error(err.message);
            } finally {
                this.shiftSubmitting = false;
            }
        },

        async closeShift() {
            if (this.closingCashInput === '' || this.closingCashInput === null || Number(this.closingCashInput) < 0) {
                window.toast.error('Masukkan nominal kas akhir yang valid');
                return;
            }
            this.shiftSubmitting = true;
            try {
                await window.apiFetch('/api/shifts/close', {
                    method: 'POST',
                    body: JSON.stringify({
                        closing_cash: Number(this.closingCashInput),
                    }),
                });
                this.currentShift = null;
                this.isCloseShiftModal = false;
                this.closingCashInput = '';
                window.toast.success('Shift kasir berhasil ditutup');
                if (!this.isOwner) {
                    this.isOpenShiftModal = true;
                }
            } catch (err) {
                window.toast.error(err.message);
            } finally {
                this.shiftSubmitting = false;
            }
        },

        async loadData() {
            try {
                const [prodRes, tablesRes, ordersRes] = await Promise.all([
                    window.apiFetch('/api/products?active_only=1'),
                    window.apiFetch('/api/tables'),
                    window.apiFetch('/api/orders?payment_status=paid&limit=20'),
                ]);
                this.products = prodRes.products || [];
                this.categories = prodRes.categories || [];
                this.tables = tablesRes || [];
                this.sessionTransactions = ordersRes || [];
                this.reprintResults = this.sessionTransactions;
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        async openReprintModal() {
            this.isReprintOpen = true;
            await this.searchTransactions();
        },

        async searchTransactions() {
            try {
                const params = new URLSearchParams({
                    payment_status: 'paid',
                    limit: '50',
                });
                if (this.reprintSearch.trim()) {
                    params.set('search', this.reprintSearch.trim());
                }
                if (this.reprintDate) {
                    params.set('date', this.reprintDate);
                }
                this.reprintResults = await window.apiFetch('/api/orders?' + params.toString());
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        triggerReprint(tx) {
            this.isReprint = true;
            this.checkoutSuccessOrder = tx;
            this.isReprintOpen = false;
            this.$nextTick(() => {
                window.print();
            });
        },

        printReceipt() {
            this.$nextTick(() => {
                window.print();
            });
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

        async checkInterruptedTransaction() {
            const raw = localStorage.getItem('pos_inflight_tx');
            if (!raw) return;
            try {
                const pending = JSON.parse(raw);
                if (!pending?.idempotency_key) {
                    localStorage.removeItem('pos_inflight_tx');
                    return;
                }
                const res = await fetch(`/api/orders/by-idempotency/${encodeURIComponent(pending.idempotency_key)}`, {
                    headers: { 'Accept': 'application/json' },
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.found && data.order && data.order.order_status !== 'cancelled') {
                        this.interruptedOrder = data.order;
                        return;
                    }
                }
                localStorage.removeItem('pos_inflight_tx');
                window.toast.info('Transaksi yang terputus sebelumnya tidak masuk ke sistem (otomatis di-rollback).');
            } catch (e) {
                localStorage.removeItem('pos_inflight_tx');
            }
        },

        async rollbackInterruptedOrder() {
            if (!this.interruptedOrder) return;
            await this.rollbackOrder(this.interruptedOrder, true);
            localStorage.removeItem('pos_inflight_tx');
            this.interruptedOrder = null;
        },

        keepInterruptedOrder() {
            localStorage.removeItem('pos_inflight_tx');
            this.checkoutSuccessOrder = this.interruptedOrder;
            this.interruptedOrder = null;
            window.toast.success('Transaksi tetap disimpan');
        },

        async rollbackOrder(order, skipConfirm = false) {
            if (!order) return;
            if (!skipConfirm && !confirm(`Rollback transaksi ${order.invoice_number}? Stok produk akan dikembalikan dan transaksi dihapus dari cashflow.`)) {
                return;
            }
            try {
                const rolledBack = await window.apiFetch(`/api/orders/${order.id}/rollback`, {
                    method: 'POST',
                    body: JSON.stringify({ reason: 'Rollback oleh kasir/owner' }),
                });

                // Restore local product stocks
                (rolledBack.order_items || order.order_items || []).forEach(item => {
                    const p = this.products.find(x => x.id === item.product_id);
                    if (p) p.stock += Number(item.qty);
                });

                this.sessionTransactions = this.sessionTransactions.filter(t => t.id !== order.id);
                this.reprintResults = this.reprintResults.filter(t => t.id !== order.id);
                if (this.checkoutSuccessOrder && this.checkoutSuccessOrder.id === order.id) {
                    this.checkoutSuccessOrder = null;
                }

                await this.loadCurrentShift();
                window.toast.success(`Transaksi ${order.invoice_number} berhasil di-rollback & stok dikembalikan!`);
            } catch (err) {
                window.toast.error(err.message);
            }
        },

        async handleCheckout() {
            if (this.cart.length === 0) return;
            if (!this.customerName.trim()) {
                window.toast.error('Nama pelanggan wajib diisi sebelum checkout!');
                return;
            }
            if (this.paymentMethod === 'cash') {
                if (this.cashReceived === '' || this.cashReceived === null || Number(this.cashReceived) < this.total) {
                    window.toast.error('Nominal uang cash yang dibayarkan kurang dari total tagihan!');
                    return;
                }
            }

            const idempotencyKey = (crypto.randomUUID ? crypto.randomUUID() : Date.now() + '-' + Math.random());
            localStorage.setItem('pos_inflight_tx', JSON.stringify({
                idempotency_key: idempotencyKey,
                started_at: Date.now(),
            }));

            this.submitting = true;
            try {
                const payload = {
                    idempotency_key: idempotencyKey,
                    order_type: this.orderType,
                    customer_name: this.customerName.trim(),
                    payment_method: this.paymentMethod,
                    discount_percent: this.discountPercent || 0,
                    source: 'pos',
                    items: this.cart.map(i => ({
                        product_id: i.product.id,
                        qty: i.qty,
                        notes: i.notes || null,
                    })),
                };

                if (this.paymentMethod === 'cash') {
                    payload.cash_received = Number(this.cashReceived);
                }

                const order = await window.apiFetch('/api/orders', {
                    method: 'POST',
                    body: JSON.stringify(payload),
                });

                localStorage.removeItem('pos_inflight_tx');

                // Update local stocks
                this.cart.forEach(c => {
                    const p = this.products.find(x => x.id === c.product.id);
                    if (p) p.stock = Math.max(0, p.stock - c.qty);
                });

                this.isReprint = false;
                this.checkoutSuccessOrder = order;
                this.sessionTransactions.unshift(order);
                this.cart = [];
                this.orderType = 'dine_in';
                this.customerName = '';
                this.discountPercent = 0;
                this.cashReceived = '';
                this.mobileTab = 'menu';

                // Refresh shift cashflow summary
                await this.loadCurrentShift();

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
