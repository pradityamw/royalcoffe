@extends('layouts.app')

@section('title', 'Login - Royall Coffe')

@section('body')
<div class="min-h-screen flex items-center justify-center bg-coffee-50 p-4 sm:p-6 md:p-8 relative overflow-hidden">
    <div class="absolute top-0 left-0 w-96 h-96 bg-coffee-100 rounded-full blur-3xl -translate-x-1/2 -translate-y-1/2 opacity-70"></div>
    <div class="absolute bottom-0 right-0 w-96 h-96 bg-coffee-200/50 rounded-full blur-3xl translate-x-1/2 translate-y-1/2 opacity-70"></div>

    <div class="w-full max-w-md bg-white border border-coffee-200/50 rounded-2xl shadow-xl overflow-hidden z-10">
        <div class="p-8" x-data="{ email: '{{ old('email') }}', password: '' }">
            <div class="flex flex-col items-center text-center mb-8">
                <div class="w-12 h-12 rounded-xl bg-coffee-700 flex items-center justify-center text-white mb-3 shadow-md shadow-coffee-700/20">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 8h1a4 4 0 010 8h-1M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8zM6 1v3M10 1v3M14 1v3"/>
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-coffee-950">Royall Coffe</h1>
                <p class="text-sm text-stone-500 mt-1">Coffee Shop POS & Management System</p>
            </div>

            @if($errors->any())
                <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-2">Alamat Email</label>
                    <input type="email" name="email" x-model="email" required placeholder="name@coffeeshop.com"
                           class="w-full px-4 py-2.5 bg-stone-50 border border-stone-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-coffee-500/20 focus:border-coffee-700 transition-all text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-2">Password</label>
                    <input type="password" name="password" x-model="password" required placeholder="••••••••"
                           class="w-full px-4 py-2.5 bg-stone-50 border border-stone-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-coffee-500/20 focus:border-coffee-700 transition-all text-sm">
                </div>

                <button type="submit"
                        class="w-full flex items-center justify-center gap-2 py-3 px-4 bg-coffee-700 hover:bg-coffee-800 text-white rounded-xl font-medium text-sm transition-all shadow-md shadow-coffee-700/10 cursor-pointer">
                    Masuk ke Sistem
                </button>
            </form>

            <!-- Quick Demo Fill -->
            <div class="mt-6 pt-5 border-t border-stone-100">
                <p class="text-[11px] font-semibold text-stone-400 uppercase tracking-wider text-center mb-2.5">Akun Demo Cepat (Password: password123)</p>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="email='owner@coffeeshop.com'; password='password123'"
                            class="px-2.5 py-1.5 text-xs font-semibold rounded-lg bg-stone-100 hover:bg-coffee-100 text-stone-700 cursor-pointer">Owner</button>
                    <button type="button" @click="email='kasir@coffeeshop.com'; password='password123'"
                            class="px-2.5 py-1.5 text-xs font-semibold rounded-lg bg-stone-100 hover:bg-coffee-100 text-stone-700 cursor-pointer">Kasir</button>
                    <button type="button" @click="email='dapur@coffeeshop.com'; password='password123'"
                            class="px-2.5 py-1.5 text-xs font-semibold rounded-lg bg-stone-100 hover:bg-coffee-100 text-stone-700 cursor-pointer">Dapur (KDS)</button>
                    <button type="button" @click="email='pelayan@coffeeshop.com'; password='password123'"
                            class="px-2.5 py-1.5 text-xs font-semibold rounded-lg bg-stone-100 hover:bg-coffee-100 text-stone-700 cursor-pointer">Pelayan</button>
                </div>
            </div>
        </div>

        <div class="px-8 py-4 bg-stone-50 border-t border-stone-100 text-center">
            <p class="text-xs text-stone-400">
                Akses sistem POS & Manajemen Royall Coffe (Laravel + Reverb Realtime).
            </p>
        </div>
    </div>
</div>
@endsection
