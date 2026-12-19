// 相場の値。今の kukagold.co.jp の相場情報ページ（2026年12月18日 12:30 更新）を写した見本の値。
// 本番では今のサイトと同じく、朝の自動公開価格をこの形で流し込む。

export type MetalId = 'gold' | 'silver' | 'platinum' | 'palladium';
export type PriceType = 'business' | 'general' | 'retail';

export const UPDATED = '2026年12月18日 12:30 更新';
export const UPDATED_ISO = '2026-12-18T12:30:00+09:00';
export const DAYS = ['2026-12-10', '2026-12-11', '2026-12-14', '2026-12-15', '2026-12-16', '2026-12-17', '2026-12-18'];

export const TYPES: { id: PriceType; label: string; desc: string }[] = [
  { id: 'business', label: '事業者様向け買取価格', desc: '事業者様からお買い取りする際の参考価格です。' },
  { id: 'general', label: '一般買取価格', desc: '個人のお客様からお買い取りする際の参考価格です。' },
  { id: 'retail', label: '販売価格', desc: '当社が販売する際の参考価格です。' },
];

export const METALS: { id: MetalId; ja: string; en: string; sym: string }[] = [
  { id: 'gold', ja: '金', en: 'GOLD', sym: 'Au' },
  { id: 'silver', ja: '銀', en: 'SILVER', sym: 'Ag' },
  { id: 'platinum', ja: 'プラチナ', en: 'PLATINUM', sym: 'Pt' },
  { id: 'palladium', ja: 'パラジウム', en: 'PALLADIUM', sym: 'Pd' },
];

type Grade = { g: string; p: number; d: number };
type Sheet = Record<MetalId, { series: number[]; grades: Grade[] }>;

export const PRICES: Record<PriceType, Sheet> = {
  business: {
    gold: {
      series: [21531, 20680, 21116, 20831, 20921, 20775, 20860],
      grades: [
        { g: 'K24', p: 20442, d: 83 }, { g: 'K22', p: 18523, d: 75 }, { g: 'K21.6', p: 18252, d: 74 },
        { g: 'K20', p: 16896, d: 69 }, { g: 'K18', p: 15582, d: 64 }, { g: 'K14', p: 11473, d: 47 },
        { g: 'K10', p: 8135, d: 33 }, { g: 'K9', p: 7196, d: 29 }, { g: 'K8', p: 5215, d: 22 },
      ],
    },
    silver: {
      series: [257, 236, 243, 233, 237, 237, 241],
      grades: [{ g: 'Sv1000', p: 228, d: 3 }, { g: 'Sv970', p: 221, d: 3 }, { g: 'Sv950', p: 216, d: 3 }, { g: 'Sv925', p: 204, d: 3 }],
    },
    platinum: {
      series: [7697, 7203, 7282, 7161, 7238, 7242, 7328],
      grades: [{ g: 'Pt1000', p: 7181, d: 84 }, { g: 'Pt950', p: 6815, d: 80 }, { g: 'Pt900', p: 6565, d: 77 }, { g: 'Pt850', p: 6199, d: 73 }],
    },
    palladium: { series: [4877, 4600, 4733, 4558, 4610, 4594, 4765], grades: [{ g: 'Pd', p: 4765, d: 171 }] },
  },
  general: {
    gold: {
      series: [21481, 20630, 21066, 20781, 20871, 20725, 20810],
      grades: [
        { g: 'K24', p: 20393, d: 83 }, { g: 'K22', p: 18479, d: 76 }, { g: 'K21.6', p: 18208, d: 74 },
        { g: 'K20', p: 16856, d: 69 }, { g: 'K18', p: 15545, d: 64 }, { g: 'K14', p: 11445, d: 47 },
        { g: 'K10', p: 8115, d: 33 }, { g: 'K9', p: 7179, d: 29 }, { g: 'K8', p: 5202, d: 21 },
      ],
    },
    silver: {
      series: [247, 226, 233, 223, 227, 227, 231],
      grades: [{ g: 'Sv1000', p: 219, d: 4 }, { g: 'Sv970', p: 212, d: 4 }, { g: 'Sv950', p: 207, d: 3 }, { g: 'Sv925', p: 196, d: 4 }],
    },
    platinum: {
      series: [7677, 7183, 7262, 7141, 7218, 7222, 7308],
      grades: [{ g: 'Pt1000', p: 7161, d: 84 }, { g: 'Pt950', p: 6796, d: 80 }, { g: 'Pt900', p: 6547, d: 77 }, { g: 'Pt850', p: 6182, d: 73 }],
    },
    palladium: { series: [4857, 4580, 4713, 4538, 4590, 4574, 4745], grades: [{ g: 'Pd', p: 4745, d: 171 }] },
  },
  retail: {
    gold: { series: [21831, 20980, 21416, 21131, 21221, 21075, 21160], grades: [{ g: 'K24', p: 20736, d: 83 }, { g: 'K18', p: 15806, d: 63 }] },
    silver: { series: [267, 246, 253, 243, 247, 247, 251], grades: [{ g: 'Sv1000', p: 238, d: 4 }, { g: 'Sv950', p: 225, d: 3 }] },
    platinum: { series: [7797, 7303, 7382, 7261, 7338, 7342, 7428], grades: [{ g: 'Pt1000', p: 7279, d: 84 }, { g: 'Pt950', p: 6908, d: 80 }] },
    palladium: { series: [4927, 4650, 4783, 4608, 4660, 4644, 4815], grades: [{ g: 'Pd', p: 4815, d: 171 }] },
  },
};

export const yen = (n: number) => n.toLocaleString('ja-JP');
export const signed = (n: number) => (n > 0 ? `+${yen(n)}` : n < 0 ? `−${yen(-n)}` : '±0');
export const delta = (s: number[]) => s[s.length - 1] - s[s.length - 2];
