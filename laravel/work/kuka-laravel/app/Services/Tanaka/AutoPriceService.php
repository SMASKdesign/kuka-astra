<?php

namespace App\Services\Tanaka;

use App\Models\Metal;
use App\Models\Purity;
use App\Models\ReferencePrice;
use App\Models\Role;
use App\Models\User;
use App\Services\PriceManager;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * 自動取得ジョブから既存の PriceManager を呼ぶための糊。
 * 計算・保存・公開のロジックは PriceManager をそのまま使い、ここでは
 *   - システムユーザーの用意
 *   - 現在のDB状態から PriceManager 用のペイロードを組む
 *   - 自動下書きの目印付け／自動公開の可否判定
 * だけを担う。
 */
class AutoPriceService
{
    private ?User $system = null;

    public function __construct(private PriceManager $manager) {}

    /** 取得した買取価格を参照値として保存する。下書き再算出が失敗しても値だけは残るよう独立させている。 */
    public function updateReference(Metal $metal, string $source, string $purchasePrice): void
    {
        ReferencePrice::query()->updateOrCreate(
            ['metal_id' => $metal->getKey(), 'source' => $source],
            ['price' => $purchasePrice, 'updated_by' => $this->systemUser()->getKey()],
        );
    }

    /** 現在の係数のまま下書きを再算出して保存する。公開はしない。 */
    public function saveAutoDraft(Metal $metal, string $reason): void
    {
        $fresh = $metal->fresh();
        $updated = $this->manager->save($fresh, $this->buildPayload($fresh, $reason), $this->systemUser(), false);
        // 「この version 以降に version が動いていなければ人手の変更なし」と判定するための目印
        $updated->forceFill([
            'auto_drafted_at' => now(),
            'auto_draft_version' => $updated->version,
        ])->save();
    }

    /**
     * 自動公開。当日の自動下書き以降に version が動いていない金属だけ公開する。
     *
     * @return string 'published' もしくは 'skipped:<理由>'
     */
    public function autoPublish(Metal $metal, string $reason): string
    {
        $metal = $metal->fresh()->load('latestPublication');
        $today = now()->timezone('Asia/Tokyo')->toDateString();

        if ($metal->auto_drafted_at === null || $metal->auto_drafted_at->timezone('Asia/Tokyo')->toDateString() !== $today) {
            return 'skipped:本日の自動下書きがありません';
        }
        // 自動下書きより後に公開されていれば、この下書きは公開済み（同じ日に複数回動かしても二重公開しない）
        $publishedAt = $metal->latestPublication?->published_at;
        if ($publishedAt !== null && $publishedAt->greaterThanOrEqualTo($metal->auto_drafted_at)) {
            return 'skipped:本日の下書きは公開済みです';
        }
        if ((int) $metal->version !== (int) $metal->auto_draft_version) {
            return 'skipped:取得後に人手で変更されています';
        }

        try {
            $this->manager->save($metal, $this->buildPayload($metal, $reason), $this->systemUser(), true);
        } catch (HttpException $e) {
            return 'skipped:'.$e->getMessage();
        }

        return 'published';
    }

    /** 現在のDB状態をそのまま PriceManager 用のペイロードにする（係数などは一切変えない）。 */
    private function buildPayload(Metal $metal, string $reason): array
    {
        $metal->load('purities.priceSetting', 'referencePrices');

        return [
            'version' => (int) $metal->version,
            'price_source' => $metal->price_source,
            'reference_price' => (string) ($metal->referencePrices->firstWhere('source', 'manual')?->price ?? '0'),
            'reason' => $reason,
            'items' => $metal->purities->map(fn (Purity $purity): array => [
                'id' => $purity->getKey(),
                'display_name' => $purity->display_name,
                'note' => $purity->note,
                'coefficient' => (string) ($purity->priceSetting?->coefficient ?? '1.000000'),
                'adjustment' => (string) ($purity->priceSetting?->adjustment ?? '0'),
                'is_published' => (bool) $purity->is_published,
                'is_representative' => (bool) $purity->is_representative,
            ])->all(),
        ];
    }

    private function systemUser(): User
    {
        return $this->system ??= tap(User::query()->firstOrCreate(
            ['username' => 'price-bot'],
            ['name' => '価格取得ボット', 'password' => Str::random(48), 'is_active' => false],
        ), function (User $user): void {
            // ログインはさせないが、監査ログの主体として残す。権限は与えない。
            if ($user->roles()->count() === 0 && ($role = Role::query()->where('code', 'price_editor')->first()) !== null) {
                $user->roles()->sync([$role->getKey()]);
            }
        });
    }
}
