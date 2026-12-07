<?php

declare(strict_types=1);

namespace Mindzer\EcoRating\Model;

use Magento\Framework\App\CacheInterface;

class EmissionCalculator
{
    const ITERATIONS = 250000;
    const MATERIAL_UNCERTAINTY = 0.18;
    const WEIGHT_UNCERTAINTY = 0.07;
    const CONFIDENCE_BAND = 0.25;
    const LCG_MODULUS = 2147483647;
    const LCG_MULTIPLIER = 48271;

    private const CACHE_TAG = 'MINDZER_ECO_EMISSION';
    private const CACHE_LIFETIME = 86400;

    private int $state = 1;

    public function __construct(
        private CacheInterface $cache
    ) {}

    public function calculate(float $co2, string $seed): float
    {
        // Generate a cache key based on calculation inputs.
        $cacheKey = 'mindzer_emission_v1_' . hash(
            'sha256',
            serialize([
                $seed,
                $co2,
                self::ITERATIONS,
                self::MATERIAL_UNCERTAINTY,
                self::WEIGHT_UNCERTAINTY,
                self::CONFIDENCE_BAND,
                self::LCG_MODULUS,
                self::LCG_MULTIPLIER
            ])
        );

        // Reuse the previously calculated confidence score.
        $cached = $this->cache->load($cacheKey);

        if ($cached !== false && is_numeric($cached)) {
            return (float) $cached;
        }

        // $startTime = microtime(true);

        $this->state = (
            crc32($seed) % (self::LCG_MODULUS - 1)
        ) + 1;

        $samples = [];

        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $material = $this->gaussian(
                1.0,
                self::MATERIAL_UNCERTAINTY
            );

            $weight = $this->gaussian(
                1.0,
                self::WEIGHT_UNCERTAINTY
            );

            $samples[] = max(
                0.0,
                $co2 * $material * $weight
            );
        }

        sort($samples);

        $count = count($samples);

        $p5 = $samples[(int) floor($count * 0.05)];
        $p95 = $samples[(int) floor($count * 0.95)];

        $spread = $co2 > 0.0
            ? ($p95 - $p5) / $co2
            : 0.0;

        $confidence = max(
            0.0,
            min(
                1.0,
                1.0 - (
                    $spread - 2 * self::CONFIDENCE_BAND
                ) / 2
            )
        );

        // Store the result for future requests.
        $this->cache->save(
            json_encode($confidence, JSON_THROW_ON_ERROR),
            $cacheKey,
            [self::CACHE_TAG],
            self::CACHE_LIFETIME
        );

        // Temporary performance profiling.
        // $executionTime = microtime(true) - $startTime;

        // file_put_contents(
        //     BP . '/var/log/ecorating-profile.log',
        //     sprintf("%s %.6f\n", $seed, $executionTime),
        //     FILE_APPEND | LOCK_EX
        // );

        return $confidence;
    }

    private function gaussian(
        float $mean,
        float $stdDev
    ): float {
        $u1 = $this->next();
        $u2 = $this->next();

        return $mean + $stdDev
            * sqrt(-2.0 * log($u1))
            * cos(2.0 * M_PI * $u2);
    }

    private function next(): float
    {
        $this->state = (
            $this->state * self::LCG_MULTIPLIER
        ) % self::LCG_MODULUS;

        return $this->state / self::LCG_MODULUS;
    }
}