<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExpensePaymentMethod;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Paiement constaté d'une dépense validée (PaymentRecord, CDC v2.5 §5.1).
 *
 * @property string $id
 * @property string $expense_id
 * @property int $amount_gnf
 * @property Carbon $paid_on
 * @property ExpensePaymentMethod $method
 * @property string|null $reference
 * @property string|null $recorded_by
 */
class ExpensePayment extends TenantModel
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount_gnf' => 'integer',
            'paid_on' => 'date',
            'method' => ExpensePaymentMethod::class,
        ];
    }

    /** @return BelongsTo<Expense, $this> */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
