<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /** @var array<string, string> code => 表示名 */
    private const PERMISSIONS = [
        'admin.access' => '管理画面へアクセス',
        'prices.view' => '価格を参照',
        'prices.edit' => '価格下書きを編集',
        'prices.publish' => '価格を公開',
        'prices.history' => '価格履歴を参照',
        'news.manage' => 'お知らせを管理',
        'calendar.manage' => '営業カレンダーを管理',
        'documents.manage' => '公開文書を管理',
        'faq.manage' => 'よくある質問を管理',
        'faq.publish' => 'よくある質問を公開',
        'inquiries.view' => '問い合わせを参照',
        'inquiries.manage' => '問い合わせを更新',
        'inquiries.configure' => '問い合わせ分類を設定',
        'settings.manage' => 'サイト設定を管理',
        'users.manage' => '管理者と役割を管理',
        'audit.view' => '監査ログを参照',
        'system.access' => 'システム管理へアクセス',
        'pricing.diagnostics' => '価格取得診断を参照',
    ];

    /**
     * KUKA の業務管理者には Business 権限のみを付与する。
     *
     * @var array<string, array{name: string, permissions: array<int, string>}>
     */
    private const ROLES = [
        'super_admin' => ['name' => 'KUKA 業務管理者', 'permissions' => ['business:*']],
        'system_admin' => ['name' => 'SMASK システム管理者', 'permissions' => ['*']],
        'price_editor' => ['name' => '価格編集者', 'permissions' => [
            'admin.access', 'prices.view', 'prices.edit', 'prices.history',
        ]],
        'price_publisher' => ['name' => '価格公開者', 'permissions' => [
            'admin.access', 'prices.view', 'prices.publish', 'prices.history',
        ]],
        'content_editor' => ['name' => 'コンテンツ編集者', 'permissions' => [
            'admin.access', 'news.manage', 'calendar.manage', 'documents.manage', 'faq.manage',
        ]],
        'inquiry_operator' => ['name' => '問い合わせ担当者', 'permissions' => [
            'admin.access', 'inquiries.view', 'inquiries.manage',
        ]],
        'auditor' => ['name' => '監査担当者', 'permissions' => [
            'admin.access', 'prices.view', 'prices.history', 'audit.view',
        ]],
    ];

    public function run(): void
    {
        $permissions = [];
        foreach (self::PERMISSIONS as $code => $name) {
            $permissions[$code] = Permission::query()->updateOrCreate(['code' => $code], ['name' => $name]);
        }

        foreach (self::ROLES as $code => $definition) {
            $role = Role::query()->updateOrCreate(['code' => $code], ['name' => $definition['name']]);
            $granted = match ($definition['permissions']) {
                ['*'] => array_keys(self::PERMISSIONS),
                ['business:*'] => array_values(array_diff(array_keys(self::PERMISSIONS), ['system.access', 'pricing.diagnostics'])),
                default => $definition['permissions'],
            };
            $role->permissions()->sync(array_map(fn (string $c): int => $permissions[$c]->id, $granted));
        }

        $this->command?->info(sprintf(
            '役割 %d 件 / 権限 %d 件を登録しました。',
            count(self::ROLES),
            count(self::PERMISSIONS),
        ));
    }
}
