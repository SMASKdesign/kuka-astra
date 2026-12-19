<?php

namespace App\Support\PublicSite\Feeds;

use App\Http\Controllers\Api\V1\Admin\NoticeController;
use App\Models\Notice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * 公開中のお知らせを組み立てる。公開API と公開サイトの画面が同じここを使う。
 *
 * 予約投稿（status=scheduled）は公開日時を過ぎたものだけ含める。
 * 本文は管理画面で入力した日本語をそのまま返す（多言語の原稿は持っていない）。
 */
class NoticeFeed
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function items(int $limit = 100): Collection
    {
        return $this->publicQuery()
            ->orderByDesc('publish_at')
            ->take(max(1, min($limit, 100)))
            ->get()
            ->map(fn (Notice $notice): array => $this->item($notice));
    }

    /**
     * 公開中の1件を slug で引く。下書き・公開前の予約投稿は見つからない（=404）。
     *
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        $notice = $this->publicQuery()->where('slug', $slug)->first();

        return $notice === null ? null : $this->item($notice);
    }

    /**
     * 管理画面の認証済みPreview用。公開条件の変更には使用しない。
     *
     * @return array<string, mixed>
     */
    public function previewItem(Notice $notice): array
    {
        $item = $this->item($notice);
        $item['page_status'] = $notice->status;
        $item['date'] = ($notice->publish_at ?? $notice->updated_at ?? $notice->created_at)
            ?->timezone('Asia/Tokyo')
            ->toDateString();

        return $item;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function sitemapItems(): Collection
    {
        return $this->publicQuery()
            ->where('is_indexable', true)
            ->orderByDesc('publish_at')
            ->get()
            ->map(fn (Notice $notice): array => $this->item($notice))
            ->filter(fn (array $article): bool =>
                preg_match('/\A[a-z0-9-]+\z/D', (string) $article['slug']) === 1
            )
            ->values();
    }

    public function latestPublishedAt(): ?string
    {
        return $this->publicQuery()->max('publish_at');
    }

    /** @return Builder<Notice> */
    private function publicQuery(): Builder
    {
        return Notice::query()
            ->where(fn ($query) => $query
                ->where('status', 'published')
                ->orWhere(fn ($scheduled) => $scheduled->where('status', 'scheduled')->where('publish_at', '<=', now())))
            ->whereNotNull('publish_at');
    }

    /** @return array<string, mixed> */
    private function item(Notice $notice): array
    {
        return [
            // 記事の同一性を言語間で照合するためのキー。原稿は日本語1本なので slug と同じでよい。
            'article_key' => $notice->slug,
            'slug' => $notice->slug,
            'page_status' => 'published',
            'is_indexable' => (bool) $notice->is_indexable,
            'date' => $notice->publish_at?->timezone('Asia/Tokyo')->toDateString(),
            'category_code' => $notice->category_code,
            'category' => NoticeController::CATEGORIES[$notice->category_code] ?? $notice->category_code,
            'important' => (bool) $notice->is_important,
            'title' => $notice->title,
            'excerpt' => (string) $notice->excerpt,
            'body' => is_array($notice->body) ? $notice->body : [],
        ];
    }

    /**
     * @return array<int, string> code => 日本語ラベル
     */
    public function categoryCodes(): array
    {
        return NoticeController::CATEGORIES;
    }
}
