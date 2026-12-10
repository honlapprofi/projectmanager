<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            // Ügyfél jóváhagyás: requested | approved | changes_requested (NULL = nincs kérve).
            $table->string('approval_state', 20)->nullable()->after('completed_at');
            $table->timestamp('approval_requested_at')->nullable()->after('approval_state');
            $table->foreignId('approval_requested_by')->nullable()->after('approval_requested_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('approval_decided_at')->nullable()->after('approval_requested_by');
            $table->foreignId('approval_decided_by')->nullable()->after('approval_decided_at')
                ->constrained('users')->nullOnDelete();

            $table->index(['project_id', 'approval_state']);
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex(['project_id', 'approval_state']);
            $table->dropConstrainedForeignId('approval_decided_by');
            $table->dropConstrainedForeignId('approval_requested_by');
            $table->dropColumn(['approval_state', 'approval_requested_at', 'approval_decided_at']);
        });
    }
};
