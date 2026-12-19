'use client';

import { useId, useState } from 'react';
import { METALS, PRICES, TYPES, yen } from '@/content/prices';
import type { MetalId } from '@/content/prices';
import { usePrice } from './PriceState';
import s from './Shiki.module.css';

/** 「品位 × 重さ ＝ 参考額」。今日の参考価格（円/g）に重さを掛けるだけ。見積もりではない。 */
export default function Shiki() {
  const { type, setType, metal, setMetal, grade, setGrade } = usePrice();
  const [grams, setGrams] = useState('10');
  const id = useId();
  const sheet = PRICES[type];
  const grades = sheet[metal].grades;
  const row = grades.find((g) => g.g === grade) ?? grades[0];
  const g = Number.parseFloat(grams);
  const ok = Number.isFinite(g) && g > 0 && g < 100000;
  const amount = ok ? Math.round(row.p * g) : null;

  const pick = (v: string) => {
    const [m, gr] = v.split('|') as [MetalId, string];
    setMetal(m);
    setGrade(gr);
  };

  return (
    <form className={s.shiki} onSubmit={(e) => e.preventDefault()} aria-labelledby={`${id}-t`}>
      <div className={s.top}>
        <p id={`${id}-t`} className={s.title}>
          <span className={s.en}>Visible appraisal</span>
          見える査定　<span className={s.formula}>品位 × 重さ ＝ 参考額</span>
        </p>
        <label className={s.type}>
          <span className="visually-hidden">価格の種類</span>
          <select value={type} onChange={(e) => setType(e.target.value as typeof type)}>
            {TYPES.map((t) => (
              <option key={t.id} value={t.id}>
                {t.label}
              </option>
            ))}
          </select>
        </label>
      </div>

      <div className={s.row}>
        <label className={s.cell}>
          <span className={s.k}>品位（純度）</span>
          <span className={s.selWrap}>
            <select className={s.big} value={`${metal}|${row.g}`} onChange={(e) => pick(e.target.value)}>
              {METALS.map((m) => (
                <optgroup key={m.id} label={m.ja}>
                  {sheet[m.id].grades.map((gr) => (
                    <option key={gr.g} value={`${m.id}|${gr.g}`}>
                      {m.ja} {gr.g}
                    </option>
                  ))}
                </optgroup>
              ))}
            </select>
          </span>
          <span className={s.unit}>
            <span className="num">{yen(row.p)}</span> 円/g
          </span>
        </label>

        <span className={s.op} aria-hidden="true">
          ×
        </span>

        <label className={s.cell}>
          <span className={s.k}>重さ</span>
          <span className={s.gWrap}>
            <input
              className={`${s.big} ${s.g}`}
              type="number"
              inputMode="decimal"
              min="0.1"
              step="0.1"
              value={grams}
              onChange={(e) => setGrams(e.target.value)}
              aria-describedby={`${id}-n`}
            />
            <span className={s.gUnit}>g</span>
          </span>
          <span className={s.unit}>0.1 g 単位で入力できます</span>
        </label>

        <span className={s.op} aria-hidden="true">
          ＝
        </span>

        <div className={s.cell}>
          <span className={s.k}>参考額</span>
          <output className={s.result} htmlFor={`${id}-n`} aria-live="polite">
            <span className="num">{amount === null ? '—' : yen(amount)}</span>
            <span className={s.yen}>円</span>
          </output>
          <span className={s.unit}>{TYPES.find((t) => t.id === type)?.label}で計算</span>
        </div>
      </div>

      <p id={`${id}-n`} className={s.note}>
        ※表示価格は参考価格です。実際の買取価格は、相場・品位・重量・状態・お取引条件により変動します。正式な査定金額は、現物を確認したうえでご案内します。
      </p>
    </form>
  );
}
