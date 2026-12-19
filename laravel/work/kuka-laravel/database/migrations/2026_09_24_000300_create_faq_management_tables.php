<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table): void {
            $table->id();
            $table->string('category_key', 64)->default('other');
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->unsignedBigInteger('draft_version_id')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'category_key', 'sort_order']);
        });

        Schema::create('faq_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('faq_id')->constrained('faqs')->cascadeOnDelete();
            $table->text('question');
            $table->text('answer');
            $table->unsignedInteger('version_number');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['faq_id', 'version_number']);
        });

        Schema::create('faq_page_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('faq_id')->constrained('faqs')->cascadeOnDelete();
            $table->string('page_key', 64);
            $table->boolean('enabled')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('featured')->default(false);
            $table->boolean('draft_enabled')->default(false);
            $table->unsignedInteger('draft_sort_order')->default(0);
            $table->boolean('draft_featured')->default(false);
            $table->timestamps();
            $table->unique(['faq_id', 'page_key']);
            $table->index(['page_key', 'enabled', 'sort_order']);
        });

        Schema::table('faqs', function (Blueprint $table): void {
            $table->foreign('current_version_id')->references('id')->on('faq_versions')->nullOnDelete();
            $table->foreign('draft_version_id')->references('id')->on('faq_versions')->nullOnDelete();
        });

        $this->addPermissions();
        $this->migrateInitialJapaneseFaqs();
    }

    public function down(): void
    {
        Schema::table('faqs', function (Blueprint $table): void {
            $table->dropForeign(['current_version_id']);
            $table->dropForeign(['draft_version_id']);
        });
        Schema::dropIfExists('faq_page_assignments');
        Schema::dropIfExists('faq_versions');
        Schema::dropIfExists('faqs');
        // Assigned permission rows are deliberately retained for rollback safety.
    }

    private function addPermissions(): void
    {
        $now = now();
        foreach (['faq.manage' => 'よくある質問を管理', 'faq.publish' => 'よくある質問を公開'] as $code => $name) {
            DB::table('permissions')->insertOrIgnore(compact('code', 'name') + ['created_at' => $now, 'updated_at' => $now]);
        }

        $permissions = DB::table('permissions')->whereIn('code', ['faq.manage', 'faq.publish'])->pluck('id', 'code');
        $roles = DB::table('roles')->whereIn('code', ['system_admin', 'super_admin', 'content_editor'])->pluck('id', 'code');
        foreach (['system_admin' => ['faq.manage', 'faq.publish'], 'super_admin' => ['faq.manage', 'faq.publish'], 'content_editor' => ['faq.manage']] as $role => $codes) {
            if (! isset($roles[$role])) {
                continue;
            }
            foreach ($codes as $code) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id' => $roles[$role], 'permission_id' => $permissions[$code],
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    private function migrateInitialJapaneseFaqs(): void
    {
        $rows = [
            ['刻印がない商品は買取できますか？', '刻印がない場合も材質を確認できることがあります。状態によりお預かり確認となる場合があります。'],
            ['壊れていたり、切れているアクセサリーでも大丈夫ですか？', '切れたチェーンや片方だけのピアスなども、素材を確認できる場合があります。'],
            ['どのような状態でも見てもらえますか？', '安全に確認できる品は一点から相談できます。法令や保管上の理由で受付できない場合があります。'],
        ];
        $now = now();
        foreach ($rows as $index => [$question, $answer]) {
            $order = ($index + 1) * 10;
            $faqId = DB::table('faqs')->insertGetId([
                'category_key' => 'items', 'status' => 'published', 'sort_order' => $order,
                'published_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $versionId = DB::table('faq_versions')->insertGetId([
                'faq_id' => $faqId, 'question' => $question, 'answer' => $answer,
                'version_number' => 1, 'created_at' => $now,
            ]);
            DB::table('faqs')->where('id', $faqId)->update([
                'current_version_id' => $versionId, 'draft_version_id' => $versionId,
            ]);
            DB::table('faq_page_assignments')->insert([
                'faq_id' => $faqId, 'page_key' => 'items',
                'enabled' => true, 'sort_order' => $order, 'featured' => true,
                'draft_enabled' => true, 'draft_sort_order' => $order, 'draft_featured' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
};
