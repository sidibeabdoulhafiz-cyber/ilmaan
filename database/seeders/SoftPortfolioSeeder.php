<?php

namespace Database\Seeders;

use App\Actions\Portfolio\AddPortfolioImages;
use App\Actions\Portfolio\PublishPortfolioItem;
use App\Models\Entity;
use App\Models\PortfolioItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Real ILMAAN Soft work, confirmed by the owner (05/12/2026): screenshots of the live platforms.
 * Never overwrites a case study already edited in the admin.
 */
class SoftPortfolioSeeder extends Seeder
{
    private const ASSETS = __DIR__.'/assets/portfolio/';

    public function run(): void
    {
        $entity = Entity::query()->where('slug', 'soft')->first();
        if ($entity === null) {
            return;
        }

        foreach (self::caseStudies() as $study) {
            if (PortfolioItem::query()->where('entity_id', $entity->id)->where('slug', $study['slug'])->exists()) {
                continue;
            }
            $item = PortfolioItem::query()->create([
                ...collect($study)->except('images')->all(),
                'entity_id' => $entity->id,
                'client_consent' => true,
            ]);
            $album = $item->albums()->create(['title' => 'Écrans', 'layout' => 'mosaic']);
            $images = app(AddPortfolioImages::class)($album, array_map(self::upload(...), array_keys($study['images'])));
            foreach ($images as $n => $image) {
                $image->update(['alt' => array_values($study['images'])[$n]]);
            }
            app(PublishPortfolioItem::class)($item->fresh());
        }
    }

    /** @return list<array<string, mixed>> */
    private static function caseStudies(): array
    {
        return [
            [
                'slug' => 'plateforme-coffaci',
                'title' => 'Plateforme du COFFACI',
                'client_name' => 'COFFACI',
                'category' => 'Site web',
                'sector' => 'Sport et institutions',
                'mission' => "Le COFFACI organise chaque année les Foulées des Forces Armées de Côte d'Ivoire, pour renforcer le lien entre l'Armée et la Nation par le sport.\n\nILMAAN Soft a conçu et développé sa plateforme : présentation du comité, de sa mission et de ses valeurs, actualités des éditions, galerie et contact.\n\nEn ligne : www.coffaci.com",
                'deliverables' => ['Conception et développement du site', 'Actualités', 'Galerie', 'Pages de présentation', 'Formulaire de contact', 'Version mobile'],
                'tags' => ['Site web', 'Sport'],
                'seo_description' => "La plateforme du COFFACI, organisateur des Foulées des Forces Armées de Côte d'Ivoire, conçue et développée par ILMAAN Soft.",
                'images' => [
                    'coffaci.jpg' => "Plateforme du COFFACI : page d'accueil « Faire du sport un terrain commun entre l'Armée et la Nation »",
                    'coffaci-actualites.jpg' => 'Plateforme du COFFACI : page des actualités des Foulées des Forces Armées',
                    'coffaci-mobile.jpg' => "Plateforme du COFFACI : page d'accueil sur téléphone",
                ],
            ],
            [
                'slug' => 'plateforme-mondialito-sports',
                'title' => 'Plateforme de Mondialito Sports',
                'client_name' => 'Mondialito Sports',
                'category' => 'Plateforme web',
                'sector' => 'Médias et sport',
                'mission' => "Mondialito Sports est un média qui fait vivre le sport en Côte d'Ivoire, en Afrique et dans le monde, et organise ses propres compétitions.\n\nILMAAN Soft a conçu et développé sa plateforme : actualités par discipline, alertes de publication, pages des tournois, inscription des équipes et paiement en ligne, espace membre.\n\nEn ligne : www.mondialitosports.com",
                'deliverables' => ['Conception et développement de la plateforme', 'Actualités par discipline', 'Alertes de publication', 'Gestion des tournois', 'Inscription et paiement en ligne des équipes', 'Espace membre', 'Version mobile'],
                'tags' => ['Plateforme web', 'Sport', 'Média'],
                'seo_description' => 'La plateforme du média sportif Mondialito Sports, avec ses tournois et l’inscription en ligne des équipes, conçue et développée par ILMAAN Soft.',
                'images' => [
                    'mondialito.jpg' => "Plateforme Mondialito Sports : page d'accueil avec l'article à la une",
                    'mondialito-tournois.jpg' => 'Plateforme Mondialito Sports : page des tournois avec les inscriptions ouvertes',
                    'mondialito-mobile.jpg' => "Plateforme Mondialito Sports : page d'accueil sur téléphone",
                ],
            ],
        ];
    }

    /** Copies a bundled screenshot to the private disk, like an upload. */
    private static function upload(string $file): string
    {
        $path = 'portfolio-uploads/'.Str::random(12).'-'.$file;
        Storage::disk('local')->put($path, (string) file_get_contents(self::ASSETS.$file));

        return $path;
    }
}
