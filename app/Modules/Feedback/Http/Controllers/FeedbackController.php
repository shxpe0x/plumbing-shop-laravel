<?php

declare(strict_types=1);

namespace App\Modules\Feedback\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AdminPanel\Models\Setting;
use App\Modules\Feedback\Http\Requests\FeedbackRequest;
use App\Modules\Notification\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * FeedbackController — формы обратной связи (Req 10.1–10.8, 11.4).
 *
 *  - showCallback  — показать форму обратного звонка.
 *  - submit        — обработать форму (callback | contact_main | contact_compact),
 *                    сохранить заявку в `feedback_requests` и поставить
 *                    уведомление в очередь администратору.
 */
final class FeedbackController extends Controller
{
    public function __construct(private readonly NotificationDispatcher $notifier)
    {
    }

    public function showCallback(): View
    {
        return view('feedback.callback');
    }

    public function submit(FeedbackRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $kind = (string) $data['kind'];

        $id = DB::table('feedback_requests')->insertGetId([
            'kind'           => $kind,
            'name'           => $data['name'],
            'email'          => $data['email']   ?? null,
            'phone'          => $data['phone']   ?? null,
            'subject'        => $data['subject'] ?? null,
            'message'        => $data['message'] ?? null,
            'preferred_time' => $data['preferred_time'] ?? null,
            'status'         => 'new',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        // Уведомление Администратору (Req 10.3, 10.8 — ретраи делает Notifier).
        $adminEmail = Setting::current()->contact_emails[0] ?? 'admin@example.com';
        $this->notifier->email(
            $adminEmail,
            'feedback_admin',
            ['feedback_id' => $id, 'kind' => $kind, 'name' => $data['name']],
            target: 'feedback',
            targetId: $id,
        );

        return back()->with('feedback_status', 'Ваше обращение принято. Мы свяжемся с вами в ближайшее время.');
    }
}
