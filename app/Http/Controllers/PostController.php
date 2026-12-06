<?php

namespace App\Http\Controllers;

use App\Models\Entity;
use App\Models\Post;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** CDC 5: the « Conseils » blog of an entity and its articles. */
class PostController extends Controller
{
    public function __construct(private readonly CurrentEntity $current) {}

    public function index(Request $request, string $entitySlug): View
    {
        $entity = $this->current->fromRequest($request, $entitySlug);

        return view('public.blog.index', [
            ...$this->shared($entity),
            'posts' => Post::query()->published()->where('entity_id', $entity->id)->with('entity')->paginate(12),
        ]);
    }

    public function show(Request $request, string $entitySlug, string $postSlug): View
    {
        $entity = $this->current->fromRequest($request, $entitySlug);
        $post = Post::query()->published()->where('entity_id', $entity->id)->where('slug', $postSlug)->with('entity', 'author')->firstOrFail();

        return view('public.blog.show', [...$this->shared($entity), 'post' => $post, 'related' => $post->related()]);
    }

    /** @return array{entity: Entity, settings: EntitySettings, entities: Collection<int, Entity>, portal: Entity} */
    private function shared(Entity $entity): array
    {
        return [
            'entity' => $entity,
            'settings' => new EntitySettings($entity),
            'entities' => Entity::query()->publiclyListed()->get(),
            'portal' => $this->current->portal(),
        ];
    }
}
