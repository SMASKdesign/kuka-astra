<?php

namespace App\Support\PublicSite\Feeds;

use App\Models\SiteSetting;
use App\Services\InquiryMailDispatcher;
use Illuminate\Support\Facades\Storage;

/**
 * 公開サイトに出す会社情報・連絡先。管理画面のサイト設定がそのまま反映される。
 *
 * 未入力の項目は返さない。呼び出し側は「まだ入っていない」ことを判断でき、
 * 「準備中」の表示に切り替えられる（空文字を掲載してしまう事故を防ぐ）。
 */
class SettingFeed
{
    public function __construct(private readonly InquiryMailDispatcher $inquiryMailer) {}

    /** 公開してよい項目だけを列挙する。管理用の項目をうっかり出さないための白リスト。 */
    private const PUBLIC_KEYS = [
        'site_name', 'company_name', 'representative', 'founded_on', 'business_description',
        'capital_yen', 'corporate_number', 'phone', 'email', 'address',
        'business_hours', 'holiday', 'calendar_notice', 'antique_license',
        'antique_license_authority', 'antique_license_number', 'invoice_registration_number', 'public_url',
    ];

    /**
     * @return array<string, mixed> 入力済みの公開項目とLINEの有効状態
     */
    public function values(): array
    {
        $setting = SiteSetting::current();
        $visibleProfileFields = $setting->visibleProfileFields();

        $values = [];
        foreach (self::PUBLIC_KEYS as $key) {
            $profileField = match ($key) {
                'antique_license_authority', 'antique_license_number' => 'antique_license',
                default => in_array($key, SiteSetting::PROFILE_FIELDS, true) ? $key : null,
            };
            if ($profileField !== null && ! in_array($profileField, $visibleProfileFields, true)) {
                continue;
            }

            $value = trim((string) $setting->{$key});
            if ($value !== '') {
                $values[$key] = $value;
            }
        }

        $values['line_enabled'] = (bool) $setting->line_enabled;
        $values['contact_sending_enabled'] = (bool) $setting->contact_sending_enabled
            && $this->inquiryMailer->isSmtpConfigured($setting);
        if ($values['line_enabled'] && filled($setting->line_url) && filled($setting->line_qr_path)) {
            $values['line_url'] = trim((string) $setting->line_url);
            $values['line_qr_url'] = Storage::disk('public')->url($setting->line_qr_path);
        }

        return $values;
    }

    public function updatedAt(): ?string
    {
        return SiteSetting::current()->updated_at?->toIso8601String();
    }
}
