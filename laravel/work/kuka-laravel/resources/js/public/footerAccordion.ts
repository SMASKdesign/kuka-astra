/**
 * フッターの分類リンクを、狭い幅のときだけアコーディオンにする。
 *
 * Blade 側は `<details open>` で出している。開いた状態が既定なので、
 * JS が動かない環境でもリンクは必ず読める。
 *
 * `open` を外した状態を既定にしてはいけない。閉じた <details> の中身は
 * `::details-content { content-visibility: hidden }` で描画そのものが止まるため、
 * 子要素に `display: grid !important` を当ててもPCで中身が出ない
 * （2026-09-04、実際にこれでフッターのリンクが全部消えた）。
 */
const NARROW = '(max-width: 600px)';

export function initialiseFooterAccordion(): void {
    const groups = Array.from(
        document.querySelectorAll<HTMLDetailsElement>('.kuka-footer-group'),
    );
    if (groups.length === 0) {
        return;
    }

    const narrow = window.matchMedia(NARROW);

    const apply = (): void => {
        groups.forEach((group) => {
            // 広い幅では常に開く。狭い幅では畳んだ状態から始める。
            // 狭い幅で利用者が自分で開いたものは、そのままにしておきたいので
            // 幅をまたいだときだけ触る。
            group.open = ! narrow.matches;
        });
    };

    apply();
    narrow.addEventListener('change', apply);
}
