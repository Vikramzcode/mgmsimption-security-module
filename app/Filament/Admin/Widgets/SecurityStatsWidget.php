<?php

namespace App\Filament\Admin\Widgets;

use App\Models\LoginAttempt;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SecurityStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $last24Hours = now()->subDay();
        $thisWeek = now()->subWeek();

        $totalUsers = User::count();
        $activeUsers = User::where('is_active', true)->count();
        $lockedUsers = User::where('is_locked', true)->count();

        $failedAttemptstoday = LoginAttempt::where('is_success', false)
            ->where('attempted_at', '>=', $last24Hours)
            ->count();

        $successfulLoginsToday = LoginAttempt::where('is_success', true)
            ->where('attempted_at', '>=', $last24Hours)
            ->count();

        $failedAttemptsWeek = LoginAttempt::where('is_success', false)
            ->where('attempted_at', '>=', $thisWeek)
            ->count();

        return [
            Stat::make('Total Users', $totalUsers)
                ->description('Active accounts')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('info'),

            Stat::make('Active Users', $activeUsers)
                ->description(round(($activeUsers / max($totalUsers, 1)) * 100) . '% of total')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('Locked Accounts', $lockedUsers)
                ->description('Accounts in lockout')
                ->descriptionIcon('heroicon-m-lock-closed')
                ->color('danger'),

            Stat::make('Failed Logins (24h)', $failedAttemptstoday)
                ->description('Security alerts')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('warning'),

            Stat::make('Successful Logins (24h)', $successfulLoginsToday)
                ->description('Legitimate access')
                ->descriptionIcon('heroicon-m-arrow-down-tray')
                ->color('success'),

            Stat::make('Failed Logins (Week)', $failedAttemptsWeek)
                ->description('7-day trend')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('warning'),
        ];
    }
}
