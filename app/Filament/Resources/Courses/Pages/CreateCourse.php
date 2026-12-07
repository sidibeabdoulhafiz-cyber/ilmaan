<?php

namespace App\Filament\Resources\Courses\Pages;

use App\Filament\Components\CoverSection;
use App\Filament\Resources\Courses\CourseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCourse extends CreateRecord
{
    protected static string $resource = CourseResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return CoverSection::store($data, null, 'courses');
    }
}
