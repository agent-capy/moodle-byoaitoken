<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault;

/**
 * Encryption helper for user-managed API tokens.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class crypto {
    /** Cipher used for token encryption. */
    private const CIPHER = 'aes-256-gcm';

    /**
     * Check whether token encryption is usable.
     *
     * @return bool
     */
    public static function is_ready(): bool {
        return self::get_secret() !== null
            && function_exists('openssl_encrypt')
            && function_exists('openssl_decrypt');
    }

    /**
     * Return the configuration problem string identifier, or null when ready.
     *
     * @return string|null
     */
    public static function get_configuration_issue(): ?string {
        if (!function_exists('openssl_encrypt') || !function_exists('openssl_decrypt')) {
            return 'crypto:opensslmissing';
        }

        if (self::get_secret() === null) {
            return 'crypto:secretmissing';
        }

        return null;
    }

    /**
     * Encrypt a token for database storage.
     *
     * @param string $plaintext Raw token.
     * @return string
     */
    public static function encrypt_token(string $plaintext): string {
        if (!self::is_ready()) {
            throw new \moodle_exception((string) self::get_configuration_issue(), 'local_aitokenvault');
        }

        $ivlength = openssl_cipher_iv_length(self::CIPHER);
        $iv = random_bytes($ivlength);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            self::get_binary_key(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($ciphertext === false) {
            throw new \moodle_exception('crypto:encryptfailed', 'local_aitokenvault');
        }

        $payload = json_encode([
            'cipher' => self::CIPHER,
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
            'data' => base64_encode($ciphertext),
        ]);

        if ($payload === false) {
            throw new \moodle_exception('crypto:encryptfailed', 'local_aitokenvault');
        }

        return base64_encode($payload);
    }

    /**
     * Decrypt a token from storage.
     *
     * @param string $payload Encoded payload.
     * @return string
     */
    public static function decrypt_token(string $payload): string {
        if (!self::is_ready()) {
            throw new \moodle_exception((string) self::get_configuration_issue(), 'local_aitokenvault');
        }

        $decoded = json_decode((string) base64_decode($payload, true), true);
        if (!is_array($decoded) || empty($decoded['iv']) || empty($decoded['tag']) || empty($decoded['data'])) {
            throw new \moodle_exception('crypto:decryptfailed', 'local_aitokenvault');
        }

        $plaintext = openssl_decrypt(
            (string) base64_decode((string) $decoded['data'], true),
            self::CIPHER,
            self::get_binary_key(),
            OPENSSL_RAW_DATA,
            (string) base64_decode((string) $decoded['iv'], true),
            (string) base64_decode((string) $decoded['tag'], true)
        );

        if ($plaintext === false) {
            throw new \moodle_exception('crypto:decryptfailed', 'local_aitokenvault');
        }

        return $plaintext;
    }

    /**
     * Return the configured secret from environment or config.php.
     *
     * @return string|null
     */
    private static function get_secret(): ?string {
        global $CFG;

        $secret = getenv('MOODLE_AI_TOKEN_VAULT_KEY');
        if (is_string($secret) && trim($secret) !== '') {
            return trim($secret);
        }

        $secret = $CFG->local_aitokenvault_key ?? null;
        if (is_string($secret) && trim($secret) !== '') {
            return trim($secret);
        }

        return null;
    }

    /**
     * Derive a fixed-width binary key for OpenSSL.
     *
     * @return string
     */
    private static function get_binary_key(): string {
        return hash('sha256', (string) self::get_secret(), true);
    }
}
