@php
    $dailyCount = count($dailyTrend);
    $dailyCopy = [
        'ja' => ['朝の自動公開価格', '日次推移（直近{count}公開日）', '公開日（日本時間）', '価格', '推移データはありません'],
        'en' => ['Morning automatically published prices', 'Daily trend (last {count} published days)', 'Publication date (JST)', 'Price', 'No trend data available'],
        'zh' => ['早间自动发布价格', '每日走势（最近{count}个发布日）', '发布日期（日本时间）', '价格', '暂无走势数据'],
        'ko' => ['아침 자동 공개 가격', '일별 추이 (최근 {count}개 공개일)', '공개일 (일본 시간)', '가격', '추이 데이터가 없습니다'],
    ][$locale ?? 'ja'];
    $dailyValues = array_column($dailyTrend, 'price');
    $dailyMin = $dailyCount ? min($dailyValues) : 0;
    $dailyRange = $dailyCount ? max($dailyValues) - $dailyMin : 0;
    $dailyCoordinates = collect($dailyTrend)->map(function ($point, $index) use ($dailyCount, $dailyMin, $dailyRange) {
        return [
            'x' => round($dailyCount > 1 ? $index / ($dailyCount - 1) * 100 : 50, 2),
            'y' => round($dailyRange > 0 ? 37 - ($point['price'] - $dailyMin) / $dailyRange * 31 : 21.5, 2),
        ];
    });
    $dailyPoints = $dailyCoordinates->map(fn ($point) => sprintf('%.2f,%.2f', $point['x'], $point['y']))->implode(' ');
@endphp
<figure class="home-daily-trend" aria-label="{{ $metal['name'] }} {{ $dailyCopy[0] }}">
    <figcaption>{{ str_replace('{count}', (string) $dailyCount, $dailyCopy[1]) }}</figcaption>
    @if ($dailyCount > 0)
        <div class="home-daily-trend__plot" aria-hidden="true">
            <svg viewBox="0 0 100 40" preserveAspectRatio="none" focusable="false">
                @if ($dailyCount > 1)
                    <defs><linearGradient id="home-daily-{{ strtolower($metal['code']) }}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{{ $metal['accent'] }}" stop-opacity=".30"/><stop offset="1" stop-color="{{ $metal['accent'] }}" stop-opacity=".025"/></linearGradient></defs>
                    <polygon style="fill: url(#home-daily-{{ strtolower($metal['code']) }})" points="0,40 {{ $dailyPoints }} 100,40"></polygon>
                    <polyline points="{{ $dailyPoints }}"></polyline>
                @endif
            </svg>
        </div>
        <div class="home-daily-trend__accessible">
        <table>
            <caption>{{ $metal['name'] }} {{ $dailyCopy[0] }}</caption>
            <thead><tr><th scope="col">{{ $dailyCopy[2] }}</th><th scope="col">{{ $dailyCopy[3] }}（{{ $metal['unit'] }}）</th></tr></thead>
            <tbody>
                @foreach ($dailyTrend as $dailyPoint)
                    <tr><th scope="row">{{ $dailyPoint['date'] }}</th><td>{{ number_format($dailyPoint['price']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        </div>
    @else
        <p class="home-daily-trend__empty">{{ $dailyCopy[4] }}</p>
    @endif
</figure>
