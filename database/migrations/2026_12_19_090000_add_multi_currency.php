<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-devises (CDC v2.5 §6.6, RM-09).
 *
 * - Le budget d'un projet est tenu dans la devise de son financement principal
 *   (projects.currency).
 * - Tous les montants du module budget sont des entiers en plus petite unité
 *   de leur devise (franc pour le GNF, centime pour l'EUR) : les montants GNF
 *   existants restent donc valables tels quels. Les colonnes « *_gnf » sont
 *   renommées, puisqu'elles ne sont plus forcément en GNF.
 * - Chaque opération fige son montant d'origine, sa devise, le taux, sa date
 *   et sa source ; la contre-valeur est dans la devise du projet.
 * - Sources de taux : transfert reçu (fund_transfers), taux mensuel de
 *   référence (exchange_rates) ou taux saisi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->string('currency', 3)->default('GNF')->after('status');
            // transfert | reference | saisi
            $table->string('rate_method')->default('transfert')->after('currency');
        });
        DB::statement("UPDATE projects SET currency = COALESCE((SELECT o.currency FROM organizations o WHERE o.id = projects.organization_id), 'GNF')");

        Schema::table('budget_lines', fn (Blueprint $t) => $t->renameColumn('amount_gnf', 'amount'));
        Schema::table('budget_line_allocations', fn (Blueprint $t) => $t->renameColumn('amount_gnf', 'amount'));
        Schema::table('expense_payments', fn (Blueprint $t) => $t->renameColumn('amount_gnf', 'amount'));
        Schema::table('advance_settlements', fn (Blueprint $t) => $t->renameColumn('amount_gnf', 'amount'));
        Schema::table('advances', function (Blueprint $t): void {
            $t->renameColumn('amount_requested_gnf', 'amount_requested');
            $t->renameColumn('disbursed_gnf', 'disbursed');
            $t->renameColumn('refunded_gnf', 'refunded');
        });

        // Dépense : amount = contre-valeur en devise du projet ; montant d'origine figé.
        Schema::table('expenses', function (Blueprint $table): void {
            $table->renameColumn('amount_gnf', 'amount');
        });
        Schema::table('expenses', function (Blueprint $table): void {
            $table->unsignedBigInteger('original_amount')->default(0)->after('amount');
            $table->string('original_currency', 3)->default('GNF')->after('original_amount');
            // Unités de la devise du projet pour 1 unité de la devise d'origine.
            $table->decimal('rate', 24, 12)->default(1)->after('original_currency');
            $table->date('rate_date')->nullable()->after('rate');
            // identique | transfert | reference | saisi
            $table->string('rate_source')->default('identique')->after('rate_date');
        });
        DB::statement('UPDATE expenses SET original_amount = amount, rate_date = spent_on');

        // Paiement : dans la devise d'origine de la dépense, contre-valeur au taux figé de la dépense.
        Schema::table('expense_payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('original_amount')->default(0)->after('amount');
        });
        DB::statement('UPDATE expense_payments SET original_amount = amount');

        // Avance : montants dans la devise de l'avance ; contre-valeurs au taux figé du versement.
        Schema::table('advances', function (Blueprint $table): void {
            $table->string('currency', 3)->default('GNF')->after('amount_requested');
            $table->decimal('rate', 24, 12)->nullable()->after('disbursement_reference');
            $table->date('rate_date')->nullable()->after('rate');
            $table->string('rate_source')->nullable()->after('rate_date');
            $table->unsignedBigInteger('disbursed_counter')->default(0)->after('rate_source');
            $table->unsignedBigInteger('refunded_counter')->default(0)->after('refunded');
        });
        DB::statement("UPDATE advances SET disbursed_counter = disbursed, refunded_counter = refunded, rate = CASE WHEN disbursed > 0 THEN 1 END, rate_date = disbursed_on, rate_source = CASE WHEN disbursed > 0 THEN 'identique' END");

        // Imputation : amount dans la devise de l'avance (= celle de la dépense),
        // counter_amount en devise du projet, au taux de la dépense.
        Schema::table('advance_settlements', function (Blueprint $table): void {
            $table->unsignedBigInteger('counter_amount')->default(0)->after('amount');
        });
        DB::statement('UPDATE advance_settlements SET counter_amount = amount');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE advances DROP CONSTRAINT IF EXISTS advances_refund_within_disbursed');
            DB::statement('ALTER TABLE advances ADD CONSTRAINT advances_refund_within_disbursed CHECK (refunded <= disbursed)');
            DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_rate_positive CHECK (rate > 0)');
        }

        // Fonds reçus du bailleur : donnent le « taux du transfert reçu ».
        Schema::create('fund_transfers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignUlid('donor_id')->nullable()->constrained('donors')->nullOnDelete();
            $table->date('received_on');
            // Montant annoncé, en devise du projet (plus petite unité).
            $table->unsignedBigInteger('amount');
            // Montant effectivement crédité, en devise locale.
            $table->string('local_currency', 3);
            $table->unsignedBigInteger('local_amount');
            $table->string('reference')->nullable();
            $table->foreignUlid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id', 'local_currency', 'received_on']);
        });

        // Taux mensuels de référence de l'organisation.
        Schema::create('exchange_rates', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->date('month');
            $table->string('base_currency', 3);
            $table->string('quote_currency', 3);
            // Unités de quote pour 1 unité de base (ex. 1 EUR = 9 450 GNF).
            $table->decimal('rate', 24, 12);
            $table->string('source')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'month', 'base_currency', 'quote_currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
        Schema::dropIfExists('fund_transfers');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE expenses DROP CONSTRAINT IF EXISTS expenses_rate_positive');
            DB::statement('ALTER TABLE advances DROP CONSTRAINT IF EXISTS advances_refund_within_disbursed');
        }

        Schema::table('advance_settlements', fn (Blueprint $t) => $t->dropColumn('counter_amount'));
        Schema::table('advances', fn (Blueprint $t) => $t->dropColumn(['currency', 'rate', 'rate_date', 'rate_source', 'disbursed_counter', 'refunded_counter']));
        Schema::table('expense_payments', fn (Blueprint $t) => $t->dropColumn('original_amount'));
        Schema::table('expenses', fn (Blueprint $t) => $t->dropColumn(['original_amount', 'original_currency', 'rate', 'rate_date', 'rate_source']));

        Schema::table('expenses', fn (Blueprint $t) => $t->renameColumn('amount', 'amount_gnf'));
        Schema::table('advances', function (Blueprint $t): void {
            $t->renameColumn('amount_requested', 'amount_requested_gnf');
            $t->renameColumn('disbursed', 'disbursed_gnf');
            $t->renameColumn('refunded', 'refunded_gnf');
        });
        Schema::table('advance_settlements', fn (Blueprint $t) => $t->renameColumn('amount', 'amount_gnf'));
        Schema::table('expense_payments', fn (Blueprint $t) => $t->renameColumn('amount', 'amount_gnf'));
        Schema::table('budget_line_allocations', fn (Blueprint $t) => $t->renameColumn('amount', 'amount_gnf'));
        Schema::table('budget_lines', fn (Blueprint $t) => $t->renameColumn('amount', 'amount_gnf'));

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE advances ADD CONSTRAINT advances_refund_within_disbursed CHECK (refunded_gnf <= disbursed_gnf)');
        }

        Schema::table('projects', fn (Blueprint $t) => $t->dropColumn(['currency', 'rate_method']));
    }
};
