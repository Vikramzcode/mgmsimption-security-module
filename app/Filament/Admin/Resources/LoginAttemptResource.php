<?php

namespace App\Filament\Admin\Resources;

use App\Models\LoginAttempt;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

class LoginAttemptResource extends Resource
{
    protected static ?string $model = LoginAttempt::class;
    protected static ?string $slug = 'login-attempts';
    protected static ?string $navigationIcon = 'heroicon-o-arrow-down-tray';
    protected static string|\UnitEnum|null $navigationGroup = 'Security';
    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('User')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('ip_address')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user_agent')
                    ->label('Browser')
                    ->limit(30)
                    ->tooltip(fn(LoginAttempt $record) => $record->user_agent),

                Tables\Columns\IconColumn::make('is_success')
                    ->boolean()
                    ->label('Success'),

                TextColumn::make('failure_reason')
                    ->label('Reason')
                    ->limit(20)
                    ->badge()
                    ->visible(fn(LoginAttempt $record) => !$record->is_success),

                TextColumn::make('system_info.os')
                    ->label('OS')
                    ->limit(15),

                TextColumn::make('system_info.browser')
                    ->label('Browser')
                    ->limit(15),

                TextColumn::make('attempted_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Filter::make('is_success')
                    ->query(fn(Builder $query) => $query->where('is_success', false))
                    ->label('Failed Attempts Only'),

                Tables\Filters\SelectFilter::make('email')
                    ->multiple()
                    ->searchable()
                    ->options(LoginAttempt::distinct('email')->pluck('email', 'email')),

                Tables\Filters\Filter::make('last_24_hours')
                    ->query(fn(Builder $query) => $query->where('attempted_at', '>=', now()->subDay()))
                    ->label('Last 24 Hours'),

                Tables\Filters\Filter::make('this_week')
                    ->query(fn(Builder $query) => $query->where('attempted_at', '>=', now()->subWeek()))
                    ->label('This Week'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->form([
                        Forms\Components\TextInput::make('email')->disabled(),
                        Forms\Components\TextInput::make('ip_address')->disabled(),
                        Forms\Components\TextInput::make('user_agent')->disabled(),
                        Forms\Components\TextInput::make('is_success')->disabled(),
                        Forms\Components\TextInput::make('failure_reason')->disabled(),
                        Forms\Components\Textarea::make('system_info')->disabled(),
                    ]),
            ])
            ->defaultSort('attempted_at', 'desc')
            ->striped();
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Admin\Resources\LoginAttemptResource\Pages\ListLoginAttempts::class,
        ];
    }
}
