<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 1日ぶんの記録。同じ人・同じ日・同じフィールドの行は1つだけ。
     */
    public function up(): void
    {
        Schema::create('battle_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('field_id')->index()->constrained();
            $table->date('played_on');
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'played_on', 'field_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('battle_days');
    }
};
