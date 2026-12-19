/**
 * フッター背景画像を、フッターが画面に近づいた時点で読み込む。
 *
 * レイアウトの <head> で `data-footer-bg-deferred` を付けたときだけ画像を止める。
 * 付かない環境（スクリプト無効など）では CSS の既定どおり最初から表示される。
 * このモジュールが読めなかった場合も、<head> 側の load 後タイマーで表示される。
 */
const READY = 'is-footer-bg-ready';

export function initialiseDeferredFooterBackground(): () => void {
    const root = document.documentElement;
    if (!root.hasAttribute('data-footer-bg-deferred') || root.classList.contains(READY)) {
        return () => undefined;
    }

    const reveal = (): void => root.classList.add(READY);
    const scenes = Array.from(document.querySelectorAll<HTMLElement>('.cta-footer-scene, .site-footer'));
    if (scenes.length === 0 || typeof IntersectionObserver === 'undefined') {
        reveal();
        return () => undefined;
    }

    // 1画面分手前で読み始め、スクロールで到達したときには表示済みにする。
    const observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
            reveal();
            observer.disconnect();
        }
    }, { rootMargin: '100% 0px' });
    scenes.forEach((scene) => observer.observe(scene));

    return () => observer.disconnect();
}
