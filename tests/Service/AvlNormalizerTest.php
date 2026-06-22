<?php

namespace App\Tests\Service;

use App\Service\AvlNormalizer;
use PHPUnit\Framework\TestCase;

class AvlNormalizerTest extends TestCase
{
    private AvlNormalizer $normalizer;

    protected function setUp(): void
    {
        $this->normalizer = new AvlNormalizer();
    }

    public function testNormalizesNumericKeys(): void
    {
        $result = $this->normalizer->normalize([
            '1' => 1781849860.548,
            '2' => 54.6872,
            '3' => 25.2797,
            '216' => 128340000,
            '86' => 47200000,
            '231' => 'ABC',
            '232' => '123',
        ]);

        $this->assertSame(1781849860.548, $result['timestamp']);
        $this->assertSame(54.6872, $result['latitude']);
        $this->assertSame(25.2797, $result['longitude']);
        $this->assertSame(128340000, $result['totalOdometer']);
        $this->assertSame(47200000, $result['engineTotalFuelUsed']);
        $this->assertSame('ABC', $result['vehicleRegistrationNumberPart1']);
        $this->assertSame('123', $result['vehicleRegistrationNumberPart2']);
    }

    public function testNormalizesNamedKeys(): void
    {
        $result = $this->normalizer->normalize([
            'timestamp' => 1781849860.548,
            'latitude' => 54.6872,
            'longitude' => 25.2797,
            'totalOdometer' => 128340000,
        ]);

        $this->assertSame(1781849860.548, $result['timestamp']);
        $this->assertSame(54.6872, $result['latitude']);
        $this->assertSame(25.2797, $result['longitude']);
        $this->assertSame(128340000, $result['totalOdometer']);
    }

    public function testIgnoresUnknownKeys(): void
    {
        $result = $this->normalizer->normalize([
            '999' => 'unknown',
            'unknownField' => 'value',
            '1' => 1781849860.548,
        ]);

        $this->assertArrayNotHasKey('999', $result);
        $this->assertArrayNotHasKey('unknownField', $result);
        $this->assertArrayHasKey('timestamp', $result);
    }

    public function testMixedKeys(): void
    {
        $result = $this->normalizer->normalize([
            '1' => 1781849860.548,
            'latitude' => 54.6872,
            '3' => 25.2797,
        ]);

        $this->assertArrayHasKey('timestamp', $result);
        $this->assertArrayHasKey('latitude', $result);
        $this->assertArrayHasKey('longitude', $result);
    }
}
