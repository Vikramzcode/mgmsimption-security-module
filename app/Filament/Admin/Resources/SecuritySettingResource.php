<?php

namespace App\Filament\Admin\Resources;

use App\Models\SecuritySetting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SecuritySettingResource extends Resource
{
    protected static ?string $model = SecuritySetting::class;
    protected static ?string $slug = 'security-settings';
    protected static ?string $navigationIcon = 'heroicon-o-shield-check';
    protected static string|\UnitEnum|null $navigationGroup = 'Security';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Login Security')
                    ->description('Configure login attempt restrictions and CAPTCHA')
                    ->schema([
                        Forms\Components\Toggle::make('captcha_enabled')
                            ->label('Enable CAPTCHA')
                            ->default(true)
                            ->helperText('Show CAPTCHA after failed login attempts'),

                        Forms\Components\TextInput::make('captcha_trigger_attempts')
                            ->label('Failed Attempts Before CAPTCHA')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(20)
                            ->default(3),

                        Forms\Components\TextInput::make('failed_attempts_threshold')
                            ->label('Account Lockout Threshold')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(50)
                            ->default(5)
                            ->helperText('Failed attempts before account lockout'),

                        Forms\Components\TextInput::make('lockout_duration_minutes')
                            ->label('Lockout Duration (Minutes)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(1440)
                            ->default(30),
                    ])->columns(2),

                Forms\Components\Section::make('Session Security')
                    ->description('Configure session and timeout settings')
                    ->schema([
                        Forms\Components\Toggle::make('session_timeout_enabled')
                            ->label('Enable Session Timeout')
                            ->default(true),

                        Forms\Components\TextInput::make('session_timeout_minutes')
                            ->label('Timeout (Minutes)')
                            ->numeric()
                            ->minValue(5)
                            ->maxValue(1440)
                            ->default(60)
                            ->helperText('User will be logged out after inactivity'),

                        Forms\Components\Toggle::make('device_fingerprint_enabled')
                            ->label('Enable Device Fingerprinting')
                            ->helperText('Track and verify user devices'),
                    ])->columns(2),

                Forms\Components\Section::make('Access Control')
                    ->description('Configure global access restrictions')
                    ->schema([
                        Forms\Components\Toggle::make('time_restriction_enabled')
                            ->label('Enable Time Restrictions'),

                        Forms\Components\Toggle::make('ip_whitelist_enabled')
                            ->label('Enable IP Whitelist'),

                        Forms\Components\KeyValue::make('allowed_login_hours')
                            ->label('Allowed Login Hours (JSON)')
                            ->helperText('Example: {"start": "09:00", "end": "18:00"}'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tenant.name')
                    ->label('Tenant')
                    ->sortable(),
                Tables\Columns\IconColumn::make('captcha_enabled')
                    ->boolean(),
                Tables\Columns\IconColumn::make('session_timeout_enabled')
                    ->boolean(),
                Tables\Columns\TextColumn::make('failed_attempts_threshold')
                    ->sortable(),
                Tables\Columns\TextColumn::make('lockout_duration_minutes')
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('captcha_enabled'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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
            'index' => \App\Filament\Admin\Resources\SecuritySettingResource\Pages\ListSecuritySettings::class,
            'edit' => \App\Filament\Admin\Resources\SecuritySettingResource\Pages\EditSecuritySetting::class,
        ];
    }
}
