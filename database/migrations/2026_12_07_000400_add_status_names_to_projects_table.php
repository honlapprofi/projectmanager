<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            // Projektenkénti egyedi státusznevek: {státusz azonosító: név}.
            // Ha egy státusz nincs benne, a globális név látszik.
            $table->json('status_names')->nullable()->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropColumn('status_names');
        });
    }
};
