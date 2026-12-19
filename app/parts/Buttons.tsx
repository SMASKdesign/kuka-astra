import Link from 'next/link';
import { COMPANY, CTA } from '@/content/site';
import s from './Buttons.module.css';

/** 「買取について相談する」「LINEで事前相談する」の2つ。どの頁でも同じ並び。 */
export default function Buttons({ tone = 'ink' }: { tone?: 'ink' | 'paper' }) {
  return (
    <div className={`${s.row} ${tone === 'paper' ? s.paper : ''}`}>
      <Link href={CTA.visit.href} className={s.main}>
        <span className={s.t}>{CTA.visit.label}</span>
        <span className={s.n}>{CTA.visit.note}</span>
        <span className={s.arrow} aria-hidden="true" />
      </Link>
      <a href={COMPANY.line} className={s.sub} target="_blank" rel="noopener">
        <span className={s.t}>{CTA.line.label}</span>
        <span className={s.n}>{CTA.line.note}</span>
        <span className={s.arrow} aria-hidden="true" />
      </a>
    </div>
  );
}
