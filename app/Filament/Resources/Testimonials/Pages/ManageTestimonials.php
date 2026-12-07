<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTestimonials extends ManageRecords
{
    protected static string $resource = TestimonialResource::class;

    protected ?string $subheading = 'Les témoignages s’affichent sur l’accueil de l’entité choisie, avec l’accord du client et une fois publiés.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateDataUsing(function (array $data): array {
                abort_unless(TestimonialResource::user()->canAccessEntity((int) $data['entity_id']), 403);
                if (! TestimonialResource::user()->can('portfolio.publish')) {
                    $data['is_published'] = false;
                }

                return $data;
            }),
        ];
    }
}
