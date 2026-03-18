<?php

namespace App\Filament\Admin\Resources;

use App\Models\UserAccessRule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class UserAccessRuleResource extends Resource
{
    protected static ?string $model = UserAccessRule::class;
    protected static ?string $slug = 'user-access-rules';
    protected static ?string $navigationIcon = 'heroicon-o-lock-closed';
    protected static string|\UnitEnum|null $navigationGroup = 'Security';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Basic Information')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->relationship('user', 'name')
                            ->required()
                            ->searchable(),

                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Textarea::make('description')
                            ->maxLength(500),
                    ]),

                Forms\Components\Section::make('IP Address Restrictions')
                    ->schema([
                        Forms\Components\TagsInput::make('allowed_ip_addresses')
                            ->label('Allowed IP Addresses')
                            ->helperText('Leave empty to allow all IPs'),
                    ]),

                Forms\Components\Section::make('Time Restrictions')
                    ->schema([
                        Forms\Components\KeyValue::make('time_restrictions')
                            ->label('Access Times by Day')
                            ->helperText('JSON format: {"monday": {"start": "09:00", "end": "17:00"}}'),
                    ]),

                Forms\Components\Section::make('Category Restrictions')
                    ->schema([
                        Forms\Components\TagsInput::make('allowed_categories')
                            ->label('Allowed Categories')
                            ->helperText('Leave empty for all categories'),
                    ]),

                Forms\Components\Section::make('Session Management')
                    ->schema([
                        Forms\Components\Toggle::make('allow_multiple_sessions')
                            ->label('Allow Multiple Concurrent Sessions')
                            ->default(true),

                        Forms\Components\TextInput::make('max_concurrent_sessions')
                            ->label('Maximum Concurrent Sessions')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10)
                            ->default(1)
                            ->visible(fn(callable $get) => $get('allow_multiple_sessions')),
                    ]),

                Forms\Components\Section::make('Multi-Factor Authentication')
                    ->schema([
                        Forms\Components\Toggle::make('require_mfa')
                            ->label('Require MFA for This User')
                            ->helperText('User must use MFA to login'),
                    ]),

                Forms\Components\Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->searchable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),

                Tables\Columns\IconColumn::make('require_mfa')
                    ->boolean()
                    ->label('MFA Required'),

                Tables\Columns\TextColumn::make('max_concurrent_sessions')
                    ->label('Max Sessions'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active'),
                Tables\Filters\TernaryFilter::make('require_mfa'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Admin\Resources\UserAccessRuleResource\Pages\ListUserAccessRules::class,
            'create' => \App\Filament\Admin\Resources\UserAccessRuleResource\Pages\CreateUserAccessRule::class,
            'edit' => \App\Filament\Admin\Resources\UserAccessRuleResource\Pages\EditUserAccessRule::class,
        ];
    }
}
