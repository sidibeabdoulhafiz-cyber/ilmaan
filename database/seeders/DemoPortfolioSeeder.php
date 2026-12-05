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
 * Local and staging demo only, run by hand: php artisan db:seed --class=DemoPortfolioSeeder.
 * Case studies are marked « (démo) » and use generated colour plates, never real client work.
 */
class DemoPortfolioSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }
        $entity = Entity::query()->where('slug', 'creative')->firstOrFail();
        $demos = [
            ['Identité (démo) A', 'Logo', 'Restauration', [[20, 48, 107], [242, 140, 0]]],
            ['Identité (démo) B', 'Charte graphique', 'Commerce', [[15, 90, 74], [246, 244, 239]]],
            ['Campagne (démo) C', 'Affiche', 'Culture', [[160, 86, 0], [13, 21, 38]]],
            ['Réseaux (démo) D', 'Réseaux sociaux', 'Commerce', [[10, 77, 173], [255, 255, 255]]],
        ];
        foreach ($demos as $i => [$title, $category, $sector, $colors]) {
            if (PortfolioItem::query()->where('entity_id', $entity->id)->where('slug', Str::slug($title))->exists()) {
                continue;
            }
            $item = PortfolioItem::query()->create([
                'entity_id' => $entity->id, 'slug' => Str::slug($title), 'title' => $title, 'client_name' => 'Client de démonstration',
                'category' => $category, 'sector' => $sector, 'realised_on' => now()->subMonths($i + 1)->startOfMonth(),
                'mission' => 'Exemple de fiche réalisation pour vérifier la mise en page. Remplacez-la par une vraie étude de cas.',
                'deliverables' => ['Logo', 'Déclinaisons'], 'client_consent' => true,
            ]);
            $album = $item->albums()->create(['title' => 'Planches', 'layout' => 'mosaic']);
            $paths = [];
            foreach ([[1600, 1200], [1200, 1600], [1600, 900], [1400, 1400]] as $n => [$w, $h]) {
                $paths[] = $this->plate($w, $h, $colors[$n % 2], $colors[($n + 1) % 2]);
            }
            foreach (app(AddPortfolioImages::class)($album, $paths) as $n => $image) {
                $image->update(['alt' => $title.' — planche '.($n + 1)]);
            }
            if ($i === 0) {
                $compare = $item->albums()->create(['title' => 'Avant et après', 'layout' => 'before_after', 'sort_order' => 1]);
                foreach (app(AddPortfolioImages::class)($compare, [$this->plate(1600, 900, [120, 120, 120], [200, 200, 200]), $this->plate(1600, 900, $colors[0], $colors[1])]) as $n => $image) {
                    $image->update(['alt' => $n === 0 ? 'Ancienne version (démo)' : 'Nouvelle version (démo)']);
                }
            }
            app(PublishPortfolioItem::class)($item->fresh());
        }
    }

    /**
     * A flat plate with a circle, saved on the private disk like an upload.
     *
     * @param  array{int, int, int}  $background
     * @param  array{int, int, int}  $shape
     */
    private function plate(int $width, int $height, array $background, array $shape): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, ...$background));
        imagefilledellipse($image, intdiv($width, 2), intdiv($height, 2), intdiv(min($width, $height), 2), intdiv(min($width, $height), 2), (int) imagecolorallocate($image, ...$shape));
        ob_start();
        imagepng($image);
        $path = 'portfolio-uploads/demo-'.Str::random(12).'.png';
        Storage::disk('local')->put($path, (string) ob_get_clean());
        imagedestroy($image);

        return $path;
    }
}
