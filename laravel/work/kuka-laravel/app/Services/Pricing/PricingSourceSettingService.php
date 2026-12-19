<?php

namespace App\Services\Pricing;

use App\Models\User;
use App\Support\Admin\SystemAdminIdentity;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class PricingSourceSettingService
{
    public const TANAKA = 'tanaka';
    public const NETJAPAN = 'netjapan';
    public const NETJAPAN_GENERAL = 'netjapan-general';
    public const APRE = 'apre';
    public const APRE_MARKET = 'apre-market';

    public function __construct(private AuditLogger $audit) {}

    /** @return array{precious_group_source:string,version:int} */
    public function current(): array
    {
        $row = DB::table('pricing_source_settings')->where('id', 1)->first();
        if ($row !== null && (! in_array($row->precious_group_source, [self::TANAKA, self::NETJAPAN, self::APRE], true)
            || (int) $row->version < 1)) {
            throw new RuntimeException('価格取得元の保存設定が不正です。');
        }

        return [
            'precious_group_source' => $row?->precious_group_source ?? self::TANAKA,
            'version' => (int) ($row?->version ?? 0),
        ];
    }

    /** @return array{plan:array<string,string>,version:int} */
    public function freeze(): array
    {
        $setting = $this->current();

        return [
            'plan' => $this->plan($setting['precious_group_source']),
            'version' => $setting['version'],
        ];
    }

    /** @return array<string,string> */
    public function plan(string $source): array
    {
        $groupSource = match ($source) {
            self::TANAKA => self::TANAKA,
            self::NETJAPAN => self::NETJAPAN_GENERAL,
            self::APRE => self::APRE_MARKET,
            default => throw new RuntimeException('価格取得元が不正です。'),
        };

        return [
            'GOLD' => $groupSource,
            'SILVER' => $groupSource,
            'PLATINUM' => $groupSource,
            'PALLADIUM' => $source === self::APRE ? self::APRE_MARKET : self::NETJAPAN,
        ];
    }

    public function canManage(?User $actor): bool
    {
        return $actor !== null
            && $actor->is_active
            && ($actor->hasRole('super_admin')
                || ($actor->username === SystemAdminIdentity::USERNAME
                    && $actor->hasRole(SystemAdminIdentity::ROLE)
                    && $actor->hasPermission('system.access')));
    }

    /** @return array{precious_group_source:string,version:int} */
    public function switch(string $source, int $expectedVersion, User $actor): array
    {
        if (! $this->canManage($actor)) {
            throw new AccessDeniedHttpException('価格取得元の切替はKUKA業務管理者またはSMASKシステム管理者のみ実行できます。');
        }
        if (! in_array($source, [self::TANAKA, self::NETJAPAN, self::APRE], true)) {
            throw ValidationException::withMessages(['precious_group_source' => '価格取得元が不正です。']);
        }

        return DB::transaction(function () use ($source, $expectedVersion, $actor): array {
            $row = DB::table('pricing_source_settings')->where('id', 1)->lockForUpdate()->first();
            $previous = $row?->precious_group_source ?? self::TANAKA;
            $version = (int) ($row?->version ?? 0);
            if ($expectedVersion !== $version) {
                throw new HttpException(409, '別の画面で価格取得元が変更されています。再読み込みしてください。');
            }
            if ($previous === $source) {
                return ['precious_group_source' => $previous, 'version' => $version];
            }

            $nextVersion = $version + 1;
            DB::table('pricing_source_settings')->updateOrInsert(['id' => 1], [
                'precious_group_source' => $source,
                'version' => $nextVersion,
                'changed_by' => $actor->id,
                'created_at' => $row?->created_at ?? now(),
                'updated_at' => now(),
            ]);
            $this->audit->record('pricing.source_switched', $actor, null,
                ['precious_group_source' => $previous, 'version' => $version],
                ['precious_group_source' => $source, 'version' => $nextVersion],
                ['setting_version' => $nextVersion]);

            return ['precious_group_source' => $source, 'version' => $nextVersion];
        }, 3);
    }
}
