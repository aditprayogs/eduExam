@extends('layouts.app')

@section('title', 'Edit Admin — ' . $admin->name)
@section('page-title', 'Edit Admin')

@section('breadcrumb')
    <a href="{{ route('superadmin.admins.index') }}" class="hover:text-slate-600">Admin</a>
    <span class="mx-1">/</span>
    <a href="{{ route('superadmin.admins.show', $admin) }}" class="hover:text-slate-600">{{ $admin->name }}</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">Edit</span>
@endsection

@section('content')
<div class="max-w-xl">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden"
         x-data="{ showPw: false, showPwC: false }">

        <div class="px-6 py-5 border-b border-slate-100">
            <h2 class="font-semibold text-slate-900">Edit Informasi Admin</h2>
            <p class="text-xs text-slate-400 mt-0.5">Kosongkan kolom password jika tidak ingin mengubah.</p>
        </div>

        <form method="POST" action="{{ route('superadmin.admins.update', $admin) }}" class="p-6 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap <span class="text-red-500">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name', $admin->name) }}"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                              @error('name') border-red-400 @enderror">
                @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">Email <span class="text-red-500">*</span></label>
                <input type="email" id="email" name="email" value="{{ old('email', $admin->email) }}"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                              @error('email') border-red-400 @enderror">
                @error('email') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="institution" class="block text-sm font-medium text-slate-700 mb-1.5">Institusi <span class="text-xs text-slate-400">(opsional)</span></label>
                <input type="text" id="institution" name="institution"
                       value="{{ old('institution', $admin->institution) }}"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div class="pt-2 border-t border-slate-100">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Ubah Password (opsional)</p>

                <div class="space-y-4">
                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">Password Baru</label>
                        <div class="relative">
                            <input :type="showPw ? 'text' : 'password'" id="password" name="password"
                                   placeholder="Kosongkan jika tidak berubah"
                                   class="w-full px-4 py-2.5 pr-10 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                                          @error('password') border-red-400 @enderror">
                            <button type="button" @click="showPw = !showPw"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                        @error('password') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1.5">Konfirmasi Password</label>
                        <div class="relative">
                            <input :type="showPwC ? 'text' : 'password'" id="password_confirmation"
                                   name="password_confirmation"
                                   class="w-full px-4 py-2.5 pr-10 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <button type="button" @click="showPwC = !showPwC"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2 border-t border-slate-100">
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors shadow-sm">
                    Simpan Perubahan
                </button>
                <a href="{{ route('superadmin.admins.show', $admin) }}"
                   class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm hover:bg-slate-50 transition-colors">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
