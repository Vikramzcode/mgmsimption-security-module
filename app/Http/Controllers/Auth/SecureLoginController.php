<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Services\Security\LoginSecurityService;
use App\Services\Security\DeviceFingerprintService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Example Login Controller with Security Integration
 * Copy this logic to your actual login controller
 */
class SecureLoginController
{
    public function __construct(
        protected LoginSecurityService $loginService,
        protected DeviceFingerprintService $deviceService,
    ) {}

    /**
     * Show login form with CAPTCHA if needed
     */
    public function showLoginForm(Request $request)
    {
        $email = $request->input('email', '');
        
        // Check if CAPTCHA should be shown
        $showCaptcha = $this->loginService->shouldShowCaptcha($email);
        $showCaptchaByIp = $this->loginService->shouldShowCaptchaByIp(request()->ip());

        return view('auth.login', [
            'show_captcha' => $showCaptcha || $showCaptchaByIp,
            'failed_attempts' => $this->loginService->getRecentFailedAttempts($email),
        ]);
    }

    /**
     * Handle login with security checks
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'captcha_token' => 'sometimes|string',
        ]);

        $email = $credentials['email'];
        $ip = request()->ip();

        // Check if CAPTCHA is required but not provided
        if ($this->loginService->shouldShowCaptcha($email) && !isset($credentials['captcha_token'])) {
            return redirect()->back()
                ->withErrors(['captcha' => 'Please complete CAPTCHA'])
                ->withInput($request->except('password'));
        }

        // Validate CAPTCHA if provided
        if (isset($credentials['captcha_token'])) {
            $captchaService = app()->make(\App\Services\Security\CaptchaService::class);
            if (!$captchaService->validateCaptcha($credentials['captcha_token'])) {
                $this->recordFailedAttempt($email, $ip, 'Invalid CAPTCHA');
                return redirect()->back()
                    ->withErrors(['captcha' => 'CAPTCHA validation failed'])
                    ->withInput($request->except('password'));
            }
        }

        // Find user
        $user = User::where('email', $email)->first();

        // Check if user exists and account is not locked
        if (!$user || $this->loginService->isAccountLocked($user)) {
            $this->recordFailedAttempt($email, $ip, 'Account locked or user not found');
            return redirect()->back()
                ->withErrors(['email' => 'Account locked or invalid credentials'])
                ->withInput($request->except('password'));
        }

        // Check if user is active
        if (!$user->is_active) {
            $this->recordFailedAttempt($email, $ip, 'User inactive');
            return redirect()->back()
                ->withErrors(['email' => 'Account is inactive'])
                ->withInput($request->except('password'));
        }

        // Attempt authentication
        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            $this->loginService->recordFailedAttempt($user, $ip);
            
            $this->recordFailedAttempt($email, $ip, 'Invalid credentials');

            // Check if account is now locked
            if ($this->loginService->isAccountLocked($user)) {
                return redirect()->back()
                    ->withErrors(['email' => 'Account has been locked due to too many failed attempts'])
                    ->withInput($request->except('password'));
            }

            return redirect()->back()
                ->withErrors(['email' => 'Invalid credentials'])
                ->withInput($request->except('password'));
        }

        // Successful login
        $this->loginService->recordLoginAttempt(
            email: $email,
            success: true,
            ip: $ip,
            userAgent: request()->userAgent(),
            systemInfo: app(DeviceFingerprintService::class)->extractDeviceInfo()
        );

        // Reset failed attempts
        $this->loginService->resetFailedAttempts($user);

        // Check if device is trusted (optional MFA)
        if (config('security.device_fingerprint.enabled')) {
            $deviceService = app(DeviceFingerprintService::class);
            
            if (!$deviceService->isTrustedDevice($user)) {
                return redirect()->route('verify-device')
                    ->with('pendingAuth', true);
            }
        }

        // Update last login
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ]);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Record failed login attempt with system info
     */
    protected function recordFailedAttempt(string $email, string $ip, string $reason)
    {
        $systemInfo = app(DeviceFingerprintService::class)->extractDeviceInfo();
        
        $this->loginService->recordLoginAttempt(
            email: $email,
            success: false,
            ip: $ip,
            userAgent: request()->userAgent(),
            failureReason: $reason,
            systemInfo: $systemInfo
        );
    }

    /**
     * Logout with cleanup
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
