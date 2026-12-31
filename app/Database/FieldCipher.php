<?php

namespace App\Database;

use BackedEnum;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Contracts\Database\Query\Expression;
use InvalidArgumentException;
use RuntimeException;

/**
 * Locks single values with AES-256-GCM, using keys derived from APP_KEY.
 *
 * Stored form: "enc1:" + fingerprint (searchable columns only) + ":" + base64(nonce, tag, encrypted text).
 */
class FieldCipher
{
    public const PREFIX = 'enc1:';

    private const VERIFIER = 'financial-management-data';

    private const CIPHER = 'aes-256-gcm';

    private string $encryptionKey;

    private string $nonceKey;

    private string $fingerprintKey;

    public function __construct(string $appKey)
    {
        $key = str_starts_with($appKey, 'base64:') ? base64_decode(substr($appKey, 7), true) : $appKey;
        if (! is_string($key) || strlen($key) < 16) {
            throw new RuntimeException('APP_KEY is missing or not valid, so the saved data cannot be locked or opened.');
        }

        $this->encryptionKey = hash_hkdf('sha256', $key, 32, 'database-fields-encryption');
        $this->nonceKey = hash_hkdf('sha256', $key, 32, 'database-fields-nonce');
        $this->fingerprintKey = hash_hkdf('sha256', $key, 32, 'database-fields-fingerprint');
    }

    /**
     * The stored form of a value for a column of the encrypted list.
     */
    public function encryptFor(string $table, string $column, mixed $value): ?string
    {
        $value = $this->plainText($table, $column, $value);
        if ($value === null) {
            return null;
        }

        return EncryptedColumns::isSearchable($table, $column) ? $this->encryptSearchable($value) : $this->encrypt($value);
    }

    /**
     * The value as text, numbers with the decimals of their column.
     */
    public function plainText(string $table, string $column, mixed $value): ?string
    {
        if ($value instanceof Expression) {
            throw new InvalidArgumentException("{$table}.{$column} is encrypted, so it cannot be calculated by the database.");
        }
        if ($value === null) {
            return null;
        }
        $value = match (true) {
            $value instanceof BackedEnum => (string) $value->value,
            is_bool($value) => $value ? '1' : '0',
            default => (string) $value,
        };
        $decimals = EncryptedColumns::decimals($table, $column);

        return $decimals === null ? $value : (string) BigDecimal::of($value)->toScale($decimals, RoundingMode::HalfUp);
    }

    public function encrypt(string $value): string
    {
        return self::PREFIX.':'.$this->seal($value, random_bytes(12));
    }

    /**
     * The same text always gives the same stored form, which unique indexes and joins rely on.
     */
    public function encryptSearchable(string $value): string
    {
        return $this->searchPrefix($value).$this->seal($value, substr(hash_hmac('sha256', $value, $this->nonceKey, true), 0, 12));
    }

    /**
     * The start of every stored value equal to this one, ignoring capital letters and outer spaces.
     */
    public function searchPrefix(string $value): string
    {
        return self::PREFIX.substr(hash_hmac('sha256', mb_strtolower(trim($value)), $this->fingerprintKey), 0, 32).':';
    }

    public static function isEncrypted(mixed $value): bool
    {
        return is_string($value) && str_starts_with($value, self::PREFIX);
    }

    public function decrypt(string $stored): string
    {
        $separator = strpos($stored, ':', strlen(self::PREFIX));
        $sealed = $separator === false ? false : base64_decode(substr($stored, $separator + 1), true);
        $value = is_string($sealed) && strlen($sealed) >= 28
            ? openssl_decrypt(substr($sealed, 28), self::CIPHER, $this->encryptionKey, OPENSSL_RAW_DATA, substr($sealed, 0, 12), substr($sealed, 12, 16))
            : false;
        if ($value === false) {
            throw new RuntimeException('Saved data could not be opened. APP_KEY in .env must be the same key the data was locked with.');
        }

        return $value;
    }

    public function verifier(): string
    {
        return $this->encrypt(self::VERIFIER);
    }

    public function verify(string $verifier): void
    {
        if ($this->decrypt($verifier) !== self::VERIFIER) {
            throw new RuntimeException('The data encryption marker is not valid.');
        }
    }

    private function seal(string $value, string $nonce): string
    {
        $encrypted = openssl_encrypt($value, self::CIPHER, $this->encryptionKey, OPENSSL_RAW_DATA, $nonce, $tag);
        if ($encrypted === false) {
            throw new RuntimeException('The value could not be encrypted.');
        }

        return base64_encode($nonce.$tag.$encrypted);
    }
}
