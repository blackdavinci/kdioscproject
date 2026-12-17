<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Documents institutionnels (CDC v2.5 §6.1) : statuts, agrément, attestations, avec
 * date d'expiration et rappel avant échéance. Le fichier est dans la médiathèque.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institutional_documents', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('title');
            // statuts | agrement | attestation_fiscale | attestation_sociale | reglement_interieur | autre
            $table->string('type');
            $table->string('reference')->nullable();
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->unsignedSmallInteger('reminder_days_before')->default(30);
            // Anti-doublon du rappel : réarmé si la date d'expiration change.
            $table->timestamp('reminder_sent_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'expires_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('institutional_documents');
    }
};
