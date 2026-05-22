<?php

declare(strict_types=1);

namespace App\Modules\SEO\Console;

use App\Modules\SEO\Services\SitemapService;
use Illuminate\Console\Command;

/**
 * Artisan-команда `seo:sitemap` — полная регенерация sitemap.
 *
 * Запускается планировщиком ежедневно (Requirement 21.4): см.
 * `Schedule::command('seo:sitemap')->daily()` в `routes/console.php`.
 * Может быть вызвана вручную для немедленного обновления.
 *
 * Validates: Requirements 21.4, 21.5.
 */
class GenerateSitemapCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'seo:sitemap';

    /**
     * @var string
     */
    protected $description = 'Сгенерировать sitemap.xml для Storefront (Requirements 21.4, 21.5)';

    public function handle(SitemapService $service): int
    {
        $path = $service->generate();
        $this->info('Sitemap создан: '.$path);

        return self::SUCCESS;
    }
}
