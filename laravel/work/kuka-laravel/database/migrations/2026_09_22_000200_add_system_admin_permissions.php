<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const BUSINESS_PERMISSIONS = [
        'admin.access' => '管理画面へアクセス',
        'prices.view' => '価格を参照',
        'prices.edit' => '価格下書きを編集',
        'prices.publish' => '価格を公開',
        'prices.history' => '価格履歴を参照',
        'news.manage' => 'お知らせを管理',
        'calendar.manage' => '営業カレンダーを管理',
        'documents.manage' => '公開文書を管理',
        'inquiries.view' => '問い合わせを参照',
        'inquiries.manage' => '問い合わせを更新',
        'inquiries.configure' => '問い合わせ分類を設定',
        'settings.manage' => 'サイト設定を管理',
        'users.manage' => '管理者と役割を管理',
        'audit.view' => '監査ログを参照',
    ];

    private const SYSTEM_PERMISSIONS = [
        'system.access' => 'システム管理へアクセス',
        'pricing.diagnostics' => '価格取得診断を参照',
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            $now = now();
            foreach (self::BUSINESS_PERMISSIONS + self::SYSTEM_PERMISSIONS as $code => $name) {
                DB::table('permissions')->insertOrIgnore([
                    'code' => $code, 'name' => $name, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            foreach (['super_admin' => '最高管理者', 'system_admin' => 'システム管理者（SMASK）'] as $code => $name) {
                DB::table('roles')->insertOrIgnore([
                    'code' => $code, 'name' => $name, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            $businessRole = DB::table('roles')->where('code', 'super_admin')->value('id');
            $systemRole = DB::table('roles')->where('code', 'system_admin')->value('id');
            $permissions = DB::table('permissions')->pluck('id', 'code');
            foreach (self::BUSINESS_PERMISSIONS as $code => $name) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id' => $businessRole, 'permission_id' => $permissions[$code],
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            foreach ($permissions as $permissionId) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id' => $systemRole, 'permission_id' => $permissionId,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            // Existing KUKA administrators must never inherit system-only permissions.
            $systemPermissionIds = DB::table('permissions')
                ->whereIn('code', array_keys(self::SYSTEM_PERMISSIONS))->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $systemPermissionIds)
                ->where('role_id', '!=', $systemRole)->delete();
        });
    }

    public function down(): void
    {
        // Deliberately retain role/permission data: deleting an assigned system role on
        // rollback could silently remove access from an existing maintenance account.
    }
};
