@extends('layouts.app')

@section('title', 'Pengaturan Global')
@section('page-title', 'Pengaturan Global')

@section('content')
<div class="max-w-3xl space-y-6">

    {{-- Info --}}
    <div class="flex items-start gap-3 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm text-amber-700">
        <svg class="w-5 h-5 shrink-0 mt-0.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p>
            Pengaturan di sini berlaku secara <strong>global</strong> sebagai nilai default untuk ujian baru.
            Admin dapat mengubah pengaturan per-ujian masing-masing.
            Setiap perubahan akan dicatat di audit log.
        </p>
    </div>

    <form method="POST" action="{{ route('superadmin.settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Loop per grup --}}
        @foreach($grouped as $groupName => $groupSettings)
            @if($groupSettings->isNotEmpty())
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50">
                        <h2 class="font-semibold text-slate-800 text-sm">{{ $groupName }}</h2>
                    </div>
                    <div class="p-6 space-y-5">
                        @foreach($groupSettings as $setting)
                            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 items-start">
                                <div class="md:col-span-3">
                                    <label for="setting_{{ $setting->key }}"
                                           class="block text-sm font-medium text-slate-700 mb-0.5">
                                        {{ match($setting->key) {
                                            'max_violation_score_default' => 'Batas Skor Pelanggaran Default',
                                            'duration_minutes_default'    => 'Durasi Ujian Default (menit)',
                                            'passing_grade_default'       => 'Nilai KKM Default (%)',
                                            'app_name'                    => 'Nama Aplikasi',
                                            default                       => ucwords(str_replace('_', ' ', $setting->key)),
                                        } }}
                                    </label>
                                    @if($setting->description)
                                        <p class="text-xs text-slate-400">{{ $setting->description }}</p>
                                    @endif
                                </div>
                                <div class="md:col-span-2">
                                    @if($setting->type === 'boolean')
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <div class="relative" x-data="{ on: {{ $setting->castValue() ? 'true' : 'false' }} }">
                                                <input type="checkbox"
                                                       id="setting_{{ $setting->key }}"
                                                       name="{{ $setting->key }}"
                                                       value="1"
                                                       x-model="on"
                                                       {{ $setting->castValue() ? 'checked' : '' }}
                                                       class="peer sr-only">
                                                <div class="w-11 h-6 bg-slate-200 peer-checked:bg-indigo-600 rounded-full transition-colors cursor-pointer"
                                                     @click="on = !on; $el.previousElementSibling.checked = on">
                                                </div>
                                                <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow transition-transform peer-checked:translate-x-5 pointer-events-none"></div>
                                            </div>
                                            <span class="text-sm text-slate-600" x-text="on ? 'Aktif' : 'Nonaktif'"></span>
                                        </label>
                                    @elseif($setting->type === 'integer')
                                        <input type="number"
                                               id="setting_{{ $setting->key }}"
                                               name="{{ $setting->key }}"
                                               value="{{ old($setting->key, $setting->castValue()) }}"
                                               min="{{ match($setting->key) {
                                                   'max_violation_score_default' => 1,
                                                   'duration_minutes_default'    => 5,
                                                   'passing_grade_default'       => 1,
                                                   default => 0,
                                               } }}"
                                               max="{{ match($setting->key) {
                                                   'max_violation_score_default' => 50,
                                                   'duration_minutes_default'    => 480,
                                                   'passing_grade_default'       => 100,
                                                   default => 9999,
                                               } }}"
                                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                                                      @error($setting->key) border-red-400 @enderror">
                                    @else
                                        <input type="text"
                                               id="setting_{{ $setting->key }}"
                                               name="{{ $setting->key }}"
                                               value="{{ old($setting->key, $setting->castValue()) }}"
                                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                                                      @error($setting->key) border-red-400 @enderror">
                                    @endif

                                    @error($setting->key)
                                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach

        {{-- Pengaturan lainnya (tidak termasuk grup) --}}
        @php
            $groupedKeys = $grouped->flatMap(fn($g) => $g->pluck('key'))->toArray();
            $otherSettings = $settings->filter(fn($s) => !in_array($s->key, $groupedKeys));
        @endphp

        @if($otherSettings->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50">
                    <h2 class="font-semibold text-slate-800 text-sm">Lainnya</h2>
                </div>
                <div class="p-6 space-y-5">
                    @foreach($otherSettings as $setting)
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 items-start">
                            <div class="md:col-span-3">
                                <label for="setting_other_{{ $setting->key }}"
                                       class="block text-sm font-medium text-slate-700 mb-0.5">
                                    {{ ucwords(str_replace('_', ' ', $setting->key)) }}
                                </label>
                                @if($setting->description)
                                    <p class="text-xs text-slate-400">{{ $setting->description }}</p>
                                @endif
                            </div>
                            <div class="md:col-span-2">
                                <input type="text"
                                       id="setting_other_{{ $setting->key }}"
                                       name="{{ $setting->key }}"
                                       value="{{ old($setting->key, $setting->castValue()) }}"
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Submit --}}
        <div class="flex items-center justify-between bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
            <p class="text-xs text-slate-400">Perubahan akan langsung berlaku dan dicatat di audit log.</p>
            <button type="submit"
                    class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors shadow-sm">
                Simpan Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection
