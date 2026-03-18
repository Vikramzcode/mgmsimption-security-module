# ✅ Security Module Setup Checklist

## 📋 Pre-Installation Checklist

- [ ] Backup your database
- [ ] Have AdminPanelProvider.php open
- [ ] Have your login controller ready to modify
- [ ] Laravel 10+ installed
- [ ] Filament 3+ installed

---

## Step 1: Run Migrations ⚡

```bash
php artisan migrate
```

**Expected Output:**
```
Migrating: 2026_03_17_100000_create_security_settings_table
Migrated:  2026_03_17_100000_create_security_settings_table
Migrating: 2026_03_17_100001_add_security_fields_to_users
Migrated:  2026_03_17_100001_add_security_fields_to_users
```

**Verify Migration Worked:**
```bash
php artisan tinker
>>> Schema::hasTable('login_attempts')  # Should return true
>>> Schema::hasColumn('users', 'is_locked')  # Should return true
```

**Checklist:**
- [ ] Migrations ran successfully
- [ ] No SQL errors
- [ ] Database has new tables
- [ ] Users table has new columns

---

## Step 2: Update AdminPanelProvider 📊

**File:** `app/Providers/Filament/AdminPanelProvider.php`

### 2a. Add Imports (at top)
```php
use App\Filament\Admin\Pages\SecurityDashboard;
use App\Filament\Admin\Resources\SecuritySettingResource;
use App\Filament\Admin\Resources\UserAccessRuleResource;
use App\Filament\Admin\Resources\LoginAttemptResource;
use App\Filament\Admin\Widgets\SecurityStatsWidget;
use App\Filament\Admin\Widgets\LoginAttemptsChartWidget;
use App\Filament\Admin\Widgets\RecentFailedLoginsWidget;
use App\Filament\Admin\Widgets\LockedAccountsWidget;
```

**Checklist:**
- [ ] All 8 imports added

### 2b. Update panel() Method

Find this section:
```php
->pages([
    Dashboard::class,
])
```

Replace with:
```php
->pages([
    Dashboard::class,
    SecurityDashboard::class,
])
```

**Checklist:**
- [ ] SecurityDashboard added to pages

