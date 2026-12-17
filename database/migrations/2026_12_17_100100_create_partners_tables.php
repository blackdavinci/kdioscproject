<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Partenaires de l'organisation (CDC v2.5 §6.1) : bailleurs, partenaires techniques,
 * administrations, avec leurs contacts et leurs conventions (dates clés).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('name');
            $table->string('sigle')->nullable();
            // bailleur | technique | administration | autre
            $table->string('type');
            // Un partenaire bailleur peut pointer vers un bailleur du référentiel.
            $table->foreignUlid('donor_id')->nullable()->constrained('donors')->nullOnDelete();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('website')->nullable();
            // [{name, role, email, phone}]
            $table->jsonb('contacts')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'type']);
        });

        Schema::create('partner_agreements', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUlid('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->string('title');
            $table->string('reference')->nullable();
            $table->date('signed_on')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_agreements');
        Schema::dropIfExists('partners');
    }
};
