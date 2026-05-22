<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Ежедневная регенерация sitemap.xml (Requirement 21.4).
// Команда `seo:sitemap` реализована в App\Modules\SEO\Console\GenerateSitemapCommand.
// Класс лежит вне стандартного app/Console/Commands и не подхватывается
// авто-обнаружением, поэтому регистрируем его в Artisan вручную при старте
// приложения (Laravel 11 использует Illuminate\Console\Application::starting).
Illuminate\Console\Application::starting(function ($artisan) {
    $artisan->resolve(\App\Modules\SEO\Console\GenerateSitemapCommand::class);
});

Illuminate\Support\Facades\Schedule::command('seo:sitemap')->daily();
