<?php

namespace App\Models;

/**
 * Phone handling, in one place.
 *
 * Every phone is stored twice: encrypted so we can read it back, and as an
 * HMAC so we can look it up and de-duplicate without ever decrypting a column.
 * The hash is deterministic; the encryption is not.
 */
trait HasPhone
{
    public static function hashPhone(?string $phone): ?string
    {
        $normalised = static::normalisePhone($phone);

        return $normalised === null
            ? null
            : hash_hmac('sha256', $normalised, config('app.key'));
    }

    /** +91 98200 12321 / 09820012321 / 9820012321 all become +919820012321 */
    public static function normalisePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $digits = ltrim($digits, '0');

        if (str_starts_with($digits, '91') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }

        return strlen($digits) === 10 ? '+91'.$digits : null;
    }

    public function setPhoneAttribute(?string $value): void
    {
        $this->attributes['phone_enc'] = $value === null
            ? null
            : encrypt(static::normalisePhone($value) ?? $value);
        $this->attributes['phone_hash'] = static::hashPhone($value);
    }

    public function getPhoneAttribute(): ?string
    {
        if (empty($this->attributes['phone_enc'])) {
            return null;
        }

        try {
            return decrypt($this->attributes['phone_enc']);
        } catch (\Throwable) {
            return null;
        }
    }

    /** +91 98200 •••21 — what everyone who is not the owner sees. */
    public function getPhoneMaskedAttribute(): ?string
    {
        $full = $this->phone;

        if ($full === null || strlen($full) < 8) {
            return null;
        }

        return substr($full, 0, 3).' '.substr($full, 3, 5).' •••'.substr($full, -2);
    }

    /** 25: "•••• 1234" — the last 4 digits and nothing else. What a Developer caller sees. */
    public function getPhoneLast4Attribute(): ?string
    {
        $full = $this->phone;

        return $full === null || strlen($full) < 8 ? null : '•••• '.substr($full, -4);
    }
}
