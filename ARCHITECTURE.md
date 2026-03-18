# Security Module Architecture

## System Architecture Diagram

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         USER LOGIN FLOW                                  │
├─────────────────────────────────────────────────────────────────────────┤

  User Browser
       │
       ├──→ [1] Submit credentials
       │    (email, password)
       │
       ↓
┌──────────────────────────┐
│  Login Controller         │
│  (SecureLoginController)  │
└────────┬─────────────────┘
         │
         ├──→ Check Account Status
         │    User::where('email', $email)->first()
         │
         ├──→ Check If Locked?
         │    LoginSecurityService::isAccountLocked()
         │    └─→ Query: checked_until > now()
         │
         ├──→ Should Show CAPTCHA?
         │    LoginSecurityService::shouldShowCaptcha($email)
         │    └─→ Count failed attempts in last 30 minutes
         │
         ├──→ Validate CAPTCHA (if shown)
         │    CaptchaService::validateCaptcha($token)
         │    └─→ Math | Google | hCaptcha
         │
         ├──→ Authenticate
         │    Auth::attempt($credentials)
         │
         ├─ SUCCESS ──────────→ Record Success
         │                      LoginAttempt::create([
         │                          'email' => $email,
         │                          'is_success' => true,
         │                          'ip_address' => request()->ip(),
         │                          'system_info' => {...}
         │                      ])
         │                      Reset failed attempts
         │                      Update last_login_at
         │                      ↓
         │                      Redirect to dashboard
         │
         └─ FAILURE ─────────→ Record Failure
                              LoginSecurityService::recordFailedAttempt($user)
                              ├─→ Increment: failed_login_attempts
                              ├─→ Update: last_failed_attempt
                              ├─→ If ≥ 5: Lock for 30 mins
                              └─→ Log: LoginAttempt (failed)
                                      Database entry saved


┌─────────────────────────────────────────────────────────────────────────┐
│                      ACCESS CONTROL FLOW                                 │
├─────────────────────────────────────────────────────────────────────────┤

  User Requests Resource
       │
       ↓
┌────────────────────────────────────┐
│  AccessControlService              │
│  canUserAccess($user, $ip, $cat)   │
└────────┬─────────────────────────────┘
         │
         ├─→ [1] Check is_active?
         │   └─ NO → Deny (inactive account)
         │
         ├─→ [2] Check IP whitelist
         │   From: UserAccessRule::allowed_ip_addresses
         │   └─ NO → Deny (IP not allowed)
         │
         ├─→ [3] Check time restrictions
         │   From: UserAccessRule::time_restrictions
         │   Parse: {"monday": {"start": "09:00", "end": "17:00"}}
         │   Current time within range?
         │   └─ NO → Deny (outside work hours)
         │
         ├─→ [4] Check category access
         │   From: UserAccessRule::allowed_categories
         │   User requesting 'admin' category?
         │   └─ NO → Deny (no category permission)
         │
         ├─→ [5] Check session limit
         │   Count active sessions from UserSession
         │   vs max_concurrent_sessions
         │   └─ Over limit? → Deny
         │
         ├─ ALL PASSED ──→ ✅ ALLOW
         └─ ANY FAILED ──→ ❌ DENY (with reason)


┌─────────────────────────────────────────────────────────────────────────┐
│                    DATA MODELS & RELATIONSHIPS                            │
├─────────────────────────────────────────────────────────────────────────┤

User (existing)
  ├─ id, name, email, password
  ├─ NEW: is_locked, locked_until
  ├─ NEW: failed_login_attempts
  ├─ NEW: category (admin|manager|user|guest)
  ├─ NEW: require_mfa
  │
  ├─ hasMany: LoginAttempt
  ├─ hasMany: UserAccessRule
  ├─ hasMany: DeviceFingerprint
  └─ hasMany: SecurityAuditLog


SecuritySetting
  ├─ tenant_id (nullable = global)
  ├─ captcha_enabled (bool)
  ├─ failed_attempts_threshold (int)
  ├─ captcha_trigger_attempts (int)
  └─ lockout_duration_minutes (int)


LoginAttempt (NEW)
  ├─ user_id (FK)
  ├─ email (searchable)
  ├─ ip_address (indexed)
  ├─ is_success (bool)
  ├─ failure_reason (string)
  ├─ system_info (json: {os, browser, device})
  └─ attempted_at (timestamp)


UserAccessRule (NEW)
  ├─ user_id (FK)
  ├─ name (string)
  ├─ allowed_ip_addresses (json array)
  ├─ time_restrictions (json: {"mon": {"start": "09:00", "end": "17:00"}})
  ├─ allowed_categories (json array)
  ├─ allow_multiple_sessions (bool)
  ├─ max_concurrent_sessions (int)
  ├─ require_mfa (bool)
  └─ is_active (bool)


DeviceFingerprint (NEW)
  ├─ user_id (FK)
  ├─ fingerprint_hash (SHA256, unique)
  ├─ device_name (string: Desktop|Mobile|Tablet)
  ├─ browser (string: Chrome|Safari|Firefox)
  ├─ os (string: Windows|macOS|Linux|iOS|Android)
  ├─ is_trusted (bool)
  └─ last_used_at (timestamp)


SecurityAuditLog (NEW)
  ├─ user_id (FK, nullable)
  ├─ action (string)
  ├─ resource_type (string)
  ├─ resource_id (string)
  ├─ old_values (json)
  ├─ new_values (json)
  ├─ ip_address (string)
  ├─ success (bool)
  └─ created_at (timestamp)


┌─────────────────────────────────────────────────────────────────────────┐
│                    SECURITY SERVICES                                     │
├─────────────────────────────────────────────────────────────────────────┤

