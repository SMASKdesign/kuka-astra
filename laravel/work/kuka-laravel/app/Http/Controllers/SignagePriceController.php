<?php

namespace App\Http\Controllers;

use App\Support\PublicSite\Feeds\PriceFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class SignagePriceController extends Controller
{
    public function page(): Response
    {
        return response()->view('admin.app')->withHeaders($this->headers());
    }

    public function legacy(): \Illuminate\Http\RedirectResponse
    {
        return redirect('/admin/signage', 302)->withHeaders($this->headers());
    }

    public function data(PriceFeed $feed): JsonResponse
    {
        $published = $feed->payload();
        $categories = [];
        foreach (['general', 'business', 'sales'] as $category) {
            $categories[$category] = array_values(array_map(static fn (array $metal): array => [
                'code' => $metal['code'],
                'updatedAt' => $metal['updatedAt'],
                'grades' => array_values(array_map(static fn (array $grade): array => [
                    'name' => $grade['display_name'],
                    'price' => $grade['price'],
                ], $metal['grades'])),
            ], array_values(array_filter($published['price_categories'][$category] ?? [],
                static fn (array $metal): bool => count($metal['grades'] ?? []) > 0))));
        }

        $translations = [];
        foreach (['ja', 'en', 'zh', 'ko'] as $locale) {
            $copy = json_decode(file_get_contents(resource_path("data/public/{$locale}/prices.json")), true, 512, JSON_THROW_ON_ERROR);
            $types = collect($copy['price_types'])->keyBy('code');
            $translations[$locale] = [
                'categories' => ['general' => $types['consumer']['label'], 'business' => $types['trade']['label'], 'sales' => $types['retail']['label']],
                'metals' => $copy['labels']['metals'],
                'grade' => $copy['copy']['table']['grade'],
                'price' => $copy['copy']['table']['reference_price'],
                'updated' => $copy['copy']['updated'],
                'disclaimer' => $copy['meta']['disclaimer'],
            ];
        }

        return response()->json(['categories' => $categories, 'translations' => $translations])
            ->withHeaders($this->headers());
    }

    private function headers(): array
    {
        return ['Cache-Control' => 'private, no-store, max-age=0', 'X-Robots-Tag' => 'noindex, nofollow'];
    }
}

