<?php

namespace App\Http\Controllers;

use App\Enums\EntityStatus;
use App\Models\BriefTemplate;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Form;
use App\Models\LegalPage;
use App\Models\Pack;
use App\Models\Page;
use App\Models\PortfolioItem;
use App\Models\Post;
use Carbon\CarbonInterface;
use Illuminate\Http\Response;

/**
 * CDC 5: robots.txt and sitemaps, built from the database on each request (always current, no file to regenerate).
 * Only public, published pages are listed; hidden entities are left out.
 */
class SeoController extends Controller
{
    /** Never index a non-production copy (recette, local); in production keep private areas out. */
    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /espace', 'Disallow: /validation', 'Disallow: /paiement-test', 'Disallow: /livewire', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function index(): Response
    {
        $sitemaps = Entity::query()->publiclyListed()->get()->map(fn (Entity $entity) => [
            'loc' => route('sitemap.entity', $entity->slug),
            'lastmod' => $entity->updated_at,
        ]);

        return $this->xml(view('seo.sitemap-index', ['sitemaps' => $sitemaps])->render());
    }

    public function entity(string $entitySlug): Response
    {
        $entity = Entity::query()->publiclyListed()->where('slug', $entitySlug)->firstOrFail();

        return $this->xml(view('seo.sitemap', ['urls' => $this->urlsFor($entity)])->render());
    }

    /** @return array<int, array{loc: string, lastmod: CarbonInterface|null}> */
    private function urlsFor(Entity $entity): array
    {
        $urls = [['loc' => url($entity->publicPath()), 'lastmod' => $entity->updated_at]];
        if ($entity->status === EntityStatus::ComingSoon) {
            return $urls; // waiting page only
        }

        foreach (Page::query()->live()->where('entity_id', $entity->id)->get() as $page) {
            $page->setRelation('entity', $entity);
            $urls[] = ['loc' => $page->publicUrl(), 'lastmod' => $page->updated_at];
        }

        foreach (Pack::query()->published()->where('entity_id', $entity->id)->get() as $pack) {
            $pack->setRelation('entity', $entity);
            $urls[] = ['loc' => $pack->publicUrl(), 'lastmod' => $pack->updated_at];
        }

        $items = PortfolioItem::query()->published()->where('entity_id', $entity->id)->get();
        if ($items->isNotEmpty()) {
            $urls[] = ['loc' => url($entity->slug.'/portfolio'), 'lastmod' => $items->max('updated_at')];
            foreach ($items as $item) {
                $item->setRelation('entity', $entity);
                $urls[] = ['loc' => $item->publicUrl(), 'lastmod' => $item->updated_at];
            }
        }

        // CDC 5: courses and the « Conseils » articles are listed too.
        foreach (Course::query()->published()->where('entity_id', $entity->id)->get() as $course) {
            $course->setRelation('entity', $entity);
            $urls[] = ['loc' => $course->publicUrl(), 'lastmod' => $course->updated_at];
        }

        $posts = Post::query()->published()->where('entity_id', $entity->id)->get();
        if ($posts->isNotEmpty()) {
            $urls[] = ['loc' => route('posts.index', $entity->slug), 'lastmod' => $posts->max('updated_at')];
            foreach ($posts as $post) {
                $post->setRelation('entity', $entity);
                $urls[] = ['loc' => $post->publicUrl(), 'lastmod' => $post->updated_at];
            }
        }

        if (! $entity->is_portal && BriefTemplate::query()->active()->where('entity_id', $entity->id)->exists()) {
            $urls[] = ['loc' => url($entity->slug.'/brief'), 'lastmod' => null];
        }

        foreach (Form::query()->active()->where('entity_id', $entity->id)->get() as $form) {
            $form->setRelation('entity', $entity);
            $urls[] = ['loc' => $form->publicUrl(), 'lastmod' => $form->updated_at];
        }

        // Legal pages: the group ones in the portal sitemap; an entity lists only its own additions.
        $pages = LegalPage::query()->where('entity_id', $entity->is_portal ? null : $entity->id)->get();
        foreach ($pages as $page) {
            if ($version = $page->currentVersion()) {
                $urls[] = ['loc' => LegalPage::urlFor($page->key, $entity->is_portal ? null : $entity), 'lastmod' => $version->published_at];
            }
        }

        return $urls;
    }

    private function xml(string $body): Response
    {
        return response($body, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
