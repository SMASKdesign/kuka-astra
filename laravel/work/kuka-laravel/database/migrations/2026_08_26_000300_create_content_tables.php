<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * お知らせ・お問い合わせ・サイト設定・メディアの管理テーブル。
 * 列は公開サイトの開発用データ（resources/data/public/ja/*.json）の構造に合わせてある。
 */
return new class extends Migration
{
    /** 公開サイトの news.json が持つカテゴリ */
    private const NOTICE_CATEGORIES = ['important', 'business', 'market', 'documents', 'service', 'other'];

    /** contact.json の categories */
    private const INQUIRY_CATEGORIES = ['買取品目について', 'ご来店について', '法人・大量取引について', 'その他'];

    public function up(): void
    {
        Schema::create('notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('slug', 120)->unique();
            $table->string('title');
            $table->enum('category_code', self::NOTICE_CATEGORIES)->default('other');
            $table->string('excerpt', 500)->default('');
            // 本文は段落の配列。公開サイトが body を配列で受け取っているため。
            $table->json('body')->nullable();
            $table->boolean('is_important')->default(false);
            $table->boolean('is_indexable')->default(true);
            $table->enum('status', ['draft', 'scheduled', 'published'])->default('draft');
            $table->timestamp('publish_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'publish_at']);
        });

        Schema::create('inquiries', function (Blueprint $table): void {
            $table->id();
            $table->enum('customer_type', ['個人', '法人'])->default('個人');
            $table->enum('category', self::INQUIRY_CATEGORIES)->nullable();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('email');
            $table->string('phone')->nullable();
            $table->text('message');
            // 添付は公開フォームの実装時に使う。今は受け口だけ用意しておく。
            $table->json('attachments')->nullable();
            $table->boolean('agreed')->default(false);
            $table->enum('status', ['unread', 'read', 'handled'])->default('unread');
            $table->text('admin_note')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'created_at']);
        });

        // 運用上は単一行だけを持つ
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('site_name')->default('');
            $table->string('company_name')->default('');
            $table->string('phone')->default('');
            $table->string('email')->default('');
            $table->string('address')->default('');
            $table->string('business_hours')->default('');
            $table->string('holiday')->default('');
            $table->string('antique_license')->default('');   // 古物商許可番号
            $table->string('line_url')->default('');
            $table->string('public_url')->default('');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->string('disk', 32)->default('public');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('title')->default('');
            $table->string('alt')->default('');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_assets');
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('notices');
    }
};
