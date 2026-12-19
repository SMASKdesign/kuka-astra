<?php

namespace App\Support\Admin;

final class SystemAdminIdentity
{
    public const USERNAME = 'smask-admin';

    public const DISPLAY_NAME = 'SMASK システム管理者';

    public const ROLE = 'system_admin';

    public const EXPECTED_PERMISSIONS = [
        'admin.access',
        'audit.view',
        'calendar.manage',
        'documents.manage',
        'faq.manage',
        'faq.publish',
        'inquiries.configure',
        'inquiries.manage',
        'inquiries.view',
        'news.manage',
        'prices.edit',
        'prices.history',
        'prices.publish',
        'prices.view',
        'pricing.diagnostics',
        'settings.manage',
        'system.access',
        'users.manage',
    ];
}
