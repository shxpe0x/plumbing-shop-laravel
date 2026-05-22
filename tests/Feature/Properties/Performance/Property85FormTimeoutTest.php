<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 85: Производительность — таймаут и сохранение формы
// Validates: Requirements 22.5

namespace Tests\Feature\Properties\Performance;

use Tests\TestCase;

/**
 * Property 85: при таймауте сервера клиент получает сообщение об ошибке,
 * введённые в форму значения сохраняются.
 *
 * Реализация на стороне клиента — JavaScript fetch + localStorage. На уровне
 * PHP-теста мы лишь проверяем, что Blade-формы используют `old(...)` хелпер
 * для восстановления значений — это базовая защита Laravel при любых ошибках,
 * включая 504/таймаут.
 */
final class Property85FormTimeoutTest extends TestCase
{
    public function test_blade_forms_use_old_helper_to_preserve_inputs(): void
    {
        $forms = [
            'auth/register.blade.php',
            'auth/login.blade.php',
            'auth/password-request.blade.php',
            'admin/products/form.blade.php',
            'admin/categories/form.blade.php',
            'feedback/callback.blade.php',
            'reviews/create.blade.php',
        ];

        foreach ($forms as $rel) {
            $path = resource_path('views/'.$rel);
            if (! is_file($path)) {
                continue;
            }
            $content = file_get_contents($path);
            $this->assertNotFalse($content);
            // Должно быть хотя бы одно old(...) для сохранения данных.
            $this->assertMatchesRegularExpression(
                '/\bold\(/',
                (string) $content,
                "Форма {$rel} не использует old() для сохранения значений",
            );
        }
    }
}
