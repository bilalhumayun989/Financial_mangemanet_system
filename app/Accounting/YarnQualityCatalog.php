<?php

namespace App\Accounting;

use App\Models\YarnQuality;
use Illuminate\Validation\ValidationException;

class YarnQualityCatalog
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resolve(array $data, bool $persist = true): array
    {
        $name = self::normalizeName((string) ($data['yarn_type'] ?? ''));
        $sku = self::normalizeSku((string) ($data['quality_code'] ?? ''));

        if ($sku !== '' && preg_match('/^\d{4}$/', $sku) !== 1) {
            throw ValidationException::withMessages([
                'quality_code' => 'Yarn SKU must contain exactly four digits.',
            ]);
        }

        if ($name === '' && $sku === '') {
            return $data;
        }

        $nameKey = mb_strtolower($name);
        $qualityByName = $name !== ''
            ? YarnQuality::query()->where('name_key', $nameKey)->first()
            : null;
        $qualityBySku = $sku !== ''
            ? YarnQuality::query()->where('sku', $sku)->first()
            : null;

        if ($sku !== '' && $qualityBySku === null && $name === '') {
            throw ValidationException::withMessages([
                'quality_code' => 'Enter a yarn quality name with a new SKU, or choose an existing saved SKU.',
            ]);
        }

        if ($qualityBySku && $name !== '' && $qualityBySku->name_key !== $nameKey) {
            throw ValidationException::withMessages([
                'quality_code' => 'This SKU already belongs to '.$qualityBySku->name.'.',
            ]);
        }

        if ($qualityByName && $sku !== '' && $qualityByName->sku !== $sku) {
            throw ValidationException::withMessages([
                'quality_code' => 'This quality already uses SKU '.$qualityByName->sku.'.',
            ]);
        }

        $quality = $qualityByName ?? $qualityBySku;
        if ($quality === null) {
            $sku = $sku !== '' ? $sku : $this->nextSku();
            if ($persist) {
                $quality = YarnQuality::query()->create([
                    'sku' => $sku,
                    'name' => $name,
                    'name_key' => $nameKey,
                    'is_active' => true,
                ]);
            }
        }

        $data['quality_code'] = $quality?->sku ?? $sku;
        $data['yarn_type'] = $quality?->name ?? $name;

        return $data;
    }

    /**
     * Trim and collapse repeated spaces so "30s  Cotton" and "30s Cotton" are one quality.
     */
    public static function normalizeName(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $name));
    }

    public static function normalizeSku(string $sku): string
    {
        return mb_strtoupper(self::normalizeName($sku));
    }

    /**
     * The first free SKU counting up from 1000, so gaps are filled before higher numbers are used.
     */
    public function firstFreeSku(): ?string
    {
        $usedSkus = YarnQuality::query()
            ->pluck('sku')
            ->filter(fn (string $sku): bool => preg_match('/^\d{4}$/', $sku) === 1)
            ->map(fn (string $sku): int => (int) $sku)
            ->flip();
        foreach (range(1000, 9999) as $sequence) {
            if (! $usedSkus->has($sequence)) {
                return (string) $sequence;
            }
        }

        return null;
    }

    private function nextSku(): string
    {
        return $this->firstFreeSku() ?? throw ValidationException::withMessages([
            'quality_code' => 'No four-digit yarn SKUs are available.',
        ]);
    }
}
