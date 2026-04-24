<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class GlobalSetting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'description'];

    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever("setting_{$key}", function () use ($key, $default) {
            $setting = self::where('key', $key)->first();
            return $setting ? self::castValue($setting->value, $setting->type) : $default;
        });
    }

    public static function set(string $key, mixed $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        Cache::forget("setting_{$key}");
    }

    private static function castValue(string $value, string $type): mixed
    {
        return match ($type) {
            'integer' => (int) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json'    => json_decode($value, true),
            default   => $value,
        };
    }

    // Default settings
    public static array $defaults = [
        'max_violation_score_default' => ['value' => '5',     'type' => 'integer', 'description' => 'Batas skor pelanggaran default'],
        'duration_minutes_default'    => ['value' => '60',    'type' => 'integer', 'description' => 'Durasi ujian default (menit)'],
        'passing_grade_default'       => ['value' => '60',    'type' => 'integer', 'description' => 'Nilai kelulusan default (%)'],
        'app_name'                    => ['value' => 'EduExam', 'type' => 'string', 'description' => 'Nama aplikasi'],
    ];
}