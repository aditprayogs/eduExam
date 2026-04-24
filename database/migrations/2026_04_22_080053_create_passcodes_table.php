<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('passcodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->onDelete('cascade');
            $table->string('code', 20)->unique();
            $table->boolean('is_used')->default(false);
            $table->string('label')->nullable(); // misal: "Sesi Pagi", "Kelompok A"
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['exam_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passcodes');
    }
};