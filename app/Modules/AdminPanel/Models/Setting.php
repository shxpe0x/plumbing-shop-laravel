<?php

namespace App\Modules\AdminPanel\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Singleton model for store-wide settings.
 *
 * The `settings` table is used as a key-value singleton: there is at most one
 * row (id = 1). Use {@see self::current()} to obtain the active settings row,
 * which lazily creates a row populated with sensible defaults if missing.
 *
 * Validates: Requirements 16.1, 16.6.
 */
class Setting extends Model
{
    protected $table = 'settings';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'contact_phones',
        'contact_emails',
        'address',
        'working_hours',
        'delivery_methods',
        'payment_methods',
        'chat_enabled',
        'sms_enabled',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contact_phones' => 'array',
            'contact_emails' => 'array',
            'delivery_methods' => 'array',
            'payment_methods' => 'array',
            'chat_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
        ];
    }

    /**
     * Default contact phone numbers (1..5, each 5..20 chars).
     *
     * @return list<string>
     */
    public static function defaultContactPhones(): array
    {
        return ['+78001234567'];
    }

    /**
     * Default contact email addresses (1..3, ≤ 254 chars, local@domain).
     *
     * @return list<string>
     */
    public static function defaultContactEmails(): array
    {
        return ['info@plumbing-shop.local'];
    }

    /**
     * Default delivery methods, each with a name and tariff snapshot.
     *
     * @return list<array{name: string, price: int, days_min: int, days_max: int}>
     */
    public static function defaultDeliveryMethods(): array
    {
        return [
            ['name' => 'Курьер', 'price' => 500, 'days_min' => 1, 'days_max' => 3],
        ];
    }

    /**
     * Default payment methods, each with an enabled flag.
     *
     * @return list<array{name: string, enabled: bool}>
     */
    public static function defaultPaymentMethods(): array
    {
        return [
            ['name' => 'Онлайн', 'enabled' => true],
            ['name' => 'При получении', 'enabled' => true],
        ];
    }

    /**
     * Returns the singleton settings row, creating it with defaults if absent.
     *
     * The persisted row uses the canonical id = 1 so the table behaves as a
     * pure singleton key-value store. This method is safe to call from any
     * request lifecycle and is idempotent on re-run (e.g. during seeding).
     */
    public static function current(): self
    {
        /** @var self $setting */
        $setting = self::query()->firstOrCreate(
            ['id' => 1],
            [
                'contact_phones' => self::defaultContactPhones(),
                'contact_emails' => self::defaultContactEmails(),
                'address' => 'Москва, ул. Примерная, 1',
                'working_hours' => 'Пн-Пт 9:00-19:00, Сб-Вс 10:00-18:00',
                'delivery_methods' => self::defaultDeliveryMethods(),
                'payment_methods' => self::defaultPaymentMethods(),
                'chat_enabled' => false,
                'sms_enabled' => false,
            ],
        );

        return $setting;
    }
}
