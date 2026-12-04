<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ProductService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ProductServiceTest extends TestCase
{
    #[DataProvider('validPrices')]
    public function test_calculates_discounted_variant_price(float $price, float $discount, float $expected): void
    {
        $this->assertSame($expected, (new ProductService)->calculateDiscountedPrice($price, $discount));
    }

    public static function validPrices(): array
    {
        return [[1000.0, 15.0, 850.0], [500.0, 0.0, 500.0], [500.0, 100.0, 0.0], [0.0, 50.0, 0.0], [99.99, 12.5, 87.49]];
    }

    #[DataProvider('invalidPrices')]
    public function test_rejects_invalid_price_or_discount(float $price, float $discount): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ProductService)->calculateDiscountedPrice($price, $discount);
    }

    public static function invalidPrices(): array
    {
        return [[-1.0, 10.0], [100.0, -1.0], [100.0, 100.01], [INF, 10.0], [100.0, NAN]];
    }
}
