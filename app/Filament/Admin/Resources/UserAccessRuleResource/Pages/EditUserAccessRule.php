<?php

namespace App\Filament\Admin\Resources\UserAccessRuleResource\Pages;

use App\Filament\Admin\Resources\UserAccessRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUserAccessRule extends EditRecord
{
    protected static string $resource = UserAccessRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
