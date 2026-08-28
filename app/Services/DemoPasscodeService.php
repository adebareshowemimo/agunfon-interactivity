<?php

namespace App\Services;

use DateTimeInterface;
use RuntimeException;

class DemoPasscodeService
{
    public function currentCode(?DateTimeInterface $at = null): string
    {
        return $this->codeForTimestamp($at?->getTimestamp() ?? time());
    }

    public function verify(string $candidate, ?DateTimeInterface $at = null): bool
    {
        $timestamp = $at?->getTimestamp() ?? time();

        // One adjacent window accommodates small clock differences without making
        // old codes broadly reusable.
        foreach ([-1, 0, 1] as $offset) {
            if (hash_equals($this->codeForTimestamp($timestamp, $offset), $candidate)) {
                return true;
            }
        }

        return false;
    }

    public function expiresAt(?DateTimeInterface $at = null): int
    {
        $timestamp = $at?->getTimestamp() ?? time();
        $period = $this->period();

        return (int) ((floor($timestamp / $period) + 1) * $period);
    }

    private function codeForTimestamp(int $timestamp, int $offset = 0): string
    {
        $secret = (string) config('demos.secret');
        if ($secret === '') {
            throw new RuntimeException('Set DEMO_ACCESS_SECRET or APP_KEY before using demo passcodes.');
        }

        $counter = (int) floor($timestamp / $this->period()) + $offset;
        $hash = hash_hmac('sha256', (string) $counter, $secret, true);
        $dynamicOffset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $binary = unpack('N', substr($hash, $dynamicOffset, 4))[1] & 0x7FFFFFFF;
        $digits = max(4, min(10, (int) config('demos.digits', 6)));

        return str_pad((string) ($binary % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
    }

    private function period(): int
    {
        return max(30, (int) config('demos.period', 900));
    }
}
