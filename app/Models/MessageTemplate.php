<?php

namespace App\Models;

use Database\Factories\MessageTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * CDC 13: a reusable message (newsletter, offer, review request…), copied into a campaign and edited there.
 *
 * @property int $id
 * @property string $name
 * @property string $subject
 * @property string $body
 * @property string|null $button_label
 * @property string|null $button_url
 */
class MessageTemplate extends Model
{
    /** @use HasFactory<MessageTemplateFactory> */
    use HasFactory;

    protected $fillable = ['name', 'subject', 'body', 'button_label', 'button_url'];
}
