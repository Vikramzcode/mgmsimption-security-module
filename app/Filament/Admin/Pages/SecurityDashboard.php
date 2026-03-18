<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Widgets\LoginAttemptsChartWidget;
use App\Filament\Admin\Widgets\LockedAccountsWidget;
use App\Filament\Admin\Widgets\RecentFailedLoginsWidget;
use App\Filament\Admin\Widgets\SecurityStatsWidget;
use Filament\Pages\Page;

class SecurityDashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-shield-check';
    protected static string|\UnitEnum|null $navigationGroup = 'Security';
    protected static ?int $navigationSort = 0;
    protected static string $routePath = 'security-dashboard';
    protected static string $title = 'Security Dashboard';

    protected function getHeaderWidgets(): array
    {
        return [
            SecurityStatsWidget::class,
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            LoginAttemptsChartWidget::class,
            RecentFailedLoginsWidget::class,
            LockedAccountsWidget::class,
        ];
    }
}
