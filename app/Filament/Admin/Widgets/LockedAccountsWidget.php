<?php

namespace App\Filament\Admin\Widgets;

use App\Models\User;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LockedAccountsWidget extends BaseWidget
{
    protected static ?string $heading = 'Locked Accounts';
    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                User::query()
                    ->where('is_locked', true)
                    ->where('locked_until', '>', now())
            )
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->searchable(),

                Tables\Columns\TextColumn::make('failed_login_attempts')
                    ->label('Failed Attempts'),

                Tables\Columns\TextColumn::make('locked_until')
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\TextColumn::make('last_failed_attempt')
                    ->dateTime(),
            ])
            ->actions([
                Tables\Actions\Action::make('unlock')
                    ->label('Unlock Account')
                    ->icon('heroicon-m-lock-open')
                    ->action(function(User $record) {
                        $record->update([
                            'is_locked' => false,
                            'locked_until' => null,
                            'failed_login_attempts' => 0,
                        ]);
                        return true;
                    })
                    ->requiresConfirmation(),
            ]);
    }
}
