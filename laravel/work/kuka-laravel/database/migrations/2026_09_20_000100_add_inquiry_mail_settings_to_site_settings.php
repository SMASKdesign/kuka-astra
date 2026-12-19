<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->boolean('inquiry_notification_enabled')->default(false)->after('public_url');
            $table->string('inquiry_notification_email')->nullable()->after('inquiry_notification_enabled');
            $table->boolean('inquiry_auto_reply_enabled')->default(false)->after('inquiry_notification_email');
            $table->string('inquiry_auto_reply_reply_to')->nullable()->after('inquiry_auto_reply_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'inquiry_notification_enabled',
                'inquiry_notification_email',
                'inquiry_auto_reply_enabled',
                'inquiry_auto_reply_reply_to',
            ]);
        });
    }
};
