<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Порядок важен: товары требуют категорий, акции — товаров,
     * отзывы — товаров и пользователей, заказы — товаров.
     */
    public function run(): void
    {
        // Тестовые пользователи: customer, content_manager, administrator.
        // Пароль для всех: «password» (bcrypt cost 4 в .env.testing).
        User::query()->updateOrCreate(
            ['email' => 'admin@plumbing.local'],
            [
                'full_name' => 'Администратор',
                'password'  => Hash::make('password'),
                'phone'     => '+79990000001',
                'role'      => User::ROLE_ADMINISTRATOR,
                'status'    => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'manager@plumbing.local'],
            [
                'full_name' => 'Контент-менеджер',
                'password'  => Hash::make('password'),
                'phone'     => '+79990000002',
                'role'      => User::ROLE_CONTENT_MANAGER,
                'status'    => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'customer@plumbing.local'],
            [
                'full_name' => 'Иван Покупатель',
                'password'  => Hash::make('password'),
                'phone'     => '+79990000003',
                'role'      => User::ROLE_CUSTOMER,
                'status'    => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
                'address'   => 'г. Москва, ул. Тверская, д. 10, кв. 5',
            ],
        );

        $this->call([
            CategorySeeder::class,
            SettingsSeeder::class,
        ]);

        // Демо-данные (товары, баннеры, акции, отзывы, блог, регионы) —
        // НЕ запускаем под окружением `testing`, чтобы не замедлять тесты
        // и не создавать ненужных HTTP-запросов на Unsplash.
        if (! app()->environment('testing')) {
            $this->call([
                ProductSeeder::class,
                BannerSeeder::class,
                PromotionSeeder::class,
                ReviewSeeder::class,
                DeliveryRegionSeeder::class,
                BlogPostSeeder::class,
                OrderSeeder::class,
            ]);
        }
    }
}
