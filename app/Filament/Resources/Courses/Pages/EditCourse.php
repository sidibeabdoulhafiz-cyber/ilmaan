<?php

namespace App\Filament\Resources\Courses\Pages;

use App\Filament\Components\CoverSection;
use App\Filament\Resources\Courses\CourseResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCourse extends EditRecord
{
    protected static string $resource = CourseResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return CoverSection::store($data, $this->getRecord(), 'courses');
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
