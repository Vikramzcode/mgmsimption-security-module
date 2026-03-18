<?php

namespace App\Filament\Admin\Widgets;

use App\Models\LoginAttempt;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentFailedLoginsWidget extends BaseWidget
{
    protected static ?string $heading = 'Recent Failed Login Attempts';
    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                LoginAttempt::query()
                    ->where('is_success', false)
                    ->where('attempted_at', '>=', now()->subDay())
                    ->latest('attempted_at')
                    ->limit(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('ip_address')
                    ->searchable(),

                Tables\Columns\TextColumn::make('failure_reason')
                    ->badge()
                    ->color(fn(LoginAttempt $record) => match($record->failure_reason) {
                        'Invalid credentials' => 'danger',
                        'Account locked' => 'warning',
                        'User not found' => 'danger',
                        default => 'gray'
                    }),

                Tables\Columns\TextColumn::make('system_info.browser')
                    ->label('Browser')
                    ->limit(15),

                Tables\Columns\TextColumn::make('attempted_at')
                    ->dateTime()
                    ->sortable(),
            ]);
    }
}