LoginSecurityService
  ├─ recordLoginAttempt()
  ├─ isAccountLocked()
  ├─ recordFailedAttempt()
  ├─ resetFailedAttempts()
  ├─ shouldShowCaptcha()
  └─ getRecentFailedAttempts()


AccessControlService
  ├─ canUserAccess()
  ├─ getCurrentSessionCount()
  ├─ canStartNewSession()
  ├─ validateAccessByUserCategory()
  └─ getAccessibleCategories()


DeviceFingerprintService
  ├─ generateFingerprint()
  ├─ extractDeviceInfo()
  ├─ getOrCreateFingerprint()
  ├─ isTrustedDevice()
  ├─ trustDevice()
  ├─ revokeDeviceTrust()
  └─ getTrustedDevices()


CaptchaService (Abstract Interface)
  ├─ MathCaptchaService (default)
  ├─ ReCaptchaV3Service (Google)
  └─ HcaptchaService (privacy-focused)


┌─────────────────────────────────────────────────────────────────────────┐
│                  FILAMENT ADMIN INTERFACE                                │
├─────────────────────────────────────────────────────────────────────────┤

🛡️ Security Dashboard
├─ Stats Widget (6 KPIs)
│  ├─ Total Users
│  ├─ Active Users %
│  ├─ Locked Accounts Count
│  ├─ Failed Logins (24h)
│  ├─ Successful Logins (24h)
│  └─ Failed Logins (Week)
│
├─ Chart Widget (7-day trends)
│  ├─ Successful logins (green line)
│  └─ Failed logins (red line)
│
├─ Failed Attempts Table
│  ├─ Email
│  ├─ IP Address
│  ├─ Failure Reason
│  ├─ Browser/OS Info
│  └─ Timestamp
│
└─ Locked Accounts Table
   ├─ User Name
   ├─ Failed Attempts Count
   ├─ Lockout Until Time
   └─ Unlock Button (admin action)

⚙️ Security Settings Resource
├─ CAPTCHA Configuration
├─ Failed Attempts Thresholds
├─ Lockout Duration
└─ Session Timeout Settings

🔐 User Access Rules Resource
├─ Select User
├─ Define Access Rule
├─ IP Whitelist
├─ Time Restrictions (by day)
├─ Category Restrictions
└─ Session Limits

📊 Login Attempts Resource
├─ View All Attempts
├─ Filter by Success/Failure
├─ Search by Email/IP
├─ View System Info
└─ Date Range Filter


┌─────────────────────────────────────────────────────────────────────────┐
│                    CONFIGURATION FLOW                                    │
├─────────────────────────────────────────────────────────────────────────┤

Environment Variables (.env)
    │
    ↓
config/security.php
    │
    ↓
SecuritySetting::getCurrent()
    └─ Stored in database
       (Can be overridden per-setting)
    │
    ↓
Services use config()
    │
    ├─ LoginSecurityService::$settings
    ├─ AccessControlService checks UserAccessRule
    └─ CaptchaService provider selection


┌─────────────────────────────────────────────────────────────────────────┐
│                    FILE STRUCTURE                                        │
├─────────────────────────────────────────────────────────────────────────┤

app/
├── Models/
│   ├── LoginAttempt.php            [Tracks every login]
│   ├── UserAccessRule.php          [User restrictions]
│   ├── DeviceFingerprint.php       [Trusted devices]
│   ├── SecuritySetting.php         [Global settings]
│   └── SecurityAuditLog.php        [Audit trail]
│
├── Services/Security/
│   ├── LoginSecurityService.php    [Main login logic]
│   ├── AccessControlService.php    [Access validation]
│   ├── DeviceFingerprintService.php[Device trust]
│   └── CaptchaService.php          [CAPTCHA variants]
│
├── Filament/Admin/
│   ├── Pages/
│   │   └── SecurityDashboard.php   [Main dashboard]
│   ├── Resources/
│   │   ├── SecuritySettingResource.php
│   │   ├── UserAccessRuleResource.php
│   │   └── LoginAttemptResource.php
│   └── Widgets/
│       ├── SecurityStatsWidget.php
│       ├── LoginAttemptsChartWidget.php
│       ├── RecentFailedLoginsWidget.php
│       └── LockedAccountsWidget.php
│
├── Http/Controllers/Auth/
│   └── SecureLoginController.php   [Example usage]
│
└── config/
    └── security.php                [All settings]

database/
└── migrations/
    ├── *_create_security_settings_table.php
    └── *_add_security_fields_to_users.php


┌─────────────────────────────────────────────────────────────────────────┐
│                    ERROR FLOW                                            │
├─────────────────────────────────────────────────────────────────────────┤

Login Failure
    │
    ├─→ "Account locked" (is_locked=true, locked_until > now())
    ├─→ "Invalid credentials" (password mismatch)
    ├─→ "User not found" (email not in database)
    ├─→ "Account inactive" (is_active=false)
    ├─→ "IP not allowed" (custom IP whitelist violation)
    ├─→ "Access denied by time" (outside work hours)
    └─→ "Category access denied"
         Each logged to LoginAttempt table with reason

┌─────────────────────────────────────────────────────────────────────────┐
│                    SCALABILITY                                           │
├─────────────────────────────────────────────────────────────────────────┤

Optimizations Built In:
├─ Indexes on (user_id, attempted_at)
├─ Indexes on (ip_address, attempted_at)
├─ Soft deletes on LoginAttempt
├─ Cleanup cronjob for old records
├─ Query optimization with eager loading
└─ Efficient composite keys

Performance Notes:
├─ LoginAttempt can have 1000+ records/day
├─ Archive after 30 days
├─ Security audit logs never deleted (compliance)
└─ Device fingerprints indexed by hash
```

---

**Generated:** March 17, 2026
**Version:** 1.0 - Complete
**Status:** ✅ Ready for Production
