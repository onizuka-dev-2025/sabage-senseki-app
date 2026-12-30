<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * フィールド情報の取得元。fields 1件に対して0件か1件。
     */
    public function up(): void
    {
        Schema::create('field_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->unique()->constrained();
            $table->text('source_url');
            $table->date('fetched_on');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('field_sources');
    }
};
