<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\GlobalSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{
    /**
     * Halaman pengaturan global
     */
    public function index()
    {
        // Ambil semua setting, atau buat dari defaults jika belum ada
        foreach (GlobalSetting::$defaults as $key => $data) {
            GlobalSetting::firstOrCreate(
                ['key' => $key],
                ['value' => $data['value'], 'type' => $data['type'], 'description' => $data['description']]
            );
        }

        $settings = GlobalSetting::orderBy('key')->get()->keyBy('key');

        // Kelompokkan setting berdasarkan kategori (prefix key)
        $grouped = [
            'Ujian'      => $settings->filter(fn($s) => in_array($s->key, [
                'max_violation_score_default',
                'duration_minutes_default',
                'passing_grade_default',
            ])),
            'Aplikasi'   => $settings->filter(fn($s) => in_array($s->key, [
                'app_name',
            ])),
        ];

        return view('superadmin.settings.index', compact('settings', 'grouped'));
    }

    /**
     * Simpan satu atau banyak setting sekaligus
     */
    public function update(Request $request)
    {
        $rules = [
            'max_violation_score_default' => ['required', 'integer', 'min:1', 'max:50'],
            'duration_minutes_default'    => ['required', 'integer', 'min:5', 'max:480'],
            'passing_grade_default'       => ['required', 'integer', 'min:1', 'max:100'],
            'app_name'                    => ['required', 'string', 'max:100'],
        ];

        $messages = [
            'max_violation_score_default.required' => 'Batas skor pelanggaran wajib diisi.',
            'max_violation_score_default.min'      => 'Minimal 1.',
            'max_violation_score_default.max'      => 'Maksimal 50.',
            'duration_minutes_default.required'    => 'Durasi default wajib diisi.',
            'duration_minutes_default.min'         => 'Minimal 5 menit.',
            'duration_minutes_default.max'         => 'Maksimal 480 menit (8 jam).',
            'passing_grade_default.required'       => 'Nilai kelulusan default wajib diisi.',
            'passing_grade_default.min'            => 'Minimal 1%.',
            'passing_grade_default.max'            => 'Maksimal 100%.',
            'app_name.required'                    => 'Nama aplikasi wajib diisi.',
        ];

        // Hanya validasi field yang dikirim
        $incoming = $request->only(array_keys($rules));
        $validated = $request->validate(
            array_intersect_key($rules, $incoming),
            $messages
        );

        $oldValues = [];
        $newValues = [];

        foreach ($validated as $key => $value) {
            $old = GlobalSetting::get($key);
            GlobalSetting::set($key, $value);

            $oldValues[$key] = $old;
            $newValues[$key] = $value;

            // Bersihkan cache
            Cache::forget("setting_{$key}");
        }

        AuditLog::record('update_setting', null, $oldValues, $newValues);

        return back()->with('success', 'Pengaturan global berhasil disimpan.');
    }

    /**
     * Reset satu setting ke nilai default
     */
    public function reset(Request $request)
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'exists:global_settings,key'],
        ]);

        $key = $validated['key'];

        if (!array_key_exists($key, GlobalSetting::$defaults)) {
            return back()->with('error', 'Pengaturan tidak memiliki nilai default.');
        }

        $default  = GlobalSetting::$defaults[$key]['value'];
        $oldValue = GlobalSetting::get($key);

        GlobalSetting::set($key, $default);
        Cache::forget("setting_{$key}");

        AuditLog::record('reset_setting', null, [$key => $oldValue], [$key => $default]);

        return back()->with('success', "Pengaturan '{$key}' berhasil direset ke nilai default.");
    }

    /**
     * Reset SEMUA setting ke nilai default
     */
    public function resetAll()
    {
        $oldValues = [];
        foreach (GlobalSetting::$defaults as $key => $data) {
            $oldValues[$key] = GlobalSetting::get($key);
            GlobalSetting::set($key, $data['value']);
            Cache::forget("setting_{$key}");
        }

        AuditLog::record('reset_all_settings', null, $oldValues, array_map(
            fn($d) => $d['value'],
            GlobalSetting::$defaults
        ));

        return back()->with('success', 'Semua pengaturan berhasil direset ke nilai default.');
    }
}