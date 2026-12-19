<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\Admin\LoginRevoker;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Support\PasswordRules;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $users = User::query()->with('roles')->orderBy('id')->paginate(30);
        $assignableRoles = Role::query()->where('code', '!=', 'system_admin');
        if (! $this->isSystemAdmin($request)) {
            $assignableRoles->where('code', '!=', 'super_admin');
        }

        return response()->json([
            'data' => $users->getCollection()->map(fn (User $user) => $this->item($user))->values(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'total' => $users->total(),
                'roles' => $assignableRoles->orderBy('id')->get()->map(fn (Role $role): array => [
                    'code' => $role->code,
                    'name' => $role->name,
                ])->values(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $user = DB::transaction(function () use ($request, $data): User {
            $this->lockAdminMembership();
            $roles = Role::query()->whereIn('code', $data['roles'])->get();
            $user = User::query()->create([
                'username' => $data['username'],
                'name' => $data['name'],
                'password' => $data['password'],
                'is_active' => $data['is_active'],
            ]);
            $user->roles()->sync($roles->pluck('id'));
            $this->audit->record('user.created', $request->user(), $user, [], $this->item($user->load('roles')), [
                'roles' => $roles->pluck('code')->all(),
            ]);

            return $user;
        }, 3);

        return response()->json(['data' => $this->item($user->load('roles')), 'message' => '管理者を追加しました。'], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->guardSystemAccount($user);
        $this->guardBusinessAdminAccount($request, $user);
        $data = $this->validated($request, $user);
        $after = DB::transaction(function () use ($request, $user, $data): array {
            $this->lockAdminMembership();
            // Route bindingで取得済みのモデルを使わず、ロック待機後の現行値を読む。
            $target = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $this->guardSystemAccount($target);
            $this->guardBusinessAdminAccount($request, $target);
            $this->guardLastAdmin($request, $target, $data['roles'], (bool) $data['is_active']);
            $before = $this->item($target->load('roles'));
            $values = [
                'username' => $data['username'],
                'name' => $data['name'],
                'is_active' => $data['is_active'],
            ];
            if (($data['password'] ?? '') !== '') {
                $values['password'] = $data['password'];
            }
            $target->update($values);
            if (isset($values['password'])) {
                // 別の管理者がパスワードを変えたときは、対象者のログインをすべて切る。
                // 自分自身を変えたときは、いま操作している画面だけ残す。
                $keepSessionId = $target->is($request->user()) ? $request->session()->getId() : null;
                LoginRevoker::revoke($target, $keepSessionId);
            }
            $target->roles()->sync(Role::query()->whereIn('code', $data['roles'])->pluck('id'));
            $after = $this->item($target->fresh('roles'));
            $this->audit->record('user.updated', $request->user(), $target, $before, $after);

            return $after;
        }, 3);

        return response()->json(['data' => $after, 'message' => '管理者を更新しました。']);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->guardSystemAccount($user);
        $this->guardBusinessAdminAccount($request, $user);
        DB::transaction(function () use ($request, $user): void {
            $this->lockAdminMembership();
            $target = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $this->guardSystemAccount($target);
            $this->guardBusinessAdminAccount($request, $target);
            $this->guardLastAdmin($request, $target, [], false);
            $this->audit->record('user.deleted', $request->user(), $target, $this->item($target->load('roles')), [], [
                'username' => $target->username,
            ]);
            $target->roles()->detach();
            $target->delete();
        }, 3);

        return response()->json(['data' => null, 'message' => '管理者を削除しました。']);
    }

    /** 全管理者変更が同じ永続行を最初にロックし、人数の不変条件を直列化する。 */
    private function lockAdminMembership(): void
    {
        Role::query()->where('code', 'super_admin')->lockForUpdate()->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'username' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user?->getKey())],
            'name' => ['required', 'string', 'max:100'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::exists('roles', 'code'), Rule::notIn($this->isSystemAdmin($request)
                ? ['system_admin']
                : ['system_admin', 'super_admin'])],
            'is_active' => ['required', 'boolean'],
            // パスワード規則はパスワード変更画面と揃える
            'password' => PasswordRules::rules(required: $user === null),
        ], [], [
            'username' => 'ログインID',
            'name' => '氏名',
            'roles' => '役割',
            'password' => 'パスワード',
        ]);
    }

    private function guardSystemAccount(User $user): void
    {
        abort_if($user->hasRole('system_admin'), 403, 'システム管理者はこの画面から変更できません。');
    }

    private function guardBusinessAdminAccount(Request $request, User $user): void
    {
        abort_if(
            $user->hasRole('super_admin') && ! $this->isSystemAdmin($request),
            403,
            'KUKA 業務管理者の変更はSMASK システム管理者だけが実行できます。',
        );
    }

    private function isSystemAdmin(Request $request): bool
    {
        $actor = $request->user();

        return $actor instanceof User && $actor->hasRole('system_admin');
    }

    /**
     * KUKA 業務管理者が誰もいなくなる操作を防ぐ。自分で自分の権限を落とす事故も止める。
     *
     * @param  array<int, string>  $nextRoles
     */
    private function guardLastAdmin(Request $request, User $target, array $nextRoles, bool $nextActive): void
    {
        if (! $target->hasRole('super_admin')) {
            return;
        }

        $losesAdmin = ! in_array('super_admin', $nextRoles, true) || ! $nextActive;
        if (! $losesAdmin) {
            return;
        }

        if ($target->is($request->user())) {
            throw ValidationException::withMessages(['roles' => ['ログイン中の自分のKUKA 業務管理者権限は外せません。']]);
        }

        $remaining = User::query()
            ->where('is_active', true)
            ->whereKeyNot($target->getKey())
            ->whereHas('roles', fn ($query) => $query->where('code', 'super_admin'))
            // MySQL REPEATABLE READでも待機前のsnapshotではなく最新の確定値を使う。
            ->lockForUpdate()
            ->get(['users.id'])
            ->count();

        if ($remaining === 0) {
            throw ValidationException::withMessages(['roles' => ['最後のKUKA 業務管理者は権限変更・停止・削除できません。']]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function item(User $user): array
    {
        return [
            'id' => $user->getKey(),
            'username' => $user->username,
            'name' => $user->name,
            'roles' => $user->roles->pluck('code')->values(),
            'role_names' => $user->roles->pluck('name')->values(),
            'is_active' => (bool) $user->is_active,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'is_system_managed' => $user->hasRole('system_admin'),
        ];
    }
}
