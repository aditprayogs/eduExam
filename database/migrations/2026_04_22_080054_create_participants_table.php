<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->onDelete('cascade');
            $table->foreignId('passcode_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('email');
            $table->string('session_token', 64)->unique(); // token sesi ujian
            $table->integer('attempt_number')->default(1);

            // Progres ujian
            $table->json('question_order')->nullable(); // urutan soal yang diacak
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->integer('last_question_index')->default(0);

            // Hasil
            $table->decimal('score', 5, 2)->nullable(); // nilai akhir (0-100)
            $table->integer('total_correct')->default(0);
            $table->integer('total_questions')->default(0);
            $table->boolean('is_passed')->nullable();

            // Status & pelanggaran
            $table->enum('status', ['waiting', 'ongoing', 'completed', 'blocked'])->default('waiting');
            $table->integer('violation_score')->default(0);
            $table->boolean('is_blocked')->default(false);
            $table->text('block_reason')->nullable();

            $table->timestamps();

            $table->index(['exam_id', 'status']);
            $table->index('session_token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};