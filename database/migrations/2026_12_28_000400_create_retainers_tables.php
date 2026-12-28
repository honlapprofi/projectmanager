<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Havi karbantartasi keret: egy vagy tobb projekt kozos havi ideje.
        Schema::create('retainers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->unsignedInteger('monthly_minutes');
            $table->unsignedTinyInteger('warning_percent')->default(80);
            $table->boolean('is_active')->default(true);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->foreignId('retainer_id')->nullable()->after('workspace_id')
                ->constrained('retainers')->nullOnDelete();
        });

        // Egy szintrol havonta egyszer szolunk.
        Schema::create('retainer_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('retainer_id')->constrained('retainers')->cascadeOnDelete();
            $table->char('month', 7);
            $table->string('level', 16);
            $table->timestamp('created_at')->nullable();

            $table->unique(['retainer_id', 'month', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retainer_alerts');
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('retainer_id');
        });
        Schema::dropIfExists('retainers');
    }
};
