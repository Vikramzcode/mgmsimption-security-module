<?php

namespace App\Filament\Admin\Resources\SecuritySettingResource\Pages;

use App\Filament\Admin\Resources\SecuritySettingResource;
use Filament\Resources\Pages\ListRecords;

class ListSecuritySettings extends ListRecords
{
    protected static string $resource = SecuritySettingResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
