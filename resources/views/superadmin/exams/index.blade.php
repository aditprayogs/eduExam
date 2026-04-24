@extends('layouts.app')

@section('title', 'Semua Ujian')
@section('page-title', 'Semua Ujian')

@section('content')

{{-- Stat bar --}}
<div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
    @foreach([
        ['label' => 'Total',          'value' => $stats['total'],                 'color' => 'slate'],
        ['label' => 'Aktif',          'value' => $stats['active'],                'color' => 'emerald'],
        ['label' => 'Draft',          'value' => $stats['draft'],                 'color' => 'amber'],
        ['label' => 'Ditutup',        'value' => $stats['closed'],                'color' => 'rose'],
        ['label' => 'Sedang Ujian',   'value' => $stats['ongoing_participants'],  'color' => 'indigo'],
    ] as $s)
        <div class="bg-white rounded-xl border border-slate-100 shadow-sm p-4 text-center">
            <p class="text-2xl font-bold text-{{ $s['color'] }}-600">{{ $s['value'] }}</p>
            <p class="text-xs text-slate-400 mt-0.5">{{ $s['label'] }}</p>
        </div>
    @endforeach
</div>

{{-- Filter --}}
<form method="GET" class="bg-white rounded-xl border border-slate-100 shadow-sm p-4 mb-6 flex flex-wrap gap-3">
    <input type="text" name="search" value="{{ request('search') }}"
           placeholder="Cari judul ujian..."
           class="flex-1 min-w-40 px-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">

    <select name="admin_id" class="px-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
        <option value="">Semua Admin</option>
        @foreach($admins as $adm)
            <option value="{{ $adm->id }}" {{ request('admin_id') == $adm->id ? 'selected' : '' }}>
                {{ $adm->name }}
            </option>
        @endforeach
    </select>

    <select name="status" class="px-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
        <option value="">Semua Status</option>
        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
        <option value="draft"  {{ request('status') === 'draft'  ? 'selected' : '' }}>Draft</option>
        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Ditutup</option>
    </select>

    <input type="date" name="date_from" value="{{ request('date_from') }}"
           class="px-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <input type="date" name="date_to" value="{{ request('date_to') }}"
           class="px-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">

    <button type="submit"
            class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium transition-colors">
        Filter
    </button>

    @if(request('search') || request('admin_id') || request('status') || request('date_from') || request('date_to'))
        <a href="{{ route('superadmin.exams.index') }}"
           class="px-5 py-2.5 rounded-lg border border-slate-200 text-slate-600 text-sm hover:bg-slate-50 transition-colors">
            Reset
        </a>
    @endif
</form>

{{-- Tabel --}}
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    @if($exams->isEmpty())
        <div class="p-12 text-center text-sm text-slate-400">Tidak ada ujian ditemukan.</div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Ujian</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Admin</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Peserta</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Soal</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Passcode</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Dibuat</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($exams as $exam)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-900">{{ Str::limit($exam->title, 40) }}</p>
                                <p class="text-xs text-slate-400 mt-0.5">{{ $exam->duration_minutes }} menit · KKM {{ $exam->passing_grade }}</p>
                            </td>
                            <td class="px-5 py-4 text-slate-600 text-xs">
                                <p>{{ $exam->admin?->name ?? '—' }}</p>
                                <p class="text-slate-400">{{ $exam->admin?->institution }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="text-xs px-2 py-0.5 rounded-full
                                    {{ $exam->status === 'active' ? 'bg-emerald-100 text-emerald-700' : '' }}
                                    {{ $exam->status === 'draft'  ? 'bg-slate-100 text-slate-600'    : '' }}
                                    {{ $exam->status === 'closed' ? 'bg-rose-100 text-rose-700'      : '' }}">
                                    @if($exam->status === 'active')
                                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1 animate-pulse"></span>
                                    @endif
                                    {{ match($exam->status) { 'active' => 'Aktif', 'draft' => 'Draft', 'closed' => 'Ditutup' } }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1.5 text-xs">
                                    <span class="font-semibold text-slate-700">{{ $exam->participants_count }}</span>
                                    @if($exam->ongoing_count > 0)
                                        <span class="text-emerald-600">({{ $exam->ongoing_count }} aktif)</span>
                                    @endif
                                    @if($exam->blocked_count > 0)
                                        <span class="text-red-600">({{ $exam->blocked_count }} blokir)</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-slate-700 text-xs">{{ $exam->questions_count }}</td>
                            <td class="px-5 py-4 text-xs font-mono">
                                @if($exam->passcode)
                                    <span class="text-indigo-700 font-semibold">{{ $exam->passcode->code }}</span>
                                    @if(!$exam->passcode->is_active)
                                        <span class="ml-1 text-slate-400">(nonaktif)</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-400">{{ $exam->created_at->format('d M Y') }}</td>
                            <td class="px-5 py-4">
                                <a href="{{ route('superadmin.exams.show', $exam) }}"
                                   class="text-xs px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition-colors">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t border-slate-100">{{ $exams->links() }}</div>
    @endif
</div>
@endsection
