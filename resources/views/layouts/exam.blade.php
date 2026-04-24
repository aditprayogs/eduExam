<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ujian') — EduExam</title>

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Vite --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Alpine.js --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>

    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }

        /* Cegah text selection di halaman ujian */
        .no-select {
            -webkit-user-select: none;
            -moz-user-select: none;
            user-select: none;
        }
    </style>

    @stack('head')
</head>
<body class="h-full bg-slate-50 no-select">

{{-- ── Header Ujian ─────────────────────────────────────── --}}
<header class="fixed top-0 left-0 right-0 z-40 h-14 bg-slate-900 border-b border-slate-700 flex items-center justify-between px-4 md:px-6">

    {{-- Logo / Nama Ujian --}}
    <div class="flex items-center gap-2">
        <div class="w-7 h-7 rounded-md bg-indigo-500 flex items-center justify-center">
            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </div>
        <span class="text-white font-semibold text-sm md:text-base">
            @yield('exam-name', 'EduExam')
        </span>
    </div>

    {{-- Slot tengah (timer + progress) --}}
    <div class="flex items-center gap-4">
        @yield('exam-header-center')
    </div>

    {{-- Slot kanan --}}
    <div class="flex items-center gap-3">
        @yield('exam-header-right')
    </div>
</header>

{{-- ── Main Content ─────────────────────────────────────── --}}
<main class="pt-14 min-h-full">
    @yield('content')
</main>

@stack('scripts')
</body>
</html>
