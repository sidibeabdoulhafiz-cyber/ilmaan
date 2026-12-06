<?php

namespace App\Models;

use Database\Factories\PartnerMaterialFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * CDC 11.3: a visual for partners to share, with a suggested caption.
 *
 * @property int $id
 * @property string $title
 * @property string $image_path
 * @property string|null $caption
 * @property int $sort_order
 * @property bool $is_published
 */
class PartnerMaterial extends Model
{
    /** @use HasFactory<PartnerMaterialFactory> */
    use HasFactory;

    public const UPLOADS = 'partners';

    protected $fillable = ['title', 'image_path', 'caption', 'sort_order', 'is_published'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'sort_order' => 'integer'];
    }

    public function url(): string
    {
        return Storage::disk('site')->url($this->image_path);
    }
}
