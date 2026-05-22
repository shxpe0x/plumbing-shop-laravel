<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 36: Маска телефона в формах обратной связи
// Validates: Requirements 10.6

namespace Tests\Feature\Properties\Feedback;

use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class Property36PhoneMaskTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    private const PHONE_MASK = '/^(\+7\d{10}|8\d{10})$/';

    public function test_phone_field_accepts_only_strings_matching_mask(): void
    {
        $this
            ->forAll(Generator\elements([
                ['+71234567890', true],
                ['+79991234567', true],
                ['81234567890', true],
                ['89991234567', true],
                ['+71234',     false],
                ['7991234567', false],
                ['89999999',   false],
                ['+1234567890', false],
                ['letters', false],
                ['', false],
                ['8123456789012345', false],
            ]))
            ->then(function (array $pair): void {
                [$phone, $expectedValid] = $pair;
                $v = Validator::make(
                    ['phone' => $phone],
                    ['phone' => ['required', 'regex:'.self::PHONE_MASK]],
                );
                $this->assertSame($expectedValid, ! $v->fails(),
                    "Валидация маски сломалась для: {$phone}");
            });
    }
}
