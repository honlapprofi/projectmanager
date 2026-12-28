<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mely helyi fajl van mar fent a kulso tarhelyen.
        Schema::create('remote_backup_files', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 16);
            $table->string('path');
            $table->string('remote_id', 128);
            $table->unsignedBigInteger('size');
            $table->timestamps();

            $table->unique(['kind', 'path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remote_backup_files');
    }
};
