<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Raw provider event, logged before any processing (CDC 12).
 *
 * @property int $id
 * @property string $gateway
 * @property string $event
 * @property string $event_key
 * @property bool $signature_valid
 * @property string $payload
 * @property Carbon|null $processed_at
 */
class PaymentEvent extends Model
{
    protected $fillable = ['gateway', 'event', 'event_key', 'signature_valid', 'payload', 'processed_at'];

    protected function casts(): array
    {
        return ['signature_valid' => 'boolean', 'processed_at' => 'datetime'];
    }
}
