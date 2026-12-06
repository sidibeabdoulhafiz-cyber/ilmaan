<?php

namespace App\Filament\Resources\PaymentProofs\Pages;

use App\Filament\Resources\PaymentProofs\PaymentProofResource;
use Filament\Resources\Pages\ListRecords;

class ListPaymentProofs extends ListRecords
{
    protected static string $resource = PaymentProofResource::class;

    protected ?string $subheading = 'Paiements par transfert Mobile Money (solution de secours). Vérifiez chaque transfert sur le compte avant de l’accepter. Les numéros affichés aux clients se règlent dans Entités → ILMAAN → Contenus du site → Paiement par transfert.';
}
