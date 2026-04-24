<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ubah alur passcode:
 * - 1 passcode per ujian (semua peserta pakai kode yang sama)
 * - participants tidak lagi wajib punya passcode_id unik
 * - Tambah unique constraint pada passcodes.exam_id
 * - passcode.is_used diganti is_active (menandakan ujian sedang berjalan)
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Hapus foreign key & kolom passcode_id dari participants
        Schema::table('participants', function (Blueprint $table) {
            $table->dropForeign(['passcode_id']);
            $table->dropColumn('passcode_id');
            $table->dropColumn('attempt_number'); // tidak relevan lagi
        });

        // 2. Ubah passcodes: hapus is_used, tambah is_active, unique per exam
        Schema::table('passcodes', function (Blueprint $table) {
            $table->dropColumn('is_used');
            $table->dropColumn('label');
            // Passcode aktif = ujian bisa dimasuki peserta
            $table->boolean('is_active')->default(true)->after('code');
            // Unique per exam: 1 passcode per ujian
            $table->unique('exam_id');
        });
    }

    public function down(): void
    {
        Schema::table('passcodes', function (Blueprint $table) {
            $table->dropUnique(['exam_id']);
            $table->dropColumn('is_active');
            $table->boolean('is_used')->default(false);
            $table->string('label')->nullable();
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->foreignId('passcode_id')->nullable()->constrained()->onDelete('set null');
            $table->integer('attempt_number')->default(1);
        });
    }
};
