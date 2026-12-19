import Link from 'next/link';
import { COMPANY, CTA, FOOTER_LEAD, FOOTER_NAV } from '@/content/site';
import Buttons from './Buttons';
import s from './Footer.module.css';

export default function Footer() {
  return (
    <footer className={s.foot}>
      {/* 締め: 店の琥珀の壁の前で */}
      <section className={s.cta} aria-labelledby="cta-title">
        <div className={`wrap ${s.ctaIn}`}>
          <p className={s.ctaEn} aria-hidden="true">
            Consultation
          </p>
          <h2 id="cta-title" className={s.ctaTitle}>
            {CTA.title}
          </h2>
          <p className={s.ctaSub}>{CTA.sub}</p>
          <Buttons tone="ink" />
        </div>
      </section>

      <div className={`wrap ${s.body}`}>
        <div className={s.brand}>
          <img src="/brand/kuka-footer-logo.png" alt="KUKA Precious Metals Japan" width={640} height={752} />
          <p className={s.leadT}>{FOOTER_LEAD.title}</p>
          <p className={s.leadS}>{FOOTER_LEAD.sub}</p>
        </div>

        <nav className={s.map} aria-label="フッターナビゲーション">
          {FOOTER_NAV.map((g) => (
            <div key={g.h}>
              <Link href={g.href} className={s.mapH}>
                {g.h}
              </Link>
              <ul>
                {g.links.map((l) => (
                  <li key={l.t}>
                    <Link href={l.href}>{l.t}</Link>
                  </li>
                ))}
              </ul>
            </div>
          ))}
          <div>
            <Link href="/contact" className={s.mapH}>
              お問い合わせ
            </Link>
            <p className={s.mapNote}>ご相談・お問い合わせ方法をご案内します。</p>
            <ul>
              <li>
                <a href={COMPANY.line} target="_blank" rel="noopener">
                  LINEで相談する
                </a>
              </li>
              <li>
                <Link href="/company#access">所在地・アクセス</Link>
              </li>
              <li>
                <a href={COMPANY.telHref}>電話で相談する</a>
              </li>
              <li>
                <Link href="/contact">お問い合わせフォーム</Link>
              </li>
            </ul>
          </div>
        </nav>

        <dl className={s.info}>
          <div>
            <dt>所在地</dt>
            <dd>
              {COMPANY.zip} {COMPANY.address}
              <br />
              {COMPANY.building}
            </dd>
          </div>
          <div>
            <dt>電話</dt>
            <dd>
              <a href={COMPANY.telHref} className="num">
                {COMPANY.tel}
              </a>
            </dd>
          </div>
          <div>
            <dt>営業時間</dt>
            <dd>
              <span className="num">{COMPANY.hours}</span>　定休日 {COMPANY.closed}
            </dd>
          </div>
          <div>
            <dt>古物商許可</dt>
            <dd>{COMPANY.license}</dd>
          </div>
        </dl>
        <p className={s.copy}>© 2026 Kuka Precious Metals Japan. All rights reserved.</p>
      </div>
    </footer>
  );
}
