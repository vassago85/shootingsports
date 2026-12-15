<?php

namespace App\Filament\Resources\PartnerSites\Pages;

use App\Filament\Resources\PartnerSites\PartnerSiteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPartnerSites extends ListRecords
{
    protected static string $resource = PartnerSiteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
