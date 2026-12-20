<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Calls that /api/v1 refused: one row for each address, day and reason
        Schema::create('api_refusals', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('ip', 45);
            $table->string('reason', 20);
            $table->unsignedInteger('hits')->default(1);
            $table->string('last_url')->nullable();
            $table->string('user_agent')->nullable();
            $table->dateTime('first_at');
            $table->dateTime('last_at');

            $table->unique(['date', 'ip', 'reason']);
            $table->index('ip');
        });

        Schema::create('api_blocked_ips', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 45)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_blocked_ips');
        Schema::dropIfExists('api_refusals');
    }
};
