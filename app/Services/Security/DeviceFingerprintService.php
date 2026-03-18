<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Models\DeviceFingerprint;
use App\Models\User;

class DeviceFingerprintService
{
    public function generateFingerprint(array $deviceData): string
    {
        $combined = json_encode($deviceData);
        return hash('sha256', $combined);
    }

    public function extractDeviceInfo(): array
    {
        return [
            'ip_address' => request()->ip(),
            'browser' => $this->getBrowser(),
            'os' => $this->getOperatingSystem(),
            'device_name' => $this->getDeviceName(),
            'user_agent' => request()->userAgent(),
        ];
    }

    public function getOrCreateFingerprint(User $user): DeviceFingerprint
    {
        $deviceInfo = $this->extractDeviceInfo();
        $fingerprint = $this->generateFingerprint($deviceInfo);

        return DeviceFingerprint::findOrCreate($user, $fingerprint, $deviceInfo);
    }

    public function isTrustedDevice(User $user): bool
    {
        $deviceInfo = $this->extractDeviceInfo();
        $fingerprint = $this->generateFingerprint($deviceInfo);

        $device = DeviceFingerprint::where('fingerprint_hash', $fingerprint)
            ->where('user_id', $user->id)
            ->first();

        return $device && $device->is_trusted;
    }

    public function trustDevice(User $user): void
    {
        $fingerprint = $this->getOrCreateFingerprint($user);
        $fingerprint->update(['is_trusted' => true]);
    }

    public function revokeDeviceTrust(User $user, int $deviceId): bool
    {
        return (bool) DeviceFingerprint::where('id', $deviceId)
            ->where('user_id', $user->id)
            ->update(['is_trusted' => false]);
    }

    public function getTrustedDevices(User $user): array
    {
        return $user->devices()->where('is_trusted', true)->get()->toArray();
    }

    private function getBrowser(): string
    {
        $userAgent = request()->userAgent();

        if (preg_match('/Chrome/', $userAgent)) return 'Chrome';
        if (preg_match('/Safari/', $userAgent)) return 'Safari';
        if (preg_match('/Firefox/', $userAgent)) return 'Firefox';
        if (preg_match('/Edge/', $userAgent)) return 'Edge';
        if (preg_match('/MSIE|Trident/', $userAgent)) return 'Internet Explorer';

        return 'Unknown';
    }

    private function getOperatingSystem(): string
    {
        $userAgent = request()->userAgent();

        if (preg_match('/Windows/', $userAgent)) return 'Windows';
        if (preg_match('/Mac/', $userAgent)) return 'macOS';
        if (preg_match('/Linux/', $userAgent)) return 'Linux';
        if (preg_match('/Android/', $userAgent)) return 'Android';
        if (preg_match('/iPhone|iPad/', $userAgent)) return 'iOS';

        return 'Unknown';
    }

    private function getDeviceName(): string
    {
        $userAgent = request()->userAgent();

        if (preg_match('/Mobile/', $userAgent)) return 'Mobile Device';
        if (preg_match('/Tablet/', $userAgent)) return 'Tablet';

        return 'Desktop';
    }
}
