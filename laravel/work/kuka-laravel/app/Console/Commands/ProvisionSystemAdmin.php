<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Support\Admin\SystemAdminIdentity;
use App\Support\PasswordRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\Console\Command\Command as SymfonyCommand;
use Throwable;

class ProvisionSystemAdmin extends Command
{
    protected $signature = 'smask:system-admin';

    protected $description = 'SMASK システム管理者を対話形式でProvisionまたは保守します。';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('このCommandは対話モード専用です。Passwordを引数や標準入力へ渡さないでください。');

            return SymfonyCommand::FAILURE;
        }

        $role = Role::query()->where('code', SystemAdminIdentity::ROLE)->first();
        if ($role === null) {
            $this->error('system_admin Roleが存在しません。先に承認済みMigrationを確認してください。');

            return SymfonyCommand::FAILURE;
        }

        $accounts = $this->systemAccounts();
        if ($accounts->count() > 1) {
            $this->error('system_adminが複数存在します。自動修復せず、SMASKの明示的な調査が必要です。');

            return SymfonyCommand::FAILURE;
        }

        if ($accounts->isEmpty()) {
            return $this->provision($role);
        }

        $account = $accounts->firstOrFail();
        if ($account->username !== SystemAdminIdentity::USERNAME) {
            $this->error('既存system_adminのログインIDがsmask-adminではありません。自動rename・保守は行わず、SMASKの明示的な修復が必要です。');

            return SymfonyCommand::FAILURE;
        }

        return $this->maintain($role, $account);
    }

    private function provision(Role $role): int
    {
        $data = [
            'username' => SystemAdminIdentity::USERNAME,
            'name' => SystemAdminIdentity::DISPLAY_NAME,
            'password' => (string) $this->secret('新しいパスワード'),
            'password_confirmation' => (string) $this->secret('新しいパスワード（確認）'),
        ];

        if (! $this->validateProvision($data)) {
            return SymfonyCommand::FAILURE;
        }

        try {
            DB::transaction(function () use ($role, $data): void {
                Role::query()->whereKey($role->getKey())->lockForUpdate()->firstOrFail();
                if ($this->systemAccounts(lock: true)->isNotEmpty()) {
                    throw new RuntimeException('処理中にsystem_adminが作成されました。再確認してください。');
                }

                $user = User::query()->create([
                    'username' => $data['username'],
                    'name' => $data['name'],
                    'password' => $data['password'],
                    'is_active' => true,
                ]);
                $user->roles()->sync([$role->getKey()]);
            }, 3);
        } catch (Throwable $error) {
            $this->error('system_adminを作成できませんでした。状態を自動修復せず終了します。');

            return SymfonyCommand::FAILURE;
        } finally {
            $data['password'] = '';
            $data['password_confirmation'] = '';
        }

        $this->info('SMASK システム管理者を1件Provisionしました。');

        return SymfonyCommand::SUCCESS;
    }

    private function maintain(Role $role, User $account): int
    {
        $this->line('既存system_adminを検出しました。新しいaccountは作成しません。');
        $this->line('対象ログインID: '.$account->username);
        if (! $this->confirm('このaccountを保守しますか？', false)) {
            $this->line('変更せず終了しました。');

            return SymfonyCommand::SUCCESS;
        }

        $data = [
            'name' => (string) $this->ask('表示名', $account->name),
            'password' => null,
            'password_confirmation' => null,
        ];
        if ($this->confirm('パスワードを更新しますか？ 既存Passwordを維持する場合はNOを選択してください。', false)) {
            $data['password'] = (string) $this->secret('新しいパスワード');
            $data['password_confirmation'] = (string) $this->secret('新しいパスワード（確認）');
        } else {
            $this->line('既存Passwordを維持します。');
        }

        if (! $this->validateMaintenance($data)) {
            return SymfonyCommand::FAILURE;
        }

        try {
            DB::transaction(function () use ($role, $account, $data): void {
                Role::query()->whereKey($role->getKey())->lockForUpdate()->firstOrFail();
                $accounts = $this->systemAccounts(lock: true);
                if ($accounts->count() !== 1 || ! $accounts->first()->is($account)) {
                    throw new RuntimeException('system_adminの状態が処理中に変化しました。自動修復せず終了します。');
                }

                $values = ['name' => $data['name'], 'is_active' => true];
                if (is_string($data['password']) && $data['password'] !== '') {
                    $values['password'] = $data['password'];
                }
                $account->update($values);
                $account->roles()->syncWithoutDetaching([$role->getKey()]);
            }, 3);
        } catch (Throwable $error) {
            $this->error('system_adminを保守できませんでした。状態を自動修復せず終了します。');

            return SymfonyCommand::FAILURE;
        } finally {
            $data['password'] = null;
            $data['password_confirmation'] = null;
        }

        $this->info('既存のSMASK システム管理者を更新し、active状態を維持しました。');

        return SymfonyCommand::SUCCESS;
    }

    /** @param array{username: string, name: string, password: string, password_confirmation: string} $data */
    private function validateProvision(array $data): bool
    {
        return $this->validateData($data, [
            'username' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')],
            'name' => ['required', 'string', 'max:100'],
            'password' => PasswordRules::rules(),
        ]);
    }

    /** @param array{name: string, password: ?string, password_confirmation: ?string} $data */
    private function validateMaintenance(array $data): bool
    {
        return $this->validateData($data, [
            'name' => ['required', 'string', 'max:100'],
            'password' => PasswordRules::rules(required: false),
        ]);
    }

    /** @param array<string, mixed> $data @param array<string, mixed> $rules */
    private function validateData(array $data, array $rules): bool
    {
        $validator = Validator::make($data, $rules, [], [
            'username' => 'ログインID',
            'name' => '表示名',
            'password' => 'パスワード',
        ]);
        if ($validator->passes()) {
            return true;
        }

        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }

        return false;
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, User> */
    private function systemAccounts(bool $lock = false)
    {
        $query = User::query()
            ->whereHas('roles', fn ($roles) => $roles->where('code', SystemAdminIdentity::ROLE))
            ->orderBy('users.id');
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get(['users.id', 'users.username', 'users.name', 'users.is_active']);
    }
}
