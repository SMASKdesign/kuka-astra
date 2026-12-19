'use client';

import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { useRef } from 'react';
import { COMPANY, LANGS, NAV } from '@/content/site';
import s from './Header.module.css';

export default function Header() {
  const path = usePathname();
  const menu = useRef<HTMLDivElement>(null);
  const on = (href: string) => (href === '/' ? path === '/' : path.startsWith(href));
  const close = () => menu.current?.hidePopover?.();

  return (
    <header className={s.head}>
      <Link href="/" className={s.logo} aria-label="Kuka Precious Metals Japan トップページ">
        <img src="/brand/logo-light.png" alt="" width={1451} height={585} />
      </Link>

      <nav className={s.nav} aria-label="メインメニュー">
        <ul>
          {NAV.slice(1).map((n) => (
            <li key={n.href}>
              <Link href={n.href} aria-current={on(n.href) ? 'page' : undefined}>
                <span className={s.en}>{n.en}</span>
                {n.ja}
              </Link>
            </li>
          ))}
        </ul>
      </nav>

      <ul className={s.lang} aria-label="言語">
        {LANGS.map((l) => (
          <li key={l.label}>
            <a href={l.href} aria-current={l.current ? 'true' : undefined} lang={l.current ? 'ja' : undefined}>
              {l.label}
            </a>
          </li>
        ))}
      </ul>

      <button className={s.btn} popoverTarget="menu" type="button">
        <span className={s.bars} aria-hidden="true" />
        メニュー
      </button>

      <div id="menu" popover="auto" ref={menu} className={s.menu}>
        <div className={s.menuIn}>
          <button className={s.closeBtn} popoverTarget="menu" popoverTargetAction="hide" type="button">
            閉じる
          </button>
          <ul className={s.menuList}>
            {NAV.map((n) => (
              <li key={n.href}>
                <Link href={n.href} onClick={close} aria-current={on(n.href) ? 'page' : undefined}>
                  <span className={s.en}>{n.en}</span>
                  {n.ja}
                </Link>
              </li>
            ))}
          </ul>
          <div className={s.menuFoot}>
            <a href={COMPANY.telHref} className={s.tel}>
              <span className="num">{COMPANY.tel}</span>
              <small>
                {COMPANY.hours}　定休日 {COMPANY.closed}
              </small>
            </a>
            <a href={COMPANY.line} className={s.line} target="_blank" rel="noopener">
              LINEで事前相談する
            </a>
            <ul className={s.langSp}>
              {LANGS.map((l) => (
                <li key={l.label}>
                  <a href={l.href}>{l.label}</a>
                </li>
              ))}
            </ul>
          </div>
        </div>
      </div>
    </header>
  );
}