Find this section (or create if doesn't exist):
```php
->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\Filament\Admin\Resources')
```

After this, add:
```php
->resources([
    SecuritySettingResource::class,
    UserAccessRuleResource::class,
    LoginAttemptResource::class,
])
```

**Checklist:**
- [ ] 3 resources registered

Find this section:
```php
->widgets([
    AccountWidget::class,
    FilamentInfoWidget::class,
])
```

Add these lines:
```php
->widgets([
    AccountWidget::class,
    FilamentInfoWidget::class,
    SecurityStatsWidget::class,
    LoginAttemptsChartWidget::class,
    RecentFailedLoginsWidget::class,
    LockedAccountsWidget::class,
])
```

**Checklist:**
- [ ] 4 widgets added

### 2c. Verify AdminPanelProvider

```bash
php artisan tinker
>>> app(Filament\Manager::class)->getPanel('admin')  # Should load
```

**Checklist:**
- [ ] AdminPanelProvider updates complete
- [ ] No syntax errors
- [ ] Panel loads correctly

---

## Step 3: Update Login Controller 🔐

**File:** `app/Http/Controllers/Auth/LoginController.php` (or your login controller)

### 3a. Add Security Imports
```php
use App\Services\Security\LoginSecurityService;
use App\Services\Security\DeviceFingerprintService;
use App\Models\LoginAttempt;
```

### 3b. Add to Constructor (Dependency Injection)
```php
public function __construct(
    protected LoginSecurityService $loginService,
    protected DeviceFingerprintService $deviceService,
) {}
```

### 3c. Update Login Method
See: `app/Http/Controllers/Auth/SecureLoginController.php`

**Key additions:**
- Check if CAPTCHA required
- Record login attempts
- Lock account on repeated failures
- Reset failed counts on success

**Checklist:**
- [ ] Imports added
- [ ] Security services injected
- [ ] Login method updated
- [ ] CAPTCHA check added
- [ ] Attempt recording added
- [ ] Lockout logic added

---

## Step 4: Configure CAPTCHA (Optional) 🤖

Choose one:

### Option A: Math CAPTCHA (Default - No Setup)
Already works! Math questions, no external service.

**Checklist:**
- [ ] Works out of the box

### Option B: Google reCAPTCHA v3

1. Go to: https://www.google.com/recaptcha/admin
2. Create new site:
   - Domain: yourdomain.com
   - reCAPTCHA version: v3

3. Add to `.env`:
```env
CAPTCHA_PROVIDER=google
RECAPTCHA_KEY=your_site_key_here
RECAPTCHA_SECRET=your_secret_key_here
```

4. Install package:
```bash
composer require google/recaptcha
```

**Checklist:**
- [ ] reCAPTCHA site created
- [ ] Keys added to .env
- [ ] Package installed

### Option C: hCaptcha (Privacy-Focused)

1. Go to: https://dashboard.hcaptcha.com
2. Create new site

3. Add to `.env`:
```env
CAPTCHA_PROVIDER=hcaptcha
HCAPTCHA_KEY=your_key_here
HCAPTCHA_SECRET=your_secret_here
```

**Checklist:**
- [ ] hCaptcha account created
- [ ] Keys added to .env

---

## Step 5: Configure Security Settings (Optional) ⚙️

Update `.env`:
```env
# Required
LOGIN_MAX_FAILED_ATTEMPTS=5          # Lock after N failed attempts
LOGIN_LOCKOUT_MINUTES=30             # Duration of lockout
LOGIN_CAPTCHA_TRIGGER_ATTEMPTS=3     # Show CAPTCHA after N fails

# Session
SESSION_TIMEOUT_MINUTES=60           # Idle timeout
SESSION_REQUIRE_MFA=false            # Enable 2FA (setup later)

# Device Fingerprinting
DEVICE_FINGERPRINT_ENABLED=false     # Track devices
DEVICE_FINGERPRINT_TRUST_ONCE=false

# IP Whitelisting
IP_WHITELIST_ENABLED=false
IP_WHITELIST_IPS=                    # Comma separated

# Access Control
ACCESS_TIME_RESTRICTIONS=false       # Work hours only?
ACCESS_ALLOWED_HOURS=09:00-17:00     # If enabled

# Audit
AUDIT_LOGGING_ENABLED=true
AUDIT_RETENTION_DAYS=90              # Keep logs 90 days
AUDIT_LOG_SUCCESSFUL_LOGINS=true
AUDIT_LOG_FAILED_LOGINS=true
```

**Checklist:**
- [ ] .env configured
- [ ] Values match your policy

---

## Step 6: Test Everything 🧪

### 6a. Login Page Test
- [ ] Visit login page
- [ ] Try wrong password 3 times → Should show CAPTCHA
- [ ] Try wrong password 5 times → Account should lock
- [ ] Wait 30 minutes OR unlock via admin panel
- [ ] Correct credentials → Should login

### 6b. Admin Dashboard Test
- [ ] Go to `/admin/security-dashboard`
- [ ] Should see metrics dashboard
- [ ] Should see charts
- [ ] Should see locked accounts table

### 6c. Admin Resources Test
- [ ] Go to `/admin/security-settings` → Can view/edit
- [ ] Go to `/admin/user-access-rules` → Can create rules
- [ ] Go to `/admin/login-attempts` → Can view attempts

### 6d. Database Test
```bash
php artisan tinker
>>> App\Models\LoginAttempt::count()     # Should have entries
>>> App\Models\SecuritySetting::count()  # Should have 1+
>>> App\Models\User::first()->accessRules  # Should work
```

**Checklist:**
- [ ] Login protection works
- [ ] Dashboard loads
- [ ] All admin resources work
- [ ] Database has data

---

## Step 7: Setup Scheduled Jobs (Optional) ⏰

Add to `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // Clean old login attempts (90+ days)
    $schedule->call(function () {
        app(\App\Services\Security\LoginSecurityService::class)
            ->cleanupOldAttempts(90);
    })->daily()->at('03:00');
}
```

Run scheduler:
```bash
# Development
php artisan schedule:work

# Production - add to cron
# * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

**Checklist:**
- [ ] Scheduled task added (optional)
- [ ] Scheduler running

---

## Step 8: Security Hardening 🛡️

### 8a. Update User Model
```php
// In app/Models/User.php
public function accessRules()
{
    return $this->hasMany(UserAccessRule::class);
}

public function loginAttempts()
{
    return $this->hasMany(LoginAttempt::class);
}

public function devices()
{
    return $this->hasMany(DeviceFingerprint::class);
}
```

**Checklist:**
- [ ] User model relationships added

### 8b. Create Middleware (Optional)
```bash
php artisan make:middleware CheckSecurityRules
```

Add to routes:
```php
Route::middleware(['auth', 'checkSecurityRules'])->group(function () {
    // Protected routes
});
```

**Checklist:**
- [ ] Security middleware created (optional)

---

## Step 9: Documentation Review 📚

Read in order:
1. [ ] `SECURITY_QUICKSTART.md` - Overview
2. [ ] `SECURITY_MODULE.md` - Full features
3. [ ] `DATABASE_SCHEMA.md` - Tables & fields
4. [ ] `INTEGRATION_GUIDE.md` - Setup guide
5. [ ] `ARCHITECTURE.md` - System design

---

## Step 10: Go Live ✅

### Pre-Launch Checklist
- [ ] All migrations ran
- [ ] AdminPanelProvider updated
- [ ] Login controller updated
- [ ] Testing complete
- [ ] Documentation reviewed
- [ ] Enable in .env if disabled
- [ ] Backup database

### Launch Steps
1. [ ] Deploy code to production
2. [ ] Run migrations: `php artisan migrate --force`
3. [ ] Clear cache: `php artisan cache:clear`
4. [ ] Test login page
5. [ ] Test admin dashboard
6. [ ] Monitor for errors

### Post-Launch
- [ ] Monitor dashboard daily
- [ ] Check for locked accounts
- [ ] Review failed attempts
- [ ] Update security settings if needed
- [ ] Keep audit logs

---

## 🎯 Feature Validation Checklist

### Your Requirements → Status

- [ ] ✅ Security page (SecurityDashboard.php)
- [ ] ✅ Access panel (SecuritySettingResource)
- [ ] ✅ User right panel (UserAccessRuleResource)
- [ ] ✅ Time restriction (time_restrictions field)
- [ ] ✅ Category access (allowed_categories field)
- [ ] ✅ Multiple users allowed/not (allow_multiple_sessions)
- [ ] ✅ CAPTCHA after failed attempts (CaptchaService)
- [ ] ✅ Save login details (LoginAttempt model)
- [ ] ✅ Number of attempts (failed_login_attempts)
- [ ] ✅ System information (system_info JSON)
- [ ] ✅ Time tracking (attempted_at timestamp)
- [ ] ✅ Dashboard metrics (SecurityStatsWidget)

---

## 📞 Troubleshooting

### Common Issues

**Issue:** Migrations fail
```bash
# Solution
php artisan migrate:refresh --path=database/migrations/2026_03_17*
```

**Issue:** Admin resources not showing
```bash
# Solution
php artisan filament:cache-components
php artisan cache:clear
```

**Issue:** CAPTCHA not showing
```php
// Check in controller
$loginService->shouldShowCaptcha($email)  # Debug this
```

**Issue:** Dashboard shows no data
```bash
# Solution
php artisan tinker
>>> App\Models\LoginAttempt::create([...])
```

---

## ✨ You're Done! 🎉

Your security system is ready:
- ✅ Login protection
- ✅ Account lockout
- ✅ CAPTCHA
- ✅ Access control
- ✅ Dashboard
- ✅ Audit trail

---

**Date:** March 17, 2026
**Status:** Ready for Setup
**Expected Time:** 30-45 minutes
