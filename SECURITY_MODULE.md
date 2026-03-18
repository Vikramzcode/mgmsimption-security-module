# Security Module Documentation

## Overview
This comprehensive security module provides enterprise-grade protection for multi-tenant SaaS applications with:
- **Login attempt tracking & CAPTCHA** on failed attempts
- **Account lockout system** with configurable thresholds
- **User access control** with time/IP restrictions
- **Device fingerprinting** for trusted device management
- **Multi-factor authentication** (MFA) ready
- **Complete audit trail** of all security events
- **Security dashboard** with real-time metrics

---

## Features Implemented

### 1. Login Security
📊 **Tracks all login attempts** (success/failure)
- Records: email, IP, user agent, system info (OS, browser)
- CAPTCHA triggers after configurable failed attempts (default: 3)
- Account lockout after configurable threshold (default: 5 failures)
- Lockout duration: configurable (default: 30 minutes)
- Auto-unlock: accounts unlock automatically after lockout expires

**Database:**
- `login_attempts` - tracks every login attempt
- Added fields to `users`: `failed_login_attempts`, `is_locked`, `locked_until`

---

### 2. User Access Control Rules
🔐 **Per-user security policies**
- IP address whitelisting
- Time-based access restrictions (by day/hour)
- Category-based access control
- Multiple vs. single session limits
- MFA requirement per user

**Database:**
- `user_access_rules` - define restrictions per user

**Example Usage:**
```php
$rule = $user->accessRules()->first();
$rule->isIpAllowed('192.168.1.1');  // Check IP
$rule->isAccessAllowedAtTime();      // Check time
$rule->canAccessCategory('admin');   // Check category
```

---

### 3. Account Lockout & Unlock
🔒 **Automatic lockout system**
- Track failed attempts in real-time
- Lock account after threshold
- Store lockout expiration time
- Dashboard widget to manage locked accounts
- One-click unlock from security dashboard

---

### 4. Device Fingerprinting
📱 **Trust & recognize devices**
- SHA-256 fingerprint of device (OS, browser, IP, user agent)
- Mark devices as "trusted"
- Require MFA on untrusted devices
- Device management panel for users

**Database:**
- `device_fingerprints` - stores unique device identifiers

---

### 5. Multi-Factor Authentication (MFA) Ready
🔑 **MFA infrastructure**
- `require_mfa` flag per user
- `mfa_method` storage (TOTP, SMS, Email)
- `mfa_secret` encrypted storage
- Ready for implementation of TOTP (Time-based OTP)

---

### 6. Security Audit Logs
📝 **Complete audit trail**
- Action: what happened
- Resource: what was affected
- Old/New values: what changed
- User: who did it
- IP + User Agent: where from
- Success/failure status

**Database:**
- `security_audit_logs` - immutable audit trail

---

### 7. Security Dashboard
📊 **Admin overview with real-time metrics**
- **Total users** & active user percentage
- **Locked accounts** (with one-click unlock)
- **Failed login attempts** (24h & 7-day)
- **Successful logins** (24h)
- **Login trends chart** (7-day history)
- **Recent failed attempts** table
- **Locked accounts** management table

---

## Configuration

### Environment Variables
```env
# CAPTCHA
CAPTCHA_PROVIDER=math              # 'math', 'google', 'hcaptcha'
CAPTCHA_ENABLED=true

# reCAPTCHA (Google)
RECAPTCHA_KEY=your_site_key
RECAPTCHA_SECRET=your_secret_key

# hCaptcha
HCAPTCHA_KEY=your_site_key
HCAPTCHA_SECRET=your_secret

# Login Security
LOGIN_MAX_FAILED_ATTEMPTS=5
LOGIN_LOCKOUT_MINUTES=30
LOGIN_CAPTCHA_TRIGGER_ATTEMPTS=3

# Session
SESSION_TIMEOUT_MINUTES=60
SESSION_REQUIRE_MFA=false

# Device Fingerprinting
DEVICE_FINGERPRINT_ENABLED=false
DEVICE_FINGERPRINT_TRUST_ONCE=false

# IP Whitelist
IP_WHITELIST_ENABLED=false
IP_WHITELIST_IPS=192.168.1.1,10.0.0.1

# Access Control
ACCESS_TIME_RESTRICTIONS=false
ACCESS_ALLOWED_HOURS=09:00-17:00

# Audit
AUDIT_LOGGING_ENABLED=true
AUDIT_RETENTION_DAYS=90
AUDIT_LOG_SUCCESSFUL_LOGINS=true
AUDIT_LOG_FAILED_LOGINS=true
```

---

## Installation Steps

### 1. Run Migrations
```bash
php artisan migrate
```

Creates tables:
- `security_settings`
- `login_attempts`
- `user_access_rules`
- `device_fingerprints`
- `security_audit_logs`
- Adds fields to `users`

