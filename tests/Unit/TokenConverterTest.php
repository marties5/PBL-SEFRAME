<?php

namespace Tests\Unit;

use App\Services\Payment\TokenConverter;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Test vector #1–#7 dari POINT-METHODE-CONVERTION.md (bagian 4).
 */
class TokenConverterTest extends TestCase
{
    private TokenConverter $converter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->converter = new TokenConverter;
    }

    public function test_vector_1_no_promo(): void
    {
        $base = $this->converter->baseTokens(100000, 1, 1000);

        $this->assertSame(100, $base);
        $this->assertSame(0, $this->converter->remainderIdr(100000, $base, 1, 1000));
    }

    public function test_vector_2_percent_bonus(): void
    {
        $base = $this->converter->baseTokens(100000, 1, 1000);
        $bonus = $this->converter->percentBonus($base, 1000);

        $this->assertSame(100, $base);
        $this->assertSame(10, $bonus);
        $this->assertSame(110, $base + $bonus);
    }

    public function test_vector_3_multiplier_rate(): void
    {
        $this->assertSame(150, $this->converter->baseTokens(10000, 15, 1000));
    }

    public function test_vector_4_rounding_remainder(): void
    {
        $base = $this->converter->baseTokens(1500, 1, 1000);

        $this->assertSame(1, $base);
        $this->assertSame(500, $this->converter->remainderIdr(1500, $base, 1, 1000));
    }

    public function test_vector_5_bonus_is_floored(): void
    {
        $this->assertSame(10, $this->converter->percentBonus(105, 1000));
    }

    public function test_vector_6_bonus_cap(): void
    {
        $bonus = $this->converter->percentBonus(10000, 1000);

        $this->assertSame(1000, $bonus);
        $this->assertSame(500, $this->converter->capBonus($bonus, 500));
        $this->assertSame(1000, $this->converter->capBonus($bonus, null));
    }

    public function test_vector_7_amount_not_multiple_of_step_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->converter->assertValidAmount(1500, 1000, 5_000_000, 1000);
    }

    public function test_amount_outside_min_max_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->converter->assertValidAmount(500, 1000, 5_000_000, 1000);
    }
}
