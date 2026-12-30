<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 1ゲームの記録。前半と後半は攻守が入れ替わる別の勝負として、それぞれ記録する。
     */
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('battle_day_id')->index()->constrained()->cascadeOnDelete();

            foreach (['first_half', 'second_half'] as $half) {
                $table->integer("{$half}_kills")->default(0);
                $table->integer("{$half}_deaths")->default(0);
                $table->string("{$half}_result", 10)->default('unknown');
            }

            $table->timestamps();
        });

        foreach (['first_half', 'second_half'] as $half) {
            DB::statement("ALTER TABLE games ADD CONSTRAINT games_{$half}_kills_check CHECK ({$half}_kills >= 0)");
            DB::statement("ALTER TABLE games ADD CONSTRAINT games_{$half}_deaths_check CHECK ({$half}_deaths >= 0)");
            DB::statement("ALTER TABLE games ADD CONSTRAINT games_{$half}_result_check CHECK ({$half}_result IN ('win', 'lose', 'draw', 'unknown'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};