### 2. Update AdminPanelProvider
Add to the panel configuration:
```php
->pages([
    \App\Filament\Admin\Pages\SecurityDashboard::class,
])
->resources([
    \App\Filament\Admin\Resources\SecuritySettingResource::class,
    \App\Filament\Admin\Resources\UserAccessRuleResource::class,
    \App\Filament\Admin\Resources\LoginAttemptResource::class,
])
->widgets([
    \App\Filament\Admin\Widgets\SecurityStatsWidget::class,
])
```

### 3. Register Services (Optional)
Bind services in `AppServiceProvider`:
```php
$this->app->singleton(LoginSecurityService::class);
$this->app->singleton(AccessControlService::class);
$this->app->singleton(DeviceFingerprintService::class);
```

---

## Usage Examples

### Login Attempt Tracking
```php
use App\Services\Security\LoginSecurityService;

$loginService = new LoginSecurityService();

// Record failed attempt
if (!Auth::attempt($credentials)) {
    $user = User::where('email', $email)->first();
    $loginService->recordFailedAttempt($user, request()->ip());
    
    // Check if still locked
    if ($loginService->isAccountLocked($user)) {
        return redirect()->back()->with('error', 'Account locked');
    }
}

// Check CAPTCHA need
if ($loginService->shouldShowCaptcha($email)) {
    return response()->json(['requires_captcha' => true]);
}

// Successful login
$loginService->recordLoginAttempt($email, true, request()->ip(), request()->userAgent());
$loginService->resetFailedAttempts($user);
```

### Access Control
```php
use App\Services\Security\AccessControlService;

$accessControl = new AccessControlService();

// Check if user can access
$access = $accessControl->canUserAccess($user, request()->ip(), 'admin');
if (!$access['allowed']) {
    abort(403, $access['reason']);
}

// Check session limits
if (!$accessControl->canStartNewSession($user)) {
    return redirect()->back()->with('error', 'Max sessions reached');
}

// Get accessible categories
$categories = $accessControl->getAccessibleCategories($user);
```

### Device Fingerprinting
```php
use App\Services\Security\DeviceFingerprintService;

$deviceService = new DeviceFingerprintService();

// Check if device is trusted
if (!$deviceService->isTrustedDevice($user)) {
    // Require MFA or verification
    return redirect()->route('verify-device');
}

// Trust current device
$deviceService->trustDevice($user);

// Get trusted devices
$devices = $deviceService->getTrustedDevices($user);
```

### Audit Logging
```php
use App\Models\SecurityAuditLog;

// Log a security action
SecurityAuditLog::log(
    user: Auth::user(),
    action: 'permission_changed',
    resourceType: 'User',
    resourceId: $user->id,
    oldValues: ['role' => 'user'],
    newValues: ['role' => 'admin'],
    success: true
);
```

---

## Filament Admin Panel

### Available Resources

#### 1. Security Settings (⚙️ Settings)
- Configure CAPTCHA (enable/trigger threshold)
- Set failed attempt threshold
- Configure lockout duration
- Enable session timeout
- Time-based restrictions
- IP whitelisting

#### 2. User Access Rules (🔐 Access Control)
- Per-user restrictions
- IP whitelisting
- Time restrictions (by day/hour)
- Category access limits
- Session concurrency limits
- MFA requirements

#### 3. Login Attempts (📊 Audit)
- View all login attempts
- Filter by success/failure
- Filter by date range
- View OS, browser, IP info
- Search by email

#### 4. Security Dashboard (🛡️ Dashboard)
- Real-time metrics
- Failed attempt trends
- Locked account management
- One-click account unlock

---

## Security Best Practices

1. **CAPTCHA**: Enable after 3 failed attempts
2. **Lockout**: 5 failed attempts = 30-minute lockout
3. **Sessions**: 60-minute idle timeout
4. **Audit**: Keep logs for 90 days minimum
5. **Device Trust**: Require MFA for new devices
6. **Time Restrictions**: Use for sensitive operations
7. **IP Whitelist**: Enable for admin users
8. **Clean Old Logs**: Run `php artisan schedule:run` for cleanup

---

## API Endpoints (Ready to Add)

```
GET  /api/security/status              # Current session security status
GET  /api/security/devices             # List trusted devices
POST /api/security/devices/trust       # Trust current device
DELETE /api/security/devices/{id}      # Revoke device trust
POST /api/security/unlock-mfa          # Unlock with MFA
GET  /api/security/access-rules        # Get user access rules
```

---

## CAPTCHA Options

### 1. Math CAPTCHA (Default - No Dependencies)
Simple math question - no external service needed

### 2. Google reCAPTCHA v3
```bash
composer require google/recaptcha
```
Invisible, JavaScript-based, score-based

### 3. hCaptcha Privacy-Focused
```bash
# Configure only via environment variables
```
Privacy-respecting alternative to Google

---

## Next Steps

1. ✅ Run migrations
2. ✅ Update `AdminPanelProvider`
3. ⏳ Configure environment variables
4. ⏳ Add CAPTCHA provider (if not using math)
5. ⏳ Add to login controller
6. ⏳ Test security flows

---

## Support & Customization

All services use **dependency injection** and are **fully customizable**:
- Extend services
- Override validators
- Implement custom CAPTCHA
- Add additional security checks

---

Generated: March 17, 2026
