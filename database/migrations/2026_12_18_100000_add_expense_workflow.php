<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CDC v2.5 §6.6, circuit d'une dépense (MVP 1) : demande → validation à un niveau
 * par une autre personne que le demandeur (RM-10) → paiements constatés, en une
 * ou plusieurs fois. Les dépenses existantes sont considérées comme validées.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            // demandee | validee | rejetee
            $table->string('status')->default('validee')->after('kind');
            $table->foreignUlid('decided_by')->nullable()->after('recorded_by')->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable()->after('decided_by');
            $table->text('rejection_reason')->nullable()->after('decided_at');

            $table->index(['organization_id', 'status']);
        });

        // Les nouvelles dépenses partent en demande.
        Schema::table('expenses', function (Blueprint $table): void {
            $table->string('status')->default('demandee')->change();
        });

        if (DB::getDriverName() === 'pgsql') {
            // RM-10 : celui qui demande une dépense ne peut pas la valider.
            DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_requester_cannot_decide CHECK (decided_by IS NULL OR recorded_by IS NULL OR decided_by <> recorded_by)');
        }

        Schema::create('expense_payments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUlid('expense_id')->constrained('expenses')->cascadeOnDelete();
            $table->unsignedBigInteger('amount_gnf');
            $table->date('paid_on');
            // cheque | virement | especes | mobile_money
            $table->string('method');
            $table->string('reference')->nullable();
            $table->foreignUlid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('expense_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_payments');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE expenses DROP CONSTRAINT IF EXISTS expenses_requester_cannot_decide');
        }

        Schema::table('expenses', function (Blueprint $table): void {
            $table->dropIndex(['organization_id', 'status']);
            $table->dropConstrainedForeignId('decided_by');
            $table->dropColumn(['status', 'decided_at', 'rejection_reason']);
        });
    }
};
