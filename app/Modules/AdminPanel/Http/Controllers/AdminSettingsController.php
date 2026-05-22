<?php

declare(strict_types=1);

namespace App\Modules\AdminPanel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AdminPanel\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * AdminSettingsController — настройки магазина (Req 16.1–16.8).
 */
final class AdminSettingsController extends Controller
{
    public function show(): View
    {
        return view('admin.settings.show', [
            'settings' => Setting::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'contact_phones'   => ['required', 'array', 'min:1', 'max:5'],
            'contact_phones.*' => ['required', 'string', 'min:5', 'max:20'],
            'contact_emails'   => ['required', 'array', 'min:1', 'max:3'],
            'contact_emails.*' => ['required', 'email:rfc', 'max:254'],
            'address'          => ['required', 'string', 'min:5', 'max:500'],
            'working_hours'    => ['nullable', 'string', 'max:500'],
            'chat_enabled'     => ['nullable', 'boolean'],
            'sms_enabled'      => ['nullable', 'boolean'],
        ], [
            'contact_phones.*.min' => 'Телефон должен содержать не менее :min символов.',
        ]);

        $settings = Setting::current();
        $settings->fill([
            'contact_phones' => array_values($data['contact_phones']),
            'contact_emails' => array_values($data['contact_emails']),
            'address'        => $data['address'],
            'working_hours'  => $data['working_hours'] ?? '',
            'chat_enabled'   => (bool) ($data['chat_enabled'] ?? false),
            'sms_enabled'    => (bool) ($data['sms_enabled']  ?? false),
        ])->save();

        Cache::flush();

        return back()->with('status', 'Настройки сохранены.');
    }
}
