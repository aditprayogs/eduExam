@extends('layouts.app')

@section('title', 'Kelola Admin')
@section('page-title', 'Kelola Admin')

@section('topbar-actions')
    <a href="{{ route('superadmin.admins.create') }}"
       class="flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors shadow-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Tambah Admin
    </a>
@endsection

@section('content')

{{-- Filter --}}
<form method="GET" class="bg-white rounded-xl border border-slate-100 shadow-sm p-4 mb-6 flex flex-wrap gap-3">
    <input type="text" name="search" value="{{ request('search') }}"
           placeholder="Cari nama, email, institusi..."
           class="flex-1 min-w-48 px-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <select name="status" class="px-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
        <option value="">Semua Status</option>
        <option value="active"   {{ request('status') === 'active'   ? 'selected' : '' }}>Aktif</option>
        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
    </select>
    <button type="submit" class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium transition-colors">Cari</button>
    @if(request('search') || request('status'))
        <a href="{{ route('superadmin.admins.index') }}"
           class="px-5 py-2.5 rounded-lg border border-slate-200 text-slate-600 text-sm hover:bg-slate-50 transition-colors">Reset</a>
    @endif
</form>

{{-- Tabel --}}
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    @if($admins->isEmpty())
        <div class="p-12 text-center">
            <p class="text-slate-400 text-sm">Tidak ada admin ditemukan.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Admin</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Institusi</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Ujian</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Bergabung</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($admins as $admin)
                        <tr class="hover:bg-slate-50 transition-colors {{ !$admin->is_active ? 'opacity-60' : '' }}">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-indigo-500 flex items-center justify-center text-white text-sm font-bold shrink-0">
                                        {{ strtoupper(substr($admin->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $admin->name }}</p>
                                        <p class="text-xs text-slate-400">{{ $admin->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-slate-500 text-xs">{{ $admin->institution ?? '—' }}</td>
                            <td class="px-5 py-4 font-semibold text-slate-700">{{ $admin->exams_count }}</td>
                            <td class="px-5 py-4">
                                <span class="text-xs px-2 py-0.5 rounded-full {{ $admin->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $admin->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-400">{{ $admin->created_at->format('d M Y') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('superadmin.admins.show', $admin) }}"
                                       class="text-xs px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition-colors">
                                        Detail
                                    </a>
                                    <div x-data="{ open: false }" class="relative">
                                        <button @click="open = !open"
                                                class="text-xs px-2.5 py-1 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 transition-colors">
                                            ···
                                        </button>
                                        <div x-show="open" x-cloak @click.outside="open = false"
                                             class="absolute right-0 top-full mt-1 w-44 bg-white border border-slate-200 rounded-xl shadow-xl py-1 z-10">
                                            <a href="{{ route('superadmin.admins.edit', $admin) }}"
                                               class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('superadmin.admins.toggle-status', $admin) }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                                    {{ $admin->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('superadmin.admins.reset-password', $admin) }}"
                                                  onsubmit="return confirm('Reset password {{ $admin->name }}? Password baru akan ditampilkan di layar.')">
                                                @csrf
                                                <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-amber-600 hover:bg-amber-50">
                                                    Reset Password
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('superadmin.admins.destroy', $admin) }}"
                                                  onsubmit="return confirm('Hapus admin {{ $admin->name }}? Tindakan ini tidak dapat dibatalkan.')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t border-slate-100">
            {{ $admins->links() }}
        </div>
    @endif
</div>
@endsection
