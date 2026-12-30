<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * お問い合わせ。送信日時は created_at。
     */
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('category', 20);
            $table->text('body');
            $table->text('user_agent')->nullable();
            $table->string('status', 20)->default('open');
            $table->text('admin_memo')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE inquiries ADD CONSTRAINT inquiries_category_check CHECK (category IN ('bug', 'request', 'other'))");
        DB::statement("ALTER TABLE inquiries ADD CONSTRAINT inquiries_status_check CHECK (status IN ('open', 'in_progress', 'done'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};
