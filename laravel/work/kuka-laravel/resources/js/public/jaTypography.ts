/**
 * 日本語の改行を整える。
 *
 * ルール1（行頭に助詞を置かない）／2（単語の途中で改行しない）／
 * 3（最終行に1〜3文字だけ残さない）／4（行頭に約物を置かない）は CSS 側で処理する。
 * （`word-break: auto-phrase` / `text-wrap: pretty` / `line-break: strict`）
 *
 * ここで扱うのはルール5だけ。
 *   ルール5：「。」の後に文章を続けない ＝「。」の直後で改行する。
 *
 * ただし**全体のバランスを優先**する（代表指示・2026-09-04）。
 * 改行するとかえって収まりが悪くなる場合は改行しない。判断は下の shouldBreak を参照。
 *
 * 注意：テキストを <span> で分割しないこと。分割すると CSS の文節解析が効かなくなり、
 *       「パラジウム」→「パ / ラジウム」のように単語が割れる（SMASK 案件で実測済み）。
 *       そのため <br> の挿入だけを行い、文字列そのものは触らない。
 */

/** 演出や体裁の都合で触らない箇所 */
const SKIP = [
    '[data-no-ja]',
    '.home-copy-desktop',   // PC用の手動改行（desktop_lines）
    '.home-copy-natural',   // その読み上げ用の控え
    '.prices-card',         // 価格カードは1行ずつ組んである
    '.admin-shell',
].join(',');

/** 改行しても収まりが悪くならないか。悪くなるなら改行しない（バランス優先）。 */
function shouldBreak(before: string, after: string): boolean {
    const head = before.replace(/\s/g, '');
    const tail = after.replace(/\s/g, '');

    // 改行すると、どちらかが数文字だけの行になる場合は改行しない（ルール3と衝突するため）
    if (head.length <= 6 || tail.length <= 6) {
        return false;
    }

    return true;
}

/**
 * テキストノードの「。」の直後で改行する。文末の「。」は対象外。
 */
function breakAfterPeriods(node: Text): void {
    const text = node.data;
    if (!text.includes('。')) {
        return;
    }

    const parent = node.parentNode;
    if (parent === null) {
        return;
    }

    const fragment = document.createDocumentFragment();
    let buffer = '';
    let inserted = false;

    for (let index = 0; index < text.length; index += 1) {
        buffer += text[index];
        if (text[index] !== '。') {
            continue;
        }

        const rest = text.slice(index + 1);
        if (rest.trim() === '' || !shouldBreak(buffer, rest)) {
            continue;
        }

        fragment.appendChild(document.createTextNode(buffer));
        fragment.appendChild(document.createElement('br'));
        buffer = '';
        inserted = true;
    }

    if (!inserted) {
        return;
    }

    if (buffer !== '') {
        fragment.appendChild(document.createTextNode(buffer));
    }
    parent.replaceChild(fragment, node);
}

export function applyJaTypography(): void {
    if (document.body.dataset.locale !== 'ja') {
        return;
    }

    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
        acceptNode(node) {
            const text = node as Text;
            if (!text.data.includes('。')) {
                return NodeFilter.FILTER_REJECT;
            }

            const parent = text.parentElement;
            if (parent === null || parent.closest(SKIP) !== null) {
                return NodeFilter.FILTER_REJECT;
            }
            if (parent.tagName === 'SCRIPT' || parent.tagName === 'STYLE' || parent.tagName === 'TITLE') {
                return NodeFilter.FILTER_REJECT;
            }

            return NodeFilter.FILTER_ACCEPT;
        },
    });

    const nodes: Text[] = [];
    let current: Node | null;
    while ((current = walker.nextNode()) !== null) {
        nodes.push(current as Text);
    }

    nodes.forEach(breakAfterPeriods);
}
