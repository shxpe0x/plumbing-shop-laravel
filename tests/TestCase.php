<?php

namespace Tests;

use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    /**
     * Подготовка тестового окружения:
     *  - сбрасываем кэш (включая RateLimiter buckets), чтобы throttle-middleware
     *    из routes/web.php не блокировал последовательные запросы из PBT-тестов;
     *  - сбрасываем кэш HomeController (home.* ключи), чтобы тесты видели
     *    свежее состояние БД.
     *
     * Это безопасно — тесты используют отдельный драйвер кэша (array в phpunit.xml)
     * либо in-memory storage, и сброс между тестами эквивалентен RefreshDatabase
     * для cache-слоя.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Сбрасываем все cache-stores. RateLimiter живёт в default cache.
        Cache::flush();
    }
}
