# Database Schema Reference

## New Tables Created

### `security_settings`
Tenant-wide security configuration
```
id                          bigint (PK)
tenant_id                   bigint (FK, nullable)
captcha_enabled             boolean (default: true)
failed_attempts_threshold   int (default: 5)
captcha_trigger_attempts    int (default: 3)
lockout_duration_minutes    int (default: 30)
session_timeout_enabled     boolean (default: true)
session_timeout_minutes     int (default: 60)
time_restriction_enabled    boolean (default: false)
ip_whitelist_enabled        boolean (default: false)
device_fingerprint_enabled  boolean (default: false)
allowed_login_hours         json (nullable) - {"start": "09:00", "end": "18:00"}
created_at / updated_at
```

### `login_attempts`
Every login attempt (success or failure)
```
id                          bigint (PK)
user_id                     bigint (FK, nullable)
email                       string
ip_address                  string (indexed)
user_agent                  string (nullable)
is_success                  boolean (indexed)
failure_reason              string (nullable) - "Invalid credentials", "Account locked", etc.
system_info                 json (nullable) - {os, browser, device_type}
attempted_at                timestamp (indexed)
deleted_at                  timestamp (soft delete)
```

### `user_access_rules`
Per-user access control policies
```
id                          bigint (PK)
user_id                     bigint (FK) - user this rule applies to
name                        string
description                 text (nullable)
allowed_ip_addresses        json (nullable) - ["192.168.1.1", "10.0.0.1"]
time_restrictions           json (nullable) - {"monday": {"start": "09:00", "end": "17:00"}}
allowed_categories          json (nullable) - ["admin", "reports"]
allow_multiple_sessions     boolean (default: true)
max_concurrent_sessions     int (default: 1)
require_mfa                 boolean (default: false)
is_active                   boolean (default: true)
created_at / updated_at
```

### `device_fingerprints`
Trusted devices per user
```
id                          bigint (PK)
user_id                     bigint (FK)
fingerprint_hash            string (unique) - SHA256(OS+Browser+IP+UserAgent)
device_name                 string (nullable) - "Desktop", "Mobile", "Tablet"
browser                     string (nullable) - "Chrome", "Safari", "Firefox", etc.
os                          string (nullable) - "Windows", "macOS", "Linux", "iOS", "Android"
ip_address                  string (nullable)
is_trusted                  boolean (default: false)
last_used_at                timestamp
created_at / updated_at
```

### `security_audit_logs`
Immutable audit trail (never updated/deleted in production)
```
id                          bigint (PK)
user_id                     bigint (FK, nullable) - who did it
action                      string - "login", "permission_changed", "account_locked", etc.
resource_type               string (nullable) - "User", "Permission", "Document", etc.
resource_id                 string (nullable) - what was affected
old_values                  json (nullable) - previous state
new_values                  json (nullable) - new state
ip_address                  string (nullable) - where from
user_agent                  string (nullable)
success                     boolean (default: true) - action succeeded?
remarks                     text (nullable) - additional info
created_at                  timestamp (indexed) - when
```

---

## Modified Tables

### `users` - Added Security Fields
```
is_locked                   boolean (default: false)
locked_until                timestamp (nullable)
failed_login_attempts       int (default: 0)
last_failed_attempt         timestamp (nullable)
category                    string (default: "standard") - "admin", "manager", "user", "guest"
allowed_access_times        json (nullable) - working hours restrictions
require_mfa                 boolean (default: false)
mfa_method                  string (nullable) - "totp", "sms", "email"
mfa_secret                  text (nullable) - encrypted TOTP secret
```

---

## Indexes Created

```sql
-- login_attempts
INDEX idx_user_id_attempted_at (user_id, attempted_at)
INDEX idx_ip_address_attempted_at (ip_address, attempted_at)
INDEX idx_email_attempted_at (email, attempted_at)
INDEX idx_is_success (is_success)

-- security_audit_logs
INDEX idx_user_id_action_created (user_id, action, created_at)
INDEX idx_resource_type_created (resource_type, created_at)
```

---

## Query Examples

### Get failed login attempts for email (last 30 minutes)
```php
$attempts = LoginAttempt::where('email', 'user@example.com')
    ->where('is_success', false)
    ->where('attempted_at', '>=', now()->subMinutes(30))
    ->count();
```

### Get all locked accounts still in lockout period
```php
$locked = User::where('is_locked', true)
    ->where('locked_until', '>', now())
    ->get();
```

### Get user's access rules
```php
$rules = $user->accessRules()->where('is_active', true)->get();
```

### Get audit trail for specific user
```php
$logs = SecurityAuditLog::where('user_id', $userId)
    ->orderBy('created_at', 'desc')
    ->limit(100)
    ->get();
```

### Get trusted devices for user
```php
$devices = $user->devices()->where('is_trusted', true)->get();
```

---

## Relationships

```php
// User → LoginAttempt (one-to-many)
User::find(1)->loginAttempts

// User → UserAccessRule (one-to-many)
User::find(1)->accessRules()

// User → DeviceFingerprint (one-to-many)
User::find(1)->devices()

// Tenant → SecuritySetting (one-to-one)
Tenant::find(1)->securitySetting()
```

---

## Migration Files

1. **2026_03_17_100000_create_security_settings_table.php**
   - Creates all 5 new tables
   - Creates foreign key relationships

2. **2026_03_17_100001_add_security_fields_to_users.php**
   - Adds 9 new fields to users table
   - Adds indexes

---

## Data Retention Policies

- **`login_attempts`**: Soft delete old records after 90 days (configurable)
- **`security_audit_logs`**: Keep indefinitely (immutable audit trail)
- **`device_fingerprints`**: Keep until explicitly revoked by user
- **`user_access_rules`**: Keep while user exists

---

## Backup Recommendations

```bash
# Backup audit trail regularly
mysqldump -u user -p database security_audit_logs > audit_backup.sql

# Archive login attempts monthly
php artisan archive:login-attempts --older-than=30-days
```

---

## Performance Notes

- `login_attempts` table can grow large (1000+ records/day for active platforms)
- Composite indexes on (user_id/email, attempted_at) for fast searches
- Archive old records to maintain performance
- Security audit logs should never be deleted (for compliance)

---

## Testing Sample Data

```php
// Create test user
$user = User::create([
    'name' => 'Test User',
    'email' => 'test@example.com',
    'password' => Hash::make('password'),
    'category' => 'admin',
]);

// Create access rule
$user->accessRules()->create([
    'name' => 'Test Rule',
    'allowed_ip_addresses' => ['192.168.1.1'],
    'max_concurrent_sessions' => 2,
    'is_active' => true,
]);

// Simulate failed attempts
for ($i = 0; $i < 5; $i++) {
    LoginAttempt::create([
        'email' => 'test@example.com',
        'ip_address' => '192.168.1.1',
        'is_success' => false,
        'failure_reason' => 'Invalid credentials',
        'attempted_at' => now()->subMinutes($i),
    ]);
}
```

---

## Migration Verification

After running migrations, verify:

```bash
# Check tables exist
php artisan tinker
>>> Schema::getTables()

# Check users table has new fields
>>> Schema::getColumns('users')

# Check security_settings table
>>> App\Models\SecuritySetting::count()
```

---

Generated: March 17, 2026
