<?php

namespace App\Filament\Resources\PiketSubmissionResource\Pages;

use App\Filament\Resources\PiketSubmissionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPiketSubmissions extends ListRecords
{
    protected static string $resource = PiketSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
