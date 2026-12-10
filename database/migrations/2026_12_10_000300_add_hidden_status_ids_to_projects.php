<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Projektenként elrejtett (törölt) oszlopok. A státuszok globálisak maradnak,
 * a projekt csak azt jegyzi meg, melyik nem kell neki. A sablon ugyanezt tárolja.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->json('hidden_status_ids')->nullable()->after('status_names');
        });

        Schema::table('project_templates', function (Blueprint $table): void {
            $table->json('hidden_status_ids')->nullable()->after('status_names');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropColumn('hidden_status_ids');
        });

        Schema::table('project_templates', function (Blueprint $table): void {
            $table->dropColumn('hidden_status_ids');
        });
    }
};
