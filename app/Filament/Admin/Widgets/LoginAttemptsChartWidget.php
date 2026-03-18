<?php

namespace App\Filament\Admin\Widgets;

use App\Models\LoginAttempt;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class LoginAttemptsChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Login Attempts (7 Days)';
    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $data = LoginAttempt::selectRaw('DATE(attempted_at) as date')
            ->selectRaw('SUM(CASE WHEN is_success = 1 THEN 1 ELSE 0 END) as successful')
            ->selectRaw('SUM(CASE WHEN is_success = 0 THEN 1 ELSE 0 END) as failed')
            ->where('attempted_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $dates = [];
        $successful = [];
        $failed = [];

        foreach ($data as $point) {
            $dates[] = $point->date;
            $successful[] = $point->successful;
            $failed[] = $point->failed;
        }

        return [
            'labels' => $dates,
            'datasets' => [
                [
                    'label' => 'Successful Logins',
                    'data' => $successful,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'tension' => 0.4,
                ],
                [
                    'label' => 'Failed Logins',
                    'data' => $failed,
                    'borderColor' => '#ef4444',
                    'backgroundColor' => 'rgba(239, 68, 68, 0.1)',
                    'tension' => 0.4,
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
