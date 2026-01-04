<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\ValueObjects\Money;
use App\Exceptions\WalletExceptions\InvalidAmountException;

class MoneyValueObjectTest extends TestCase
{
    public function test_can_create_money_from_minor_units()
    {
        $money = Money::fromMinorUnits(10050);

        $this->assertEquals(10050, $money->toMinorUnits());
        $this->assertEquals(100.50, $money->toMajorUnits());
    }

    public function test_can_create_money_from_major_units()
    {
        $money = Money::fromMajorUnits(100.50);

        $this->assertEquals(10050, $money->toMinorUnits());
        $this->assertEquals(100.50, $money->toMajorUnits());
    }

    public function test_cannot_create_negative_money()
    {
        $this->expectException(InvalidAmountException::class);

        Money::fromMinorUnits(-100);
    }

    public function test_can_add_money()
    {
        $money1 = Money::fromMinorUnits(1000);
        $money2 = Money::fromMinorUnits(500);

        $result = $money1->add($money2);

        $this->assertEquals(1500, $result->toMinorUnits());
    }

    public function test_can_subtract_money()
    {
        $money1 = Money::fromMinorUnits(1000);
        $money2 = Money::fromMinorUnits(300);

        $result = $money1->subtract($money2);

        $this->assertEquals(700, $result->toMinorUnits());
    }

    public function test_can_multiply_money()
    {
        $money = Money::fromMinorUnits(100);

        $result = $money->multiply(2);

        $this->assertEquals(200, $result->toMinorUnits());
    }

    public function test_can_compare_money()
    {
        $money1 = Money::fromMinorUnits(1000);
        $money2 = Money::fromMinorUnits(500);
        $money3 = Money::fromMinorUnits(1000);

        $this->assertTrue($money1->greaterThan($money2));
        $this->assertFalse($money2->greaterThan($money1));
        $this->assertTrue($money1->equals($money3));
    }

    public function test_validates_for_transaction()
    {
        $money = Money::fromMinorUnits(100);

        $money->validateForTransaction(); // Should not throw

        $this->assertTrue(true);
    }

    public function test_zero_amount_fails_transaction_validation()
    {
        $this->expectException(InvalidAmountException::class);
        $this->expectExceptionMessage('Transaction amount must be greater than zero');

        $money = Money::fromMinorUnits(0);
        $money->validateForTransaction();
    }

    public function test_formats_money_correctly()
    {
        $money = Money::fromMinorUnits(12345);

        $this->assertEquals('123.45', $money->format());
        $this->assertEquals('123.45 USD', $money->format('USD'));
    }
}

