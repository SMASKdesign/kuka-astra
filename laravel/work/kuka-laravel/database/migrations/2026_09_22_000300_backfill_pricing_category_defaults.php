<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('pricing_configurations')->select(['id', 'draft'])->orderBy('id')
                ->chunkById(100, function ($rows): void {
                    foreach ($rows as $row) {
                        $draft = json_decode($row->draft, true, 512, JSON_THROW_ON_ERROR);
                        if (! is_array($draft) || ! is_array($draft['baseline'] ?? null)
                            || ! is_array($draft['categories'] ?? null)
                            || ! is_array($draft['categories']['general']['items'] ?? null)) {
                            throw new RuntimeException('価格設定の構造を確認できません。Migrationを停止しました。');
                        }

                        $changed = false;
                        foreach (['mode' => 'auto', 'manual_price' => null] as $field => $default) {
                            if (! array_key_exists($field, $draft['baseline'])) {
                                $draft['baseline'][$field] = $default;
                                $changed = true;
                            }
                        }

                        foreach (['general', 'business', 'sales'] as $category) {
                            if (! isset($draft['categories'][$category])) {
                                $draft['categories'][$category] = ['enabled' => $category === 'general', 'items' => []];
                                $changed = true;
                            }
                            if (! is_array($draft['categories'][$category])
                                || ! is_array($draft['categories'][$category]['items'] ?? null)) {
                                throw new RuntimeException('価格区分の構造を確認できません。Migrationを停止しました。');
                            }
                            foreach ($draft['categories'][$category]['items'] as &$item) {
                                if (! is_array($item)) {
                                    throw new RuntimeException('品位設定の構造を確認できません。Migrationを停止しました。');
                                }
                                foreach (['value_mode' => 'calculated', 'manual_price' => null] as $field => $default) {
                                    if (! array_key_exists($field, $item)) {
                                        $item[$field] = $default;
                                        $changed = true;
                                    }
                                }
                            }
                            unset($item);
                        }

                        foreach (['business', 'sales'] as $category) {
                            $items = &$draft['categories'][$category]['items'];
                            $knownKeys = array_column($items, 'key');
                            $knownNames = array_column($items, 'display_name');
                            $nextSortOrder = $items ? max(array_map(
                                static fn (array $item): int => (int) ($item['sort_order'] ?? 0), $items,
                            )) + 1 : null;

                            foreach ($draft['categories']['general']['items'] as $source) {
                                if (! is_string($source['key'] ?? null) || $source['key'] === ''
                                    || ! is_string($source['display_name'] ?? null) || $source['display_name'] === '') {
                                    throw new RuntimeException('コピー元の品位設定を確認できません。Migrationを停止しました。');
                                }
                                if (in_array($source['key'] ?? null, $knownKeys, true)
                                    || in_array($source['display_name'] ?? null, $knownNames, true)) {
                                    continue;
                                }
                                $copy = $source;
                                $copy['manual_price'] = null;
                                // A copied manual selection without its price would not be a valid draft.
                                if (($copy['value_mode'] ?? 'calculated') === 'manual') {
                                    $copy['value_mode'] = 'calculated';
                                }
                                if ($nextSortOrder !== null) {
                                    $copy['sort_order'] = $nextSortOrder++;
                                }
                                $items[] = $copy;
                                $knownKeys[] = $copy['key'] ?? null;
                                $knownNames[] = $copy['display_name'] ?? null;
                                $changed = true;
                            }
                            unset($items);
                        }

                        if ($changed) {
                            DB::table('pricing_configurations')->where('id', $row->id)->update([
                                'draft' => json_encode($draft, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                            ]);
                        }
                    }
                });
        });
    }

    public function down(): void
    {
        // Added draft items may have been edited after deployment; never delete them on rollback.
    }
};
