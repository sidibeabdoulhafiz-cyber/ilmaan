<?php

namespace App\Http\Controllers;

use App\Models\Entity;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use App\Support\Guide;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** The user guides, readable on the site and downloadable as PDF (D063). The team guide needs a team sign-in. */
class GuideController extends Controller
{
    public function __construct(private readonly CurrentEntity $current) {}

    public function show(Request $request): View
    {
        $entity = $this->current->fromRequest($request);

        return view('public.guide', [
            ...Guide::render(Guide::CLIENT),
            'entity' => $entity,
            'settings' => new EntitySettings($entity),
            'entities' => Entity::query()->publiclyListed()->get(),
            'portal' => $this->current->portal(),
            'updatedAt' => Guide::updatedAt(Guide::CLIENT),
        ]);
    }

    public function clientPdf(): Response
    {
        return $this->pdf(Guide::CLIENT, 'Guide d’utilisation', 'guide-utilisation-ilmaan.pdf');
    }

    public function adminPdf(): Response
    {
        return $this->pdf(Guide::ADMIN, 'Guide du back-office', 'guide-back-office-ilmaan.pdf');
    }

    private function pdf(string $name, string $title, string $filename): Response
    {
        return Pdf::loadView('pdf.guide', [...Guide::render($name), 'title' => $title, 'updatedAt' => Guide::updatedAt($name)])
            ->download($filename);
    }
}
