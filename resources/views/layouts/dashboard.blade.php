@extends('layouts.app')

@section('body')
@php
    $user = auth()->user();
    $roleLabel = match($user->role) {
        'owner' => 'Owner (Admin)',
        'cashier' => 'Kasir',
        'kitchen' => 'Dapur (Kitchen)',
        'waiter' => 'Pelayan',
        default => $user->role,
    };

    $navItems = [
        ['name' => 'Dashboard', 'route' => 'dashboard', 'roles' => ['owner'], 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ['name' => 'POS (Cashier)', 'route' => 'dashboard.pos', 'roles' => ['owner', 'cashier'], 'icon' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z'],
        ['name' => 'Kitchen Display', 'route' => 'dashboard.kds', 'roles' => ['owner', 'cashier', 'kitchen'], 'icon' => 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4'],
        ['name' => 'Dashboard Pelayan', 'route' => 'dashboard.waiter', 'roles' => ['owner', 'waiter'], 'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
        ['name' => 'Kelola Meja & QR', 'route' => 'dashboard.tables', 'roles' => ['owner'], 'icon' => 'M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z'],
        ['name' => 'Produk & Kategori', 'route' => 'dashboard.products', 'roles' => ['owner'], 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
        ['name' => 'Laporan Keuangan', 'route' => 'dashboard.reports', 'roles' => ['owner'], 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        ['name' => 'User Management', 'route' => 'dashboard.users', 'roles' => ['owner'], 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
    ];
@endphp

<div x-data="{ sidebarOpen: false, reverbConnected: false }"
     x-init="
        if (window.Echo && window.Echo.connector && window.Echo.connector.pusher) {
            const conn = window.Echo.connector.pusher.connection;
            reverbConnected = conn.state === 'connected';
            conn.bind('state_change', (states) => {
                reverbConnected = states.current === 'connected';
            });
        }
     "
     class="min-h-screen flex bg-stone-50">

    <!-- Mobile Overlay -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-stone-900/40 backdrop-blur-sm lg:hidden no-print"></div>

    <!-- Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 flex flex-col w-64 bg-white border-r border-stone-200/60 transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static no-print">
        <div class="flex items-center gap-2.5 px-6 h-16 border-b border-stone-100 flex-shrink-0">
            <div class="w-9 h-9 rounded-lg bg-coffee-700 flex items-center justify-center text-white shadow-sm">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 8h1a4 4 0 010 8h-1M2 8h16v9a4 4 0 01-4 4H6a4 4 0 01-4-4V8zM6 1v3M10 1v3M14 1v3"/>
                </svg>
            </div>
            <div>
                <h1 class="font-bold text-coffee-950 text-sm leading-none">Royall Coffe</h1>
                <p class="text-[10px] text-stone-400 mt-0.5">Laravel + Reverb</p>
            </div>
            <button class="lg:hidden ml-auto text-stone-400 hover:text-stone-700" @click="sidebarOpen = false">&times;</button>
        </div>

        <nav class="flex-1 px-4 py-4 space-y-1 overflow-y-auto">
            @foreach($navItems as $item)
                @if(in_array($user->role, $item['roles']))
                    @php $isActive = request()->routeIs($item['route']); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition-all-custom {{ $isActive ? 'bg-coffee-700 text-white shadow-sm' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-950' }}">
                        <svg class="w-4 h-4 flex-shrink-0 {{ $isActive ? 'text-white' : 'text-stone-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                        </svg>
                        {{ $item['name'] }}
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="p-4 border-t border-stone-100 flex-shrink-0 bg-stone-50/50">
            <div class="flex items-center gap-3 mb-3 px-2">
                <div class="w-8 h-8 rounded-full bg-coffee-100 flex items-center justify-center text-coffee-700 flex-shrink-0 font-bold text-xs">
                    {{ strtoupper(substr($user->fullname, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-stone-900 truncate">{{ $user->fullname }}</p>
                    <p class="text-[10px] text-stone-500 font-medium truncate">{{ $roleLabel }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center justify-center gap-2 py-2 px-3 bg-white border border-stone-200 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 text-stone-700 rounded-xl font-medium text-xs transition-all-custom shadow-sm cursor-pointer">
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-16 bg-white border-b border-stone-200/60 flex items-center justify-between px-4 sm:px-6 flex-shrink-0 z-30 no-print">
            <div class="flex items-center gap-3">
                <button class="lg:hidden text-stone-500 hover:text-stone-800 p-1 rounded-lg hover:bg-stone-100" @click="sidebarOpen = true">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div class="hidden sm:block">
                    <h2 class="text-sm font-semibold text-stone-500">@yield('page-title', 'Dashboard')</h2>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border"
                      :class="reverbConnected ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200'">
                    <span class="w-2 h-2 rounded-full" :class="reverbConnected ? 'bg-emerald-500 animate-pulse' : 'bg-amber-500'"></span>
                    <span x-text="reverbConnected ? 'Reverb Live' : 'Connecting...'"></span>
                </span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-coffee-100 text-coffee-800">
                    {{ $roleLabel }}
                </span>
                <div class="h-4 w-px bg-stone-200 hidden sm:block"></div>
                <span class="text-xs text-stone-500 font-medium hidden sm:block">{{ $user->email }}</span>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-4 sm:p-6 md:p-8">
            @yield('content')
        </main>
    </div>
</div>
@endsection
