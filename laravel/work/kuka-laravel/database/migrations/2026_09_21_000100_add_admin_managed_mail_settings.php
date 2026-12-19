<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->boolean('contact_sending_enabled')->default(false)->after('public_url');
            $table->string('smtp_host')->default('')->after('contact_sending_enabled');
            $table->unsignedSmallInteger('smtp_port')->nullable()->after('smtp_host');
            $table->string('smtp_scheme', 16)->default('smtp')->after('smtp_port');
            $table->string('smtp_username')->default('')->after('smtp_scheme');
            $table->text('smtp_password_encrypted')->nullable()->after('smtp_username');
            $table->string('mail_from_address')->default('')->after('smtp_password_encrypted');
            $table->string('mail_from_name')->default('')->after('mail_from_address');
            $table->string('inquiry_auto_reply_subject')->default('【KUKA】お問い合わせを受け付けました')->after('inquiry_auto_reply_reply_to');
            $table->text('inquiry_auto_reply_body')->nullable()->after('inquiry_auto_reply_subject');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'contact_sending_enabled',
                'smtp_host',
                'smtp_port',
                'smtp_scheme',
                'smtp_username',
                'smtp_password_encrypted',
                'mail_from_address',
                'mail_from_name',
                'inquiry_auto_reply_subject',
                'inquiry_auto_reply_body',
            ]);
        });
    }
};
