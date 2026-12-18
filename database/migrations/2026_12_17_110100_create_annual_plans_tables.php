<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CDC v2.5 §6.2 : plan de travail annuel de l'organisation, ses objectifs annuels
 * et la contribution des activités à ces objectifs (RM-03).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('annual_plans', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            // Année de début de l'exercice ; les dates sont figées à la création.
            $table->unsignedSmallInteger('year');
            $table->string('title');
            $table->date('starts_on');
            $table->date('ends_on');
            // brouillon | valide
            $table->string('status')->default('brouillon');
            $table->timestamp('validated_at')->nullable();
            $table->foreignUlid('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'starts_on']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX annual_plans_org_year_unique ON annual_plans (organization_id, year) WHERE deleted_at IS NULL');
        }

        Schema::create('annual_objectives', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUlid('annual_plan_id')->constrained('annual_plans')->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignUlid('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['annual_plan_id', 'position']);
        });

        Schema::create('activity_annual_objective', function (Blueprint $table): void {
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUlid('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignUlid('annual_objective_id')->constrained('annual_objectives')->cascadeOnDelete();

            $table->primary(['activity_id', 'annual_objective_id']);
            $table->index('annual_objective_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_annual_objective');
        Schema::dropIfExists('annual_objectives');
        Schema::dropIfExists('annual_plans');
    }
};
