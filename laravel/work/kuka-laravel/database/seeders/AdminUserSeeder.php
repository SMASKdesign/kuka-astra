<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Support\Admin\SystemAdminIdentity;
use Illuminate\Database\Seeder;

/**
 * 開発用の管理者アカウント。Fortify は registerUser を無効にしているので、
 * ログインできるユーザーはここでしか作れない。本番では動かさない。
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('本番環境のため、開発用アカウントの作成をスキップしました。');

            return;
        }

        $password = (string) env('ADMIN_SEED_PASSWORD', 'admin');

        $accounts = [
            ['username' => (string) env('ADMIN_SEED_USERNAME', 'admin'), 'name' => '管理者', 'role' => 'super_admin'],
            ['username' => 'editor', 'name' => '価格編集者', 'role' => 'price_editor'],
        ];

        foreach ($accounts as $account) {
            if (strcasecmp($account['username'], SystemAdminIdentity::USERNAME) === 0) {
                $this->command?->warn('Protected canonical system administratorはSeeder対象外です。');

                continue;
            }

            $user = User::query()->updateOrCreate(
                ['username' => $account['username']],
                ['name' => $account['name'], 'password' => $password, 'is_active' => true],
            );

            $role = Role::query()->where('code', $account['role'])->first();
            if ($role === null) {
                $this->command?->warn("役割 {$account['role']} が見つかりません。RolePermissionSeeder を先に実行してください。");

                continue;
            }
            $user->roles()->sync([$role->id]);

            $this->command?->info("ID: {$account['username']}（{$account['role']}）を作成または更新しました。");
        }
    }
}
