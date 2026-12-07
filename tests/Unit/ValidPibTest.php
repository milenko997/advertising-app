<?php

namespace Tests\Unit;

use App\Rules\ValidPib;
use PHPUnit\Framework\TestCase;

class ValidPibTest extends TestCase
{
    public function test_accepts_pib_with_correct_check_digit(): void
    {
        $this->assertTrue(ValidPib::isValid('100002887'));
    }

    public function test_rejects_wrong_check_digit(): void
    {
        $this->assertFalse(ValidPib::isValid('100002886'));
        $this->assertFalse(ValidPib::isValid('123456789'));
    }

    public function test_rejects_wrong_length_or_non_digits(): void
    {
        foreach (['', '10000288', '1000028870', '10000288a', '100 002 887'] as $pib) {
            $this->assertFalse(ValidPib::isValid($pib), $pib);
        }
    }
}
