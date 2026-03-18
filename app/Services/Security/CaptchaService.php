<?php

declare(strict_types=1);

namespace App\Services\Security;

interface CaptchaServiceInterface
{
    public function generateCaptcha(): array;
    public function validateCaptcha(string $token): bool;
}

/**
 * Google reCAPTCHA v3 Service
 * Install: composer require google/recaptcha
 */
class ReCaptchaV3Service implements CaptchaServiceInterface
{
    protected string $secretKey;
    protected float $scoreThreshold = 0.5;

    public function __construct()
    {
        $this->secretKey = config('services.recaptcha.secret', '');
    }

    public function generateCaptcha(): array
    {
        return [
            'sitekey' => config('services.recaptcha.key', ''),
            'version' => 'v3',
        ];
    }

    public function validateCaptcha(string $token): bool
    {
        if (!$this->secretKey) {
            return true; // Bypass if not configured
        }

        try {
            $recaptcha = new \ReCaptcha\ReCaptcha($this->secretKey);
            $response = $recaptcha->verify($token, request()->ip());

            return $response->isSuccess() && ($response->getScore() ?? 0) > $this->scoreThreshold;
        } catch (\Exception $e) {
            \Log::error('reCAPTCHA validation error: ' . $e->getMessage());
            return false;
        }
    }
}

/**
 * Hcaptcha Service
 * Install: composer require hcaptcha/hcaptcha
 */
class HcaptchaService implements CaptchaServiceInterface
{
    protected string $secretKey;

    public function __construct()
    {
        $this->secretKey = config('services.hcaptcha.secret', '');
    }

    public function generateCaptcha(): array
    {
        return [
            'sitekey' => config('services.hcaptcha.key', ''),
            'version' => 'hcaptcha',
        ];
    }

    public function validateCaptcha(string $token): bool
    {
        if (!$this->secretKey) {
            return true;
        }

        try {
            $response = \Http::asForm()->post('https://hcaptcha.com/siteverify', [
                'secret' => $this->secretKey,
                'response' => $token,
            ]);

            return $response->json('success', false);
        } catch (\Exception $e) {
            \Log::error('hCaptcha validation error: ' . $e->getMessage());
            return false;
        }
    }
}

/**
 * Simple Math CAPTCHA Service (no external dependency)
 */
class MathCaptchaService implements CaptchaServiceInterface
{
    public function generateCaptcha(): array
    {
        $num1 = rand(1, 10);
        $num2 = rand(1, 10);
        $operation = ['+', '-'][rand(0, 1)];

        $question = "$num1 $operation $num2";

        if ($operation === '+') {
            $answer = $num1 + $num2;
        } else {
            $answer = $num1 - $num2;
        }

        return [
            'question' => $question,
            'answer_hash' => hash('sha256', (string) $answer),
            'version' => 'math',
        ];
    }

    public function validateCaptcha(string $userAnswer): bool
    {
        $storedHash = session()->get('captcha_answer_hash');

        if (!$storedHash) {
            return false;
        }

        return hash('sha256', $userAnswer) === $storedHash;
    }
}
