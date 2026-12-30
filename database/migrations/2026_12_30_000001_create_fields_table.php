<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * サバゲーフィールド。削除はせず、is_published で公開／非公開を切り替える。
     */
    public function up(): void
    {
        Schema::create('fields', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('prefecture', 10);
            $table->string('address');
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->text('official_url')->nullable();
            $table->text('business_hours')->nullable();
            $table->string('indoor_outdoor', 10);
            $table->string('has_parking', 10)->default('unknown');
            $table->string('has_shuttle', 10)->default('unknown');
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        DB::statement("ALTER TABLE fields ADD CONSTRAINT fields_indoor_outdoor_check CHECK (indoor_outdoor IN ('indoor', 'outdoor', 'both'))");
        DB::statement("ALTER TABLE fields ADD CONSTRAINT fields_has_parking_check CHECK (has_parking IN ('yes', 'no', 'unknown'))");
        DB::statement("ALTER TABLE fields ADD CONSTRAINT fields_has_shuttle_check CHECK (has_shuttle IN ('yes', 'no', 'unknown'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('fields');
    }
};
