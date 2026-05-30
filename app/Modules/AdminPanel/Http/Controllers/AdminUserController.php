<?php

declare(strict_types=1);

namespace App\Modules\AdminPanel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Services\RoleService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * AdminUserController — раздел «Пользователи» (Req 18.1, 18.3, 18.4, 18.6, 18.7).
 */
final class AdminUserController extends Controller
{
    public function __construct(private readonly RoleService $roles)
    {
    }

    public function index(Request $request): View
    {
        $q = User::query();

        if ($role = $request->query('role')) {
            $q->where('role', $role);
        }
        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }

        $users = $q->orderBy('id')->paginate(50)->appends($request->query());

        return view('admin.users.index', ['users' => $users]);
    }

    /**
     * Показать профиль пользователя в админке (Блок 4).
     */
    public function show(int $id): View
    {
        $user = User::query()->findOrFail($id);

        return view('admin.users.show', ['user' => $user]);
    }

    /**
     * Сохранить заметку администратора (Блок 4).
     */
    public function updateNote(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $user = User::query()->findOrFail($id);
        $user->update(['notes' => $data['notes'] ?? null]);

        return back()->with('status', 'Заметка сохранена.');
    }

    public function updateRole(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'in:'.implode(',', RoleService::ALLOWED_ROLES)],
        ]);

        $user = User::query()->findOrFail($id);

        // Запрет downgrade самого себя — даже не последнего админа.
        // Иначе действующий администратор может случайно лишить себя доступа
        // к админ-панели (особенно во время разработки).
        if ($request->user()->id === $user->id && $data['role'] !== \App\Models\User::ROLE_ADMINISTRATOR) {
            return back()->with('error', 'Нельзя понизить собственную роль через админ-панель.');
        }

        try {
            $this->roles->assignRole($user, $data['role']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Роль обновлена.');
    }

    public function deactivate(Request $request, int $id): RedirectResponse
    {
        $user = User::query()->findOrFail($id);

        try {
            $this->roles->deactivate($user, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Учётная запись деактивирована.');
    }

    public function activate(Request $request, int $id): RedirectResponse
    {
        $user = User::query()->findOrFail($id);
        $this->roles->activate($user);

        return back()->with('status', 'Учётная запись активирована.');
    }
}
