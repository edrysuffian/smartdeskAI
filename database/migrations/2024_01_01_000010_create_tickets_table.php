<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('subject');
            $table->text('message');
            $table->string('status')->default('new');
            $table->string('category')->nullable();
            $table->string('priority')->nullable();
            $table->string('sentiment')->nullable();
            $table->string('summary', 200)->nullable();
            $table->string('language', 10)->nullable();
            $table->string('category_source')->nullable();
            $table->string('priority_source')->nullable();
            $table->string('ai_status')->default('pending');
            $table->text('ai_raw_response')->nullable();
            $table->text('draft_reply')->nullable();
            $table->text('reply')->nullable();
            $table->foreignId('assigned_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('embedding')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'category', 'priority']);
            $table->index('ai_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
