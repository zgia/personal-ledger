<!DOCTYPE html>
<html lang="zh-CN" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#FAF9F6">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('logo.png') }}">
        <title inertia>{{ config('app.name', 'Personal Ledger') }}</title>
        <script>
            (() => {
                const stored = localStorage.getItem('ledger-theme');
                const dark = stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.classList.toggle('dark', dark);
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
    </head>
    <body class="min-h-full bg-[#FAF9F6] font-sans text-[#30352F] antialiased transition-colors duration-200 dark:bg-[#1E211E] dark:text-[#EEEDE7]">
        @inertia
    </body>
</html>
