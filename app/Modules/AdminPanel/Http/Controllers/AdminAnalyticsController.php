<?php

declare(strict_types=1);

namespace App\Modules\AdminPanel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Services\AnalyticsService;
use App\Modules\Analytics\Services\DateRange;
use Carbon\Carbon as CarbonCore;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * AdminAnalyticsController — отчёты Analytics_Module (Req 17.1–17.8).
 */
final class AdminAnalyticsController extends Controller
{
    public function __construct(private readonly AnalyticsService $service)
    {
    }

    public function index(Request $request): View
    {
        $from = $request->query('from', Carbon::now()->subDays(30)->toDateString());
        $to   = $request->query('to', Carbon::now()->toDateString());

        $error = null;
        $sales = $traffic = $activity = $conversion = null;

        try {
            $range = new DateRange(
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay()
            );

            $sales      = $this->service->sales($range, AnalyticsService::GROUP_DAY);
            $traffic    = $this->service->traffic($range);
            $activity   = $this->service->userActivity($range);
            $conversion = $this->service->conversion($range);
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        return view('admin.analytics.index', [
            'from'       => $from,
            'to'         => $to,
            'sales'      => $sales,
            'traffic'    => $traffic,
            'activity'   => $activity,
            'conversion' => $conversion,
            'error'      => $error,
        ]);
    }
}
