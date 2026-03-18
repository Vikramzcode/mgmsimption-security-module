<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Models\User;
use App\Models\UserAccessRule;

class AccessControlService
{
    public function canUserAccess(User $user, string $ip, ?string $category = null): array
    {
        if (!$user->is_active) {
            return ['allowed' => false, 'reason' => 'User account is inactive'];
        }

        $accessRule = $user->accessRules()->where('is_active', true)->first();

        if (!$accessRule) {
            return ['allowed' => true, 'reason' => 'No restrictions applied'];
        }

        // Check IP whitelist
        if (!$accessRule->isIpAllowed($ip)) {
            return ['allowed' => false, 'reason' => 'IP address not whitelisted'];
        }

        // Check time restrictions
        if (!$accessRule->isAccessAllowedAtTime()) {
            return ['allowed' => false, 'reason' => 'Access not allowed at this time'];
        }

        // Check category access
        if ($category && !$accessRule->canAccessCategory($category)) {
            return ['allowed' => false, 'reason' => "Access to category '{$category}' denied"];
        }

        return ['allowed' => true, 'reason' => 'Access granted'];
    }

    public function getCurrentSessionCount(User $user): int
    {
        return $user->sessions()->whereNull('logged_out_at')->count();
    }

    public function canStartNewSession(User $user): bool
    {
        $accessRule = $user->accessRules()->where('is_active', true)->first();

        if (!$accessRule) {
            return true;
        }

        if (!$accessRule->allow_multiple_sessions) {
            return $this->getCurrentSessionCount($user) === 0;
        }

        return $this->getCurrentSessionCount($user) < $accessRule->max_concurrent_sessions;
    }

    public function validateAccessByUserCategory(User $user, string $requiredCategory): bool
    {
        return $user->category === $requiredCategory || $user->category === 'admin';
    }

    public function getAccessibleCategories(User $user): array
    {
        $accessRule = $user->accessRules()->where('is_active', true)->first();

        if (!$accessRule || empty($accessRule->allowed_categories)) {
            return ['standard'];
        }

        return (array) $accessRule->allowed_categories;
    }
}
