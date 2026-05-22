<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * RoleService — управление ролями и статусом активности пользователей.
 *
 * Поддерживает ровно три роли (Customer, Content_Manager, Administrator) —
 * каждому пользователю назначается одна роль одновременно (Req 18.2).
 *
 * Инвариант системы (Req 18.4, 18.7): в любой момент времени должен оставаться
 * как минимум один активный пользователь с ролью Administrator. Любая операция,
 * способная нарушить этот инвариант (снятие роли administrator, деактивация
 * единственного админа), отклоняется и БД остаётся в неизменном состоянии.
 *
 * Дополнительно (Req 18.7): администратор не может деактивировать собственную
 * учётную запись.
 *
 * Сообщение «Учётная запись отключена» при попытке входа с status=deactivated
 * формирует RoleMiddleware/AuthService — задача этого сервиса лишь корректно
 * перевести запись в статус `deactivated` (Req 18.6).
 *
 * Requirements: 18.2, 18.3, 18.4, 18.6, 18.7
 */
final class RoleService
{
    /**
     * Допустимые роли. Любое значение вне набора отклоняется (Req 18.2).
     *
     * @var array<int, string>
     */
    public const ALLOWED_ROLES = [
        User::ROLE_CUSTOMER,
        User::ROLE_CONTENT_MANAGER,
        User::ROLE_ADMINISTRATOR,
    ];

    /**
     * Назначить новую роль. Атомарно, под транзакцией с pessimistic lock на
     * пересчёт инварианта количества активных Administrator.
     *
     * Бросает DomainException, если:
     *  - $newRole не из набора {customer, content_manager, administrator}
     *    (нормализация дисциплины ролей, Req 18.2).
     *  - снятие роли administrator оставило бы 0 активных Administrator
     *    (Req 18.4).
     *
     * Идемпотентен: назначение той же роли — допустимый no-op (валидация
     * инварианта не требуется, поскольку число Administrator не меняется).
     */
    public function assignRole(User $user, string $newRole): void
    {
        if (! in_array($newRole, self::ALLOWED_ROLES, true)) {
            throw new DomainException(sprintf('Unknown role "%s".', $newRole));
        }

        DB::transaction(function () use ($user, $newRole): void {
            // Свежий снимок пользователя на случай, если его статус/роль
            // изменились между загрузкой контроллером и применением операции.
            /** @var User $fresh */
            $fresh = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($fresh->role === $newRole) {
                // Идемпотентный no-op: роль уже такая, инвариант не нарушается.
                $user->setRawAttributes($fresh->getAttributes(), sync: true);
                return;
            }

            // Если у пользователя сейчас роль administrator и он активен,
            // снятие этой роли уменьшит число активных Administrator на 1 —
            // обязаны убедиться, что есть хотя бы ещё один активный admin.
            $isLosingAdminRole = $fresh->role === User::ROLE_ADMINISTRATOR
                && $fresh->status === User::STATUS_ACTIVE
                && $newRole !== User::ROLE_ADMINISTRATOR;

            if ($isLosingAdminRole) {
                $this->ensureAtLeastOneActiveAdmin(excludeUserId: $fresh->id);
            }

            $fresh->role = $newRole;
            $fresh->save();

            // Синхронизируем переданный экземпляр модели, чтобы вызывающий
            // код видел обновлённые поля без повторного запроса.
            $user->setRawAttributes($fresh->getAttributes(), sync: true);
        });
    }

    /**
     * Деактивировать учётную запись (Req 18.6, 18.7).
     *
     * Бросает DomainException, если:
     *  - $actor совпадает с $user (запрет деактивации собственной учётной
     *    записи, Req 18.7);
     *  - деактивация оставила бы 0 активных Administrator (Req 18.7).
     *
     * Данные пользователя не удаляются — меняется только статус (Req 18.6).
     * Идемпотентен: повторная деактивация уже деактивированного — no-op.
     */
    public function deactivate(User $user, ?User $actor = null): void
    {
        if ($actor !== null && $actor->id === $user->id) {
            throw new DomainException('Cannot deactivate own account.');
        }

        DB::transaction(function () use ($user): void {
            /** @var User $fresh */
            $fresh = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($fresh->status === User::STATUS_DEACTIVATED) {
                // Уже деактивирован — операция уже выполнена.
                $user->setRawAttributes($fresh->getAttributes(), sync: true);
                return;
            }

            $isActiveAdministrator = $fresh->role === User::ROLE_ADMINISTRATOR
                && $fresh->status === User::STATUS_ACTIVE;

            if ($isActiveAdministrator) {
                $this->ensureAtLeastOneActiveAdmin(excludeUserId: $fresh->id);
            }

            $fresh->status = User::STATUS_DEACTIVATED;
            $fresh->save();

            $user->setRawAttributes($fresh->getAttributes(), sync: true);
        });
    }

    /**
     * Активировать учётную запись (обратная операция к deactivate, Req 18.6).
     *
     * Идемпотентен. Не нарушает инвариант ни в одном из направлений.
     */
    public function activate(User $user): void
    {
        DB::transaction(function () use ($user): void {
            /** @var User $fresh */
            $fresh = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($fresh->status === User::STATUS_ACTIVE) {
                $user->setRawAttributes($fresh->getAttributes(), sync: true);
                return;
            }

            $fresh->status = User::STATUS_ACTIVE;
            $fresh->save();

            $user->setRawAttributes($fresh->getAttributes(), sync: true);
        });
    }

    /**
     * Инвариант (Req 18.4, 18.7): после применения операции в системе
     * остаётся минимум 1 активный Administrator.
     *
     * Если $excludeUserId передан, текущий пользователь исключается из подсчёта —
     * это позволяет проверить «останется ли хотя бы один admin КРОМЕ меня»
     * до того, как изменение применено к БД.
     *
     * Бросает DomainException при нарушении.
     */
    public function ensureAtLeastOneActiveAdmin(?int $excludeUserId = null): void
    {
        $query = User::query()
            ->where('role', User::ROLE_ADMINISTRATOR)
            ->where('status', User::STATUS_ACTIVE);

        if ($excludeUserId !== null) {
            $query->where('id', '!=', $excludeUserId);
        }

        if (! $query->exists()) {
            throw new DomainException(
                'В системе должен оставаться хотя бы один активный Administrator.'
            );
        }
    }
}
