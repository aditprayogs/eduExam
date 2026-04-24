@extends('layouts.exam')

@section('title', 'Masuk Ujian')
@section('exam-name', 'EduExam')

@section('content')
<div class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-br from-slate-50 to-indigo-50">

    <div class="w-full max-w-md">

        {{-- Header --}}
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-indigo-600 shadow-lg shadow-indigo-200 mb-4">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Masuk Ujian</h1>
            <p class="text-slate-500 text-sm mt-1">Masukkan data diri dan kode akses yang diberikan pengawas</p>
        </div>

        {{-- Card --}}
        <div class="bg-white rounded-2xl shadow-xl border border-slate-100 p-8">

            {{-- Error --}}
            @if($errors->any())
                <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm space-y-1">
                    @foreach($errors->all() as $error)
                        <p class="flex items-start gap-2">
                            <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            {{ $error }}
                        </p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('exam.verify') }}" class="space-y-5">
                @csrf

                {{-- Nama --}}
                <div>
                    <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Nama Lengkap <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           autocomplete="off"
                           placeholder="Tulis nama lengkap Anda"
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 text-slate-900 placeholder-slate-400
                                  focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all
                                  @error('name') border-red-400 bg-red-50 @enderror">
                    @error('name')
                        <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Email --}}
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Email <span class="text-red-500">*</span>
                    </label>
                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           autocomplete="off"
                           placeholder="nama@email.com"
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 text-slate-900 placeholder-slate-400
                                  focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all
                                  @error('email') border-red-400 bg-red-50 @enderror">
                    @error('email')
                        <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Passcode --}}
                <div>
                    <label for="passcode" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Kode Akses <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="passcode"
                           name="passcode"
                           value="{{ old('passcode') }}"
                           required
                           autocomplete="off"
                           maxlength="9"
                           placeholder="XXXX-XXXX"
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 text-slate-900 placeholder-slate-400
                                  focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all
                                  font-mono text-center text-lg tracking-widest uppercase
                                  @error('passcode') border-red-400 bg-red-50 @enderror">
                    @error('passcode')
                        <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                    <p class="mt-1.5 text-xs text-slate-400">Format: 4 karakter, tanda hubung, 4 karakter (contoh: ABCD-1234)</p>
                </div>

                <button type="submit"
                        id="btn-enter-exam"
                        class="w-full py-3.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm
                               transition-all duration-150 shadow-lg shadow-indigo-200 hover:shadow-indigo-300
                               focus:outline-none focus:ring-2 focus:ring-indigo-500 active:scale-[0.99]">
                    Masuk & Mulai Ujian
                </button>
            </form>
        </div>

        {{-- Info --}}
        <div class="mt-6 p-4 rounded-xl bg-amber-50 border border-amber-200">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="text-sm text-amber-700">
                    <p class="font-semibold mb-1">Perhatian!</p>
                    <ul class="space-y-0.5 text-xs list-disc list-inside">
                        <li>Jangan berpindah tab atau jendela browser saat ujian</li>
                        <li>Jangan membuka developer tools</li>
                        <li>Kode akses hanya bisa digunakan sekali</li>
                        <li>Pastikan koneksi internet stabil sebelum memulai</li>
                    </ul>
                </div>
            </div>
        </div>

        <p class="mt-4 text-center text-xs text-slate-400">
            Admin? <a href="{{ route('login') }}" class="text-indigo-500 hover:underline">Login di sini</a>
        </p>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Auto-format passcode input: uppercase dan tambah strip
    document.getElementById('passcode').addEventListener('input', function (e) {
        let val = e.target.value.replace(/[^A-Z0-9]/gi, '').toUpperCase();
        if (val.length > 4) val = val.slice(0, 4) + '-' + val.slice(4, 8);
        e.target.value = val;
    });
</script>
@endpush
