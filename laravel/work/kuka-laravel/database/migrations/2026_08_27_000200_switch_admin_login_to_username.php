<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 管理画面のログインをメールアドレスからログインID（username）へ切り替える。
 *
 * メールアドレスの列は残すが nullable にして、既存の値は破棄する（代表指示）。
 * ※ email が無いアカウントはパスワード再設定メールを受け取れない。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('username', 64)->nullable()->after('id');
            });
        }

        // 既存アカウントには、メールのローカル部から仮のIDを割り当てる
        foreach (DB::table('users')->whereNull('username')->select('id', 'email')->get() as $user) {
            $candidate = str_replace('.', '-', (string) strtok((string) $user->email, '@')) ?: 'user'.$user->id;
            $username = $candidate;
            $suffix = 2;
            while (DB::table('users')->where('username', $username)->where('id', '!=', $user->id)->exists()) {
                $username = $candidate.'-'.$suffix;
                $suffix++;
            }
            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 64)->nullable(false)->change();
        });

        if (! $this->hasIndex('users', 'users_username_unique')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->unique('username');
            });
        }

        // 先に nullable へ変えてから値を捨てる（順序を逆にすると NOT NULL 違反で落ちる）
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
        });

        DB::table('users')->update(['email' => null, 'email_verified_at' => null]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }

    /**
     * Schema::hasIndex を使う。SHOW INDEX は MySQL 専用で、SQLite では構文エラーになる。
     */
    private function hasIndex(string $table, string $index): bool
    {
        return Schema::hasIndex($table, $index);
    }
};
