<!DOCTYPE html>
<html lang="id" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Te_NangCoffee - Coffee Shop POS & Management System')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex flex-col bg-background text-foreground font-sans">
    @yield('body')

    <!-- Global Toast Container -->
    <div
        x-data="{
            toasts: [],
            add(detail) {
                const id = Date.now() + Math.random();
                this.toasts.push({ id, message: detail.message, type: detail.type || 'info' });
                setTimeout(() => {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                }, 4000);
            }
        }"
        @app-toast.window="add($event.detail)"
        class="fixed bottom-4 right-4 z-[9999] flex flex-col gap-2 max-w-sm w-full pointer-events-none no-print"
    >
        <template x-for="t in toasts" :key="t.id">
            <div
                x-transition
                class="pointer-events-auto px-4 py-3 rounded-xl shadow-lg border text-xs font-semibold flex items-center justify-between gap-3"
                :class="{
                    'bg-emerald-600 text-white border-emerald-500': t.type === 'success',
                    'bg-rose-600 text-white border-rose-500': t.type === 'error',
                    'bg-coffee-800 text-white border-coffee-700': t.type === 'info'
                }"
            >
                <span x-text="t.message"></span>
                <button @click="toasts = toasts.filter(x => x.id !== t.id)" class="opacity-75 hover:opacity-100 cursor-pointer">&times;</button>
            </div>
        </template>
    </div>

    @if(session('success'))
        <script>document.addEventListener('DOMContentLoaded', () => window.toast?.success({{ \Illuminate\Support\Js::from(session('success')) }}));</script>
    @endif
    @if(session('error'))
        <script>document.addEventListener('DOMContentLoaded', () => window.toast?.error({{ \Illuminate\Support\Js::from(session('error')) }}));</script>
    @endif

    @stack('scripts')
</body>
</html>
