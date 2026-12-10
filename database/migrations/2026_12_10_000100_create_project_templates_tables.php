<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Projekt sablon: egy kattintással létrehozható projekt oszlopnevekkel
        // és előre felvett feladatlistával.
        Schema::create('project_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('color', 7)->default('#0ea5e9');
            // Oszlopnevek a projektben: {státusz azonosító: név}, mint projects.status_names.
            $table->json('status_names')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('name');
        });

        Schema::create('project_template_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_template_id')->constrained('project_templates')->cascadeOnDelete();
            // Melyik oszlopba kerül; törölt státusz esetén az alapállapotba.
            $table->foreignId('status_id')->nullable()->constrained('task_statuses')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('priority', 16)->default('normal');
            $table->string('recurrence', 16)->nullable();
            // Relatív dátumok: nap a projekt kezdőnapjától (ennek hiányában a létrehozás napjától).
            $table->unsignedSmallInteger('start_offset_days')->nullable();
            $table->unsignedSmallInteger('due_offset_days')->nullable();
            // Alfeladatok címei.
            $table->json('subtasks')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['project_template_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_template_tasks');
        Schema::dropIfExists('project_templates');
    }
};
