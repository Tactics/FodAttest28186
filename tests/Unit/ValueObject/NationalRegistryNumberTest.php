<?php

namespace Tests\Unit\ValueObject;

use Assert\AssertionFailedException;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\TestCase;
use Tactics\FodAttest28186\ValueObject\DayOfBirth;
use Tactics\FodAttest28186\ValueObject\NationalRegistryNumber;

final class NationalRegistryNumberTest extends TestCase
{
    /**
     * @dataProvider dayOfBirthProvider
     * @testdox Test $testcase.
     */
    public function testDayOfBirthCalculation(
        DayOfBirth $birth,
        string $rnn,
        string $testcase,
        callable $test
    ): void {
        $nr = NationalRegistryNumber::fromString($rnn);
        $result = $nr->dayOfBirth()->isSameDay(DateTimeImmutable::createFromFormat('d-m-Y', $birth->format()));
        $test($result, $testcase);
    }

    /**
     * @dataProvider validNationalRegistryNumberProvider
     * @testdox Test $testcase.
     */
    public function testValidNationalRegistryNumber(
        string $rnn,
        string $testcase,
        callable $test
    ): void {
        $nr = NationalRegistryNumber::fromString($rnn);
        $test($nr->value());
    }

    public function testNationalRegistryNumberCanNotBeCreatedFromInvalidString(): void
    {
        $this->expectException(AssertionFailedException::class);
        NationalRegistryNumber::fromString('86.04.V1-125.86');
    }

    public function dayOfBirthProvider(): Generator
    {
        yield [
            'birth' => DayOfBirth::fromDateTime(DateTimeImmutable::createFromFormat('Y-m-d', '1986-04-25')),
            'rnn' => '86.04.25-125.86',
            'testcase' => 'day of birth can be calculated from national registry number',
            'test' => function ($result, $message) {
                self::assertTrue(
                    $result,
                    $message
                );
            },
        ];
    }

    public function validNationalRegistryNumberProvider(): Generator
    {
        yield [
            'rnn' => '86.04.25-125.86',
            'testcase' => 'national registry number can be created from formatted valid rrn string',
            'test' => function ($actual) {
                self::assertEquals(
                    '86042512586',
                    $actual
                );
            },
        ];

        yield [
            'rnn' => '90090230041',
            'testcase' => 'national registry number can be created from unformatted rrn string',
            'test' => function ($actual) {
                self::assertEquals(
                    90090230041,
                    $actual
                );
            },
        ];
    }

    /**
     * @dataProvider invalidNationalRegistryNumberProvider
     */
    public function testInvalidNationalRegistryNumbersAreRejected(string $rnn): void
    {
        $this->expectException(AssertionFailedException::class);
        NationalRegistryNumber::fromString($rnn);
    }

    public function invalidNationalRegistryNumberProvider(): array
    {
        return [
            'wrong check digits' => ['80031507711'],
            'too short' => ['8003150771'],
            'too long' => ['800315077100'],
            'letters' => ['8003150771A'],
            'empty' => [''],
            'counter 000' => ['80031500087'],
            'counter 999' => ['80031599958'],
            'impossible date' => ['80023007738'],
            'month out of range' => ['80131507780'],
        ];
    }

    /**
     * @dataProvider birthdayProvider
     */
    public function testTheDayOfBirthIsDerivedFromTheNationalRegistryNumber(string $rnn, string $expected): void
    {
        $this->assertEquals($expected, NationalRegistryNumber::fromString($rnn)->dayOfBirth()->format());
    }

    public function birthdayProvider(): array
    {
        return [
            'born before 2000' => ['80.03.15-077.10', '15-03-1980'],
            'born after 2000' => ['15061012360', '10-06-2015'],
            'leap day after 2000' => ['04022901221', '29-02-2004'],
            'bis number with known gender' => ['90412001213', '20-01-1990'],
            'self assigned number' => ['01620300501', '03-02-2001'],
        ];
    }

    public function testABisNumberWithUnknownBirthdayIsValidButHasNoDayOfBirth(): void
    {
        $nr = NationalRegistryNumber::fromString('90400001224');
        $this->assertEquals('90400001224', $nr->value());

        $this->expectException(AssertionFailedException::class);
        $nr->dayOfBirth();
    }
}
