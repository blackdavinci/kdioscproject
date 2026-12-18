<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Mode d'un paiement constaté de dépense (CDC v2.5 §6.6). Le paiement est
 * exécuté hors de KDI OSC. À ne pas confondre avec PaymentMethod (abonnement).
 */
enum ExpensePaymentMethod: string implements HasLabel
{
    case Cheque = 'cheque';
    case Virement = 'virement';
    case Especes = 'especes';
    case MobileMoney = 'mobile_money';

    public function label(): string
    {
        return match ($this) {
            self::Cheque => 'Chèque',
            self::Virement => 'Virement',
            self::Especes => 'Espèces',
            self::MobileMoney => 'Mobile money',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
