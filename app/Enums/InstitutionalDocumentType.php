<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Type de document institutionnel (CDC v2.5 §6.1).
 */
enum InstitutionalDocumentType: string implements HasColor, HasLabel
{
    case Statuts = 'statuts';
    case Agrement = 'agrement';
    case AttestationFiscale = 'attestation_fiscale';
    case AttestationSociale = 'attestation_sociale';
    case ReglementInterieur = 'reglement_interieur';
    case Autre = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::Statuts => 'Statuts',
            self::Agrement => 'Agrément',
            self::AttestationFiscale => 'Attestation fiscale',
            self::AttestationSociale => 'Attestation sociale',
            self::ReglementInterieur => 'Règlement intérieur',
            self::Autre => 'Autre',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Statuts => 'gray',
            self::Agrement => 'primary',
            self::AttestationFiscale => 'info',
            self::AttestationSociale => 'info',
            self::ReglementInterieur => 'gray',
            self::Autre => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            static fn (array $carry, self $case): array => $carry + [$case->value => $case->label()],
            [],
        );
    }
}
