<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feladatváltozás-értesítések gyűjtője: címzettenként és projektenként egy sor.
 * Az első változásról azonnal megy levél, a rövid időn belül érkező további
 * változások összegyűlnek, és egyetlen összefoglaló levélben mennek ki.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_change_digests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->json('entries')->nullable();
            $table->timestamp('send_after')->nullable()->index();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'project_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_change_digests');
    }
};
