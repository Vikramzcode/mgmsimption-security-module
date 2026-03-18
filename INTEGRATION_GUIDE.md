<?php

/**
 * AdminPanelProvider Update Guide
 * 
 * Add the following to your AdminPanelProvider.php file
 */

// Add at the top with other imports:
use App\Filament\Admin\Pages\SecurityDashboard;
use App\Filament\Admin\Resources\SecuritySettingResource;
use App\Filament\Admin\Resources\UserAccessRuleResource;
use App\Filament\Admin\Resources\LoginAttemptResource;
use App\Filament\Admin\Widgets\SecurityStatsWidget;
use App\Filament\Admin\Widgets\LoginAttemptsChartWidget;
use App\Filament\Admin\Widgets\RecentFailedLoginsWidget;
use App\Filament\Admin\Widgets\LockedAccountsWidget;

// In the panel() method, update:

public function panel(Panel $panel): Panel
{
    return $panel
        // ... existing configuration ...
        
        // Add Security Dashboard page
        ->pages([
            Dashboard::class,
            SecurityDashboard::class,  // ADD THIS
        ])
        
        // Add Security Resources
        ->resources([
            // ... existing resources ...
            SecuritySettingResource::class,
            UserAccessRuleResource::class,
            LoginAttemptResource::class,
        ])
        
        // Add Security Widgets
        ->widgets([
            AccountWidget::class,
            FilamentInfoWidget::class,
            SecurityStatsWidget::class,      // ADD THIS
            LoginAttemptsChartWidget::class, // ADD THIS
            RecentFailedLoginsWidget::class, // ADD THIS
            LockedAccountsWidget::class,     // ADD THIS
        ])
        
        // ... rest of configuration ...
}

// This creates the following Filament navigation structure:
// 📊 Dashboard (main dashboard)
// 🛡️ Security
//   ├─ Security Dashboard (overview with charts & metrics)
//   ├─ Security Settings (configure CAPTCHA, lockout, etc)
//   ├─ User Access Rules (per-user restrictions)
//   ├─ Login Attempts (audit trail)
