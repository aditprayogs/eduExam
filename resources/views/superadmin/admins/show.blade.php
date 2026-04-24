@extends('layouts.app')

@section('title', 'Detail Admin — ' . $admin->name)
@section('page-title', 'Detail Admin')

@section('breadcrumb')
    <a href="{{ route('superadmin.admins.index') }}" class="hover:text-slate-600">Admin</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">{{ $admin->name }}</span>
@endsection

@section('topbar-actions')
    <a href="{{ route('superadmin.admins.edit', $admin) }}"
       class="flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 text-slate-700 text-sm font-medium hover:bg-slate-50 transition-colors">
        Edit
    </a>

    <form method="POST" action="{{ route('superadmin.admins.toggle-status', $admin) }}" class="inline">
        @csrf @method('PATCH')
        <button type="submit"
                class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-medium transition-colors
                       {{ $admin->is_active
                          ? 'bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100'
                          : 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' }}">
            {{ $admin->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
        </button>
    </form>
@endsection

@section('content')
<div class="space-y-6 max-w-4xl">

    {{-- Profil admin --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
        <div class="flex items-start gap-5">
            <div class="w-16 h-16 rounded-2xl bg-indigo-500 flex items-center justify-center text-white text-2xl font-bold shrink-0">
                {{ strtoupper(substr($admin->name, 0, 1)) }}
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-3 flex-wrap">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">{{ $admin->name }}</h2>
                        <p class="text-slate-500">{{ $admin->email }}</p>
                        @if($admin->institution)
                            <p class="text-sm text-slate-400 mt-0.5">{{ $admin->institution }}</p>
                        @endif
                    </div>
                    <span class="px-3 py-1 rounded-full text-sm font-semibold
                                 {{ $admin->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $admin->is_active ? '● Aktif' : '○ Nonaktif' }}
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-4 mt-5">
                    <div class="text-center bg-slate-50 rounded-xl p-3">
                        <p class="text-2xl font-bold text-indigo-600">{{ $stats['total_exams'] }}</p>
                        <p class="text-xs text-slate-400 mt-0.5">Total Ujian</p>
                    </div>
                    <div class="text-center bg-slate-50 rounded-xl p-3">
                        <p class="text-2xl font-bold text-emerald-600">{{ $stats['active_exams'] }}</p>
                        <p class="text-xs text-slate-400 mt-0.5">Ujian Aktif</p>
                    </div>
                    <div class="text-center bg-slate-50 rounded-xl p-3">
                        <p class="text-2xl font-bold text-violet-600">{{ $stats['total_participants'] }}</p>
                        <p class="text-xs text-slate-400 mt-0.5">Total Peserta</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 mt-5 text-sm border-t border-slate-100 pt-5">
            <div class="flex justify-between py-1">
                <span class="text-slate-500">Bergabung</span>
                <span class="font-medium text-slate-800">{{ $admin->created_at->format('d M Y') }}</span>
            </div>
            <div class="flex justify-between py-1">
                <span class="text-slate-500">Login Terakhir</span>
                <span class="font-medium text-slate-800">
                    {{ $admin->last_login_at ? $admin->last_login_at->diffForHumans() : '—' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Daftar ujian admin --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="font-semibold text-slate-900">Ujian</h2>
        </div>

        @if($exams->isEmpty())
            <p class="p-8 text-center text-sm text-slate-400">Admin ini belum membuat ujian.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Judul</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Peserta</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Dibuat</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($exams as $exam)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-5 py-3 font-medium text-slate-900">{{ Str::limit($exam->title, 40) }}</td>
                                <td class="px-5 py-3">
                                    <span class="text-xs px-2 py-0.5 rounded-full
                                        {{ $exam->status === 'active' ? 'bg-emerald-100 text-emerald-700' : '' }}
                                        {{ $exam->status === 'draft'  ? 'bg-slate-100 text-slate-600'    : '' }}
                                        {{ $exam->status === 'closed' ? 'bg-rose-100 text-rose-700'      : '' }}">
                                        {{ match($exam->status) { 'active' => 'Aktif', 'draft' => 'Draft', 'closed' => 'Ditutup' } }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-slate-700">
                                    {{ $exam->participants_count }}
                                    @if($exam->ongoing_count > 0)
                                        <span class="text-xs text-emerald-600">({{ $exam->ongoing_count }} aktif)</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-400">{{ $exam->created_at->format('d M Y') }}</td>
                                <td class="px-5 py-3">
                                    <a href="{{ route('superadmin.exams.show', $exam) }}"
                                       class="text-xs px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition-colors">
                                        Lihat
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

    {{-- Danger zone --}}
    <div class="bg-white rounded-2xl border border-red-200 shadow-sm p-6">
        <h2 class="font-semibold text-red-700 mb-2">Zona Berbahaya</h2>
        <p class="text-sm text-slate-500 mb-4">
            Menghapus admin akan menghapus akun secara permanen.
            Admin yang memiliki ujian aktif tidak dapat dihapus.
        </p>
        <form method="POST" action="{{ route('superadmin.admins.destroy', $admin) }}"
              onsubmit="return confirm('PERHATIAN: Hapus admin {{ $admin->name }}? Tindakan ini TIDAK dapat dibatalkan.')">
            @csrf @method('DELETE')
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-sm font-semibold transition-colors">
                Hapus Admin Ini
            </button>
        </form>
    </div>
</div>
@endsection
