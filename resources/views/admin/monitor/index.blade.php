@extends('layouts.app')

@section('title', 'Monitor — ' . $exam->title)
@section('page-title', 'Monitor Live')

@section('breadcrumb')
    <a href="{{ route('admin.exams.show', $exam) }}" class="hover:text-slate-600">{{ Str::limit($exam->title, 30) }}</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">Monitor</span>
@endsection

@section('content')

<div x-data="monitorApp()" x-init="init()" class="space-y-5">

    {{-- Header status --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
            <span class="text-sm text-slate-600">Live Monitoring</span>
            <span class="text-xs text-slate-400">· Diperbarui: <span x-text="lastUpdated || '—'"></span></span>
        </div>
        <div class="flex items-center gap-2">
            <button @click="toggleAutoRefresh()"
                    :class="autoRefresh ? 'bg-emerald-100 text-emerald-700 border-emerald-200' : 'border-slate-200 text-slate-500'"
                    class="flex items-center gap-2 px-3 py-1.5 rounded-lg border text-xs font-medium transition-colors">
                <span x-text="autoRefresh ? '⏸ Hentikan Auto-refresh' : '▶ Auto-refresh 5s'"></span>
            </button>
            <button @click="fetchData()"
                    class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-500 text-xs hover:bg-slate-50 transition-colors">
                ↻ Refresh
            </button>
        </div>
    </div>

    {{-- Summary cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <template x-for="[key, label, color] in [
            ['total', 'Total', 'slate'],
            ['waiting', 'Menunggu', 'blue'],
            ['ongoing', 'Mengerjakan', 'emerald'],
            ['completed', 'Selesai', 'violet'],
            ['blocked', 'Diblokir', 'red']
        ]" :key="key">
            <div class="bg-white rounded-xl border border-slate-100 shadow-sm p-3 text-center">
                <p class="text-xl font-bold" :class="`text-${color}-600`" x-text="summary[key] ?? 0"></p>
                <p class="text-xs text-slate-400" x-text="label"></p>
            </div>
        </template>
    </div>

    {{-- Tabel peserta --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-semibold text-slate-900 text-sm">Peserta</h2>
            <input type="text" x-model="searchQuery" placeholder="Cari peserta..."
                   class="px-3 py-1.5 text-xs rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 w-48">
        </div>

        {{-- Loading --}}
        <div x-show="loading" class="p-8 text-center">
            <div class="inline-block w-6 h-6 border-2 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
            <p class="text-sm text-slate-400 mt-2">Memuat data...</p>
        </div>

        <div x-show="!loading" class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Soal</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Sisa Waktu</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Pelanggaran</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="p in filteredParticipants" :key="p.id">
                        <tr class="hover:bg-slate-50 transition-colors"
                            :class="p.is_blocked ? 'bg-red-50' : (p.status === 'ongoing' ? '' : '')">
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-900" x-text="p.name"></p>
                                <p class="text-xs text-slate-400" x-text="p.email"></p>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full"
                                      :class="{
                                          'bg-emerald-100 text-emerald-700': p.status === 'ongoing',
                                          'bg-blue-100 text-blue-700'     : p.status === 'waiting',
                                          'bg-violet-100 text-violet-700' : p.status === 'completed',
                                          'bg-red-100 text-red-700'       : p.status === 'blocked',
                                      }">
                                    <span x-show="p.status === 'ongoing'" class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span x-text="p.status_label"></span>
                                </span>
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-500">
                                <span x-text="(p.last_question ?? 0) + 1"></span>/<span x-text="p.total_questions"></span>
                            </td>
                            <td class="px-5 py-3 font-mono text-sm"
                                :class="(p.remaining_seconds ?? 999) < 300 ? 'text-red-600 font-bold' : 'text-slate-700'"
                                x-text="formatTime(p.remaining_seconds)">
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-20 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full transition-all"
                                             :class="violationPercent(p) >= 80 ? 'bg-red-500' : (violationPercent(p) >= 50 ? 'bg-amber-500' : 'bg-emerald-500')"
                                             :style="`width:${violationPercent(p)}%`"></div>
                                    </div>
                                    <span class="text-xs font-semibold" x-text="`${p.violation_score}/${p.max_violation}`"
                                          :class="violationPercent(p) >= 80 ? 'text-red-600' : 'text-slate-600'"></span>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <a :href="`{{ route('admin.monitor.detail', [$exam, '__P__']) }}`.replace('__P__', p.id)"
                                       class="text-xs px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition-colors">
                                        Detail
                                    </a>
                                    <template x-if="p.is_blocked">
                                        <button @click="unblock(p)"
                                                class="text-xs px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 transition-colors">
                                            Buka Blokir
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <tr x-show="!loading && filteredParticipants.length === 0">
                        <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-400">
                            Tidak ada peserta ditemukan.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function monitorApp() {
    return {
        participants: [],
        summary: {},
        lastUpdated: null,
        loading: true,
        autoRefresh: true,
        searchQuery: '',
        refreshInterval: null,

        get filteredParticipants() {
            const q = this.searchQuery.toLowerCase();
            return this.participants.filter(p =>
                p.name.toLowerCase().includes(q) || p.email.toLowerCase().includes(q)
            );
        },

        init() {
            this.fetchData();
            this.refreshInterval = setInterval(() => {
                if (this.autoRefresh) this.fetchData();
            }, 5000);
        },

        async fetchData() {
            try {
                const res = await fetch('{{ route('admin.monitor.data', $exam) }}', {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();
                this.participants = data.participants;
                this.summary     = data.summary;
                this.lastUpdated = data.updated_at;
                this.loading     = false;
            } catch(e) {
                console.error('[Monitor] Fetch error:', e);
            }
        },

        toggleAutoRefresh() {
            this.autoRefresh = !this.autoRefresh;
        },

        formatTime(secs) {
            if (secs === null || secs === undefined) return '—';
            const m = Math.floor(secs / 60);
            const s = secs % 60;
            return `${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
        },

        violationPercent(p) {
            if (!p.max_violation) return 0;
            return Math.min(100, Math.round((p.violation_score / p.max_violation) * 100));
        },

        async unblock(p) {
            if (!confirm(`Buka blokir ${p.name}?`)) return;
            try {
                const res = await fetch(
                    `{{ route('admin.monitor.unblock', [$exam, '__P__']) }}`.replace('__P__', p.id),
                    {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        }
                    }
                );
                const data = await res.json();
                if (data.success) {
                    alert(`${p.name} berhasil dibuka blokir.\nPasscode baru: ${data.new_passcode}`);
                    this.fetchData();
                }
            } catch(e) {
                alert('Gagal membuka blokir. Coba lagi.');
            }
        }
    };
}
</script>
@endpush
