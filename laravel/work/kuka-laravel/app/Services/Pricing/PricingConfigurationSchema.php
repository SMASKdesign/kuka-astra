<?php

namespace App\Services\Pricing;

use InvalidArgumentException;

/**
 * Lossless storage adapter for the pricing configuration schema.
 *
 * Phase 1 stores one independent baseline/publication switch per tier while
 * presenting the legacy shape to the existing Admin and publication runtime.
 */
final class PricingConfigurationSchema
{
    public const VERSION = 2;

    public const TIERS = ['business', 'general', 'sales'];

    public static function version(array $configuration): int
    {
        return (int) ($configuration['schema_version'] ?? 1);
    }

    public static function toV2(array $configuration): array
    {
        if (self::version($configuration) === self::VERSION) {
            self::assertV2($configuration);

            return $configuration;
        }

        self::assertV1($configuration);
        $baseline = $configuration['baseline'];
        unset($configuration['baseline']);
        $configuration['schema_version'] = self::VERSION;

        foreach (self::TIERS as $tier) {
            $configuration['categories'][$tier]['baseline'] = $baseline;
            // Initial state preserves current output while remaining independent
            // from enabled for all later writes.
            $configuration['categories'][$tier]['is_public'] =
                (bool) $configuration['categories'][$tier]['enabled'];
        }

        self::assertV2($configuration);

        return $configuration;
    }

    public static function legacyView(array $configuration): array
    {
        if (self::version($configuration) !== self::VERSION) {
            self::assertV1($configuration);

            return $configuration;
        }

        self::assertV2($configuration);
        $legacy = $configuration;
        unset($legacy['schema_version']);
        $baseline = $configuration['categories']['business']['baseline'];

        foreach (self::TIERS as $tier) {
            unset($legacy['categories'][$tier]['baseline'], $legacy['categories'][$tier]['is_public']);
        }

        // Preserve the canonical v1 key order as well as its values. Several
        // existing consumers serialize the validated array directly.
        return ['baseline' => $baseline] + $legacy;
    }

    public static function tier(array $configuration, string $tier): array
    {
        if (! in_array($tier, self::TIERS, true)) {
            throw new InvalidArgumentException("Unknown pricing tier: {$tier}");
        }

        $v2 = self::toV2($configuration);

        return $v2['categories'][$tier];
    }

    private static function assertV1(array $configuration): void
    {
        if (! isset($configuration['baseline']) || ! is_array($configuration['baseline'])) {
            throw new InvalidArgumentException('Pricing configuration v1 baseline is missing.');
        }
        self::assertCategories($configuration, false);
    }

    private static function assertV2(array $configuration): void
    {
        if (self::version($configuration) !== self::VERSION) {
            throw new InvalidArgumentException('Unsupported pricing configuration schema version.');
        }
        self::assertCategories($configuration, true);
    }

    private static function assertCategories(array $configuration, bool $requireTierFields): void
    {
        if (! isset($configuration['categories']) || ! is_array($configuration['categories'])) {
            throw new InvalidArgumentException('Pricing categories are missing.');
        }

        foreach (self::TIERS as $tier) {
            $category = $configuration['categories'][$tier] ?? null;
            if (! is_array($category) || ! array_key_exists('enabled', $category)
                || ! isset($category['items']) || ! is_array($category['items'])) {
                throw new InvalidArgumentException("Pricing category {$tier} is incomplete.");
            }
            if ($requireTierFields && (! isset($category['baseline']) || ! is_array($category['baseline'])
                || ! array_key_exists('is_public', $category))) {
                throw new InvalidArgumentException("Pricing category {$tier} has no independent baseline/public state.");
            }
        }
    }
}
