<?php

namespace App\Filament\Resources\RouteStationResource\Pages;

use App\Filament\Resources\RouteStationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRouteStation extends EditRecord
{
    protected static string $resource = RouteStationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
