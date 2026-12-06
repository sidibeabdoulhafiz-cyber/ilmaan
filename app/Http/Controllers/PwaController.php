<?php

namespace App\Http\Controllers;

use App\Support\AppIcon;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** CDC 7, 13.2: one installable app for the whole site (manifest, icons, offline page). */
class PwaController extends Controller
{
    public function manifest(CurrentEntity $current): JsonResponse
    {
        $entity = $current->portal();
        $settings = new EntitySettings($entity);

        return response()->json([
            'name' => $entity->name,
            'short_name' => $settings->get('header.logo_text', $entity->name),
            'description' => $settings->get('seo.description') ?: $settings->get('signature'),
            'lang' => 'fr',
            'start_url' => '/?source=app',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => (string) $settings->get('theme.primary', '#1d5eb8'),
            'icons' => collect(AppIcon::SIZES)->map(fn (int $size): array => [
                'src' => route('pwa.icon', $size), 'sizes' => $size.'x'.$size, 'type' => 'image/png', 'purpose' => 'any maskable',
            ])->all(),
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function icon(CurrentEntity $current, int $size): Response
    {
        abort_unless(in_array($size, AppIcon::SIZES, true), 404);
        $entity = $current->portal();

        return response(AppIcon::png($entity, new EntitySettings($entity), $size), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function offline(): View
    {
        return view('pwa.offline');
    }
}
