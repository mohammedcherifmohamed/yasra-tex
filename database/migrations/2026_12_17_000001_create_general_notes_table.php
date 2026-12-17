<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('general_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('target_type', 20)->default('all'); // all, single
            $table->timestamps();
        });

        Schema::create('general_note_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('general_note_id')->constrained('general_notes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['general_note_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('general_note_recipients');
        Schema::dropIfExists('general_notes');
    }
};
