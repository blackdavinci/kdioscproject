<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Calendrier institutionnel (CDC v2.5 §6.1) : AG, conseil, échéances. Un événement
 * peut générer des tâches de préparation : la tâche garde le lien vers son événement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('title');
            // assemblee_generale | conseil | echeance | autre
            $table->string('type');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'starts_on']);
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->foreignUlid('calendar_event_id')->nullable()->after('activity_id')
                ->constrained('calendar_events')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('calendar_event_id');
        });
        Schema::dropIfExists('calendar_events');
    }
};
