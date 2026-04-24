<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jawaban peserta
        Schema::create('participant_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->onDelete('cascade');
            $table->foreignId('question_id')->constrained()->onDelete('cascade');
            $table->foreignId('selected_option_id')->nullable()->constrained('question_options')->nullOnDelete();
            $table->text('answer_text')->nullable(); // untuk essay
            $table->boolean('is_correct')->nullable(); // null untuk essay (perlu penilaian manual)
            $table->integer('points_earned')->default(0);
            $table->text('essay_score_note')->nullable(); // catatan penilaian essay admin
            $table->timestamps();

            $table->unique(['participant_id', 'question_id']);
        });

        // Log pelanggaran
        Schema::create('violation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->onDelete('cascade');
            $table->string('violation_type'); // tab_switch, devtools, copy_text, dll
            $table->integer('score_added');
            $table->integer('total_score_after'); // skor total setelah pelanggaran ini
            $table->json('metadata')->nullable(); // data tambahan (misal: durasi keluar)
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['participant_id', 'occurred_at']);
        });

        // Audit log super admin
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action'); // create_admin, delete_exam, dll
            $table->string('target_type')->nullable(); // User, Exam, dll
            $table->unsignedBigInteger('target_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['target_type', 'target_id']);
        });

        // Konfigurasi global
        Schema::create('global_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string'); // string, integer, boolean, json
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participant_answers');
        Schema::dropIfExists('violation_logs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('global_settings');
    }
};