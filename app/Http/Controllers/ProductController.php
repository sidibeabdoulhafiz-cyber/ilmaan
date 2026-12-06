<?php

namespace App\Http\Controllers;

use App\Models\DigitalProduct;
use App\Models\Entity;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** CDC 9.3: the public page of a digital product. */
class ProductController extends Controller
{
    public function __construct(private readonly CurrentEntity $current) {}

    public function show(Request $request, string $entitySlug, string $productSlug): View
    {
        $entity = $this->current->fromRequest($request, $entitySlug);
        $product = DigitalProduct::query()->published()->where('entity_id', $entity->id)->where('slug', $productSlug)
            ->with('entity')->firstOrFail();

        return view('public.product', [
            'entity' => $entity,
            'settings' => new EntitySettings($entity),
            'entities' => Entity::query()->publiclyListed()->get(),
            'portal' => $this->current->portal(),
            'product' => $product,
        ]);
    }
}
