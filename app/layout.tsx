import type { Metadata, Viewport } from 'next';
import { Cormorant_Garamond, Shippori_Mincho_B1, Zen_Kaku_Gothic_New } from 'next/font/google';
import Header from './parts/Header';
import Footer from './parts/Footer';
import './globals.css';

const mincho = Shippori_Mincho_B1({ weight: ['500', '700', '800'], subsets: ['latin'], variable: '--font-mincho', display: 'swap', preload: false });
const latin = Cormorant_Garamond({ weight: ['300', '400', '500'], subsets: ['latin'], variable: '--font-latin', display: 'swap' });
const sans = Zen_Kaku_Gothic_New({ weight: ['400', '700'], subsets: ['latin'], variable: '--font-sans', display: 'swap', preload: false });

export const metadata: Metadata = {
  title: { default: 'Kuka｜金・貴金属・ジュエリー買取のご相談', template: '%s｜Kuka Precious Metals Japan' },
  description: '金・銀・プラチナ・パラジウムの貴金属取引を、確かな基準で。公表相場を参考に、品位・重量・状態を丁寧に確認します。東京・神田錦町。',
  robots: { index: false, follow: false },
};

export const viewport: Viewport = { themeColor: '#1b1a18' };

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="ja" className={`${mincho.variable} ${latin.variable} ${sans.variable}`}>
      <body>
        <a className="skip" href="#main">
          本文へ移動
        </a>
        <Header />
        <main id="main">{children}</main>
        <Footer />
      </body>
    </html>
  );
}
