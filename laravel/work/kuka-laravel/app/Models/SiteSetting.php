<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['site_name', 'company_name', 'representative', 'founded_on', 'business_description', 'capital_yen', 'corporate_number', 'profile_visible', 'phone', 'email', 'address', 'business_hours', 'holiday', 'closed_weekdays', 'calendar_notice', 'antique_license', 'antique_license_authority', 'antique_license_number', 'invoice_registration_number', 'line_url', 'line_enabled', 'line_qr_path', 'public_url', 'contact_sending_enabled', 'smtp_host', 'smtp_port', 'smtp_scheme', 'smtp_username', 'smtp_password_encrypted', 'mail_from_address', 'mail_from_name', 'inquiry_notification_enabled', 'inquiry_notification_email', 'inquiry_auto_reply_enabled', 'inquiry_auto_reply_reply_to', 'inquiry_auto_reply_subject', 'inquiry_auto_reply_body', 'updated_by'])]
class SiteSetting extends Model
{
    /** @var array<int, string> */
    protected $hidden = ['smtp_password_encrypted'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'closed_weekdays' => 'array',
            'profile_visible' => 'array',
            'capital_yen' => 'integer',
            'line_enabled' => 'boolean',
            'contact_sending_enabled' => 'boolean',
            'smtp_port' => 'integer',
            'smtp_password_encrypted' => 'encrypted',
            'inquiry_notification_enabled' => 'boolean',
            'inquiry_auto_reply_enabled' => 'boolean',
        ];
    }

    /** @var array<int, string> Public company profile fields in display order. */
    public const PROFILE_FIELDS = [
        'company_name',
        'representative',
        'founded_on',
        'capital_yen',
        'corporate_number',
        'business_description',
        'address',
        'phone',
        'business_hours',
        'holiday',
        'antique_license',
        'invoice_registration_number',
    ];

    /** @var array<int, string> Fields that remain public when visibility has never been configured. */
    public const DEFAULT_VISIBLE_PROFILE_FIELDS = [
        'company_name',
        'representative',
        'corporate_number',
        'address',
    ];

    /** @return array<int, string> Public company profile fields in display order. */
    public function visibleProfileFields(): array
    {
        $stored = $this->profile_visible;
        if (! is_array($stored)) {
            return self::DEFAULT_VISIBLE_PROFILE_FIELDS;
        }

        return array_values(array_intersect(self::PROFILE_FIELDS, $stored));
    }

    /** 単一行だけを持つテーブル。無ければ空の行を作って返す。 */
    public static function current(): self
    {
        return static::query()->firstOrCreate([]);
    }
}
