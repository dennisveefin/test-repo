<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ReadonlyFieldValidator
{
    /**
     * Token time-to-live in seconds (2 hours)
     */
    private const TOKEN_TTL = 7200;

    /**
     * Cache key prefix for readonly field data
     */
    private const CACHE_PREFIX = 'readonly_fields:';

    /**
     * Initialize readonly fields and generate a unique token
     *
     * @param array $fields Associative array of field names and their readonly values
     * @return string Unique token to be embedded in the form
     */
    public function initialize(array $fields): string
    {
        $token = $this->generateToken();

        $data = [
            'fields' => $fields,
            'created_at' => now()->timestamp,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ];

        Cache::put(
            $this->getCacheKey($token),
            $data,
            now()->addSeconds(self::TOKEN_TTL)
        );

        return $token;
    }

    /**
     * Validate submitted form data against stored readonly values
     *
     * @param string $token The token from the form submission
     * @param array $submittedData The submitted form data (usually $request->all())
     * @return array Returns validation result with 'valid' boolean and optional 'errors' array
     */
    public function validate(string $token, array $submittedData): array
    {
        // Check if token exists in cache
        $storedData = Cache::get($this->getCacheKey($token));

        if (!$storedData) {
            return [
                'valid' => false,
                'errors' => ['readonly_token' => 'Security token is invalid or expired. Please refresh the form.'],
            ];
        }

        // Security: Optional IP and User-Agent validation
        // Uncomment these lines if you want stricter validation
        // if ($storedData['ip'] !== request()->ip()) {
        //     return [
        //         'valid' => false,
        //         'errors' => ['readonly_security' => 'IP address mismatch detected.'],
        //     ];
        // }

        $errors = [];
        $readonlyFields = $storedData['fields'];

        // Validate each readonly field
        foreach ($readonlyFields as $fieldName => $expectedValue) {
            // Check if field exists in submitted data
            if (!array_key_exists($fieldName, $submittedData)) {
                $errors[$fieldName] = "Readonly field '{$fieldName}' is missing from submission.";
                continue;
            }

            $submittedValue = $submittedData[$fieldName];

            // Convert both values to strings for comparison to handle Carbon objects and other types
            $expectedStr = is_object($expectedValue) ? (string) $expectedValue : $expectedValue;
            $submittedStr = is_object($submittedValue) ? (string) $submittedValue : $submittedValue;

            // Compare as strings
            if ($submittedStr != $expectedStr) {
                $errors[$fieldName] = "Readonly field '{$fieldName}' has been tampered with.";
            }
        }

        // Delete the token from cache after validation (one-time use)
        Cache::forget($this->getCacheKey($token));

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Generate a unique, cryptographically secure token
     *
     * @return string
     */
    private function generateToken(): string
    {
        return Str::random(64);
    }

    /**
     * Get the cache key for a given token
     *
     * @param string $token
     * @return string
     */
    private function getCacheKey(string $token): string
    {
        return self::CACHE_PREFIX . $token;
    }

    /**
     * Alternative: Hash-based validation (stateless approach)
     * This method generates a hash of readonly fields that can be verified without cache
     *
     * @param array $fields
     * @return string
     */
    public function generateHash(array $fields): string
    {
        // Sort fields to ensure consistent hashing
        ksort($fields);

        $data = json_encode($fields);
        $secret = config('app.key');

        return hash_hmac('sha256', $data, $secret);
    }

    /**
     * Verify hash-based validation
     *
     * @param array $fields
     * @param string $hash
     * @return bool
     */
    public function verifyHash(array $fields, string $hash): bool
    {
        return hash_equals($this->generateHash($fields), $hash);
    }

    /**
     * Get stored readonly fields for a token (useful for debugging)
     *
     * @param string $token
     * @return array|null
     */
    public function getStoredFields(string $token): ?array
    {
        $data = Cache::get($this->getCacheKey($token));
        return $data['fields'] ?? null;
    }

    /**
     * Check if a token is valid and not expired
     *
     * @param string $token
     * @return bool
     */
    public function isTokenValid(string $token): bool
    {
        return Cache::has($this->getCacheKey($token));
    }

    /**
     * Manually invalidate a token
     *
     * @param string $token
     * @return bool
     */
    public function invalidateToken(string $token): bool
    {
        return Cache::forget($this->getCacheKey($token));
    }
}
