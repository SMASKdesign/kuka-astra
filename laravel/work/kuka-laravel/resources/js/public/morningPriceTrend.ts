export type MorningPoint = { date: string; price: number };

/** Display only recorded mornings. A current quote is never a substitute. */
export function morningTrendGeometry(history: MorningPoint[]) {
    const days = history.slice(-7);
    if (days.length < 2) return { days, line: '', area: '' };
    const values = days.map(day => day.price);
    const minimum = Math.min(...values);
    const range = Math.max(...values) - minimum;
    const line = values.map((price, index) => {
        const x = index / (days.length - 1) * 100;
        const y = range > 0 ? 37 - (price - minimum) / range * 31 : 21.5;
        return `${x.toFixed(2)},${y.toFixed(2)}`;
    }).join(' ');
    return { days, line, area: `0,40 ${line} 100,40` };
}

export const morningTrendCopy = {
    ja: ['朝の自動公開価格', '日次推移（直近{count}公開日）', '公開日（日本時間）', '価格', '推移データはありません'],
    en: ['Morning automatically published prices', 'Daily trend (last {count} published days)', 'Publication date (JST)', 'Price', 'No trend data available'],
    zh: ['早间自动发布价格', '每日走势（最近{count}个发布日）', '发布日期（日本时间）', '价格', '暂无走势数据'],
    ko: ['아침 자동 공개 가격', '일별 추이 (최근 {count}개 공개일)', '공개일 (일본 시간)', '가격', '추이 데이터가 없습니다'],
};
