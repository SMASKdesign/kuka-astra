// Astra 6.3（Codex）に作らせる写真の注文書。光・場所・禁止事項を全部の注文にそろえて付ける。
// 使い方: node astra/make-photos.mjs → astra/photos/batch.json と task.txt を書き出す
import fs from 'node:fs';

const STYLE =
  'STYLE: a real photograph for a quiet, high-end Japanese jeweller and precious metals buyer in Tokyo, shot by a professional still-life photographer. Full-frame camera, macro or 50mm lens, true-to-life colour with no colour grading, no teal-and-orange look, no HDR, no glow, no bokeh balls, no vignette. Warm low-key light with deep soft shadows. Real material details: tiny scratches on metal, dust, fabric fibres. Not an illustration, not a 3D render, not a glossy stock-photo look.';
const RULES =
  'Setting: Japan. Every person is Japanese. Absolutely no text, no letters, no numbers, no kanji, no hallmark stamps, no brand names, no logos, no signage, no screens with numbers, no watermark and no border anywhere in the image. Coins show only abstract relief patterns, never letters or faces.';
const p = (id, what, ar) => ({ id, prompt: [what, STYLE, RULES, `Aspect ratio ${ar}.`].join(' ') });
const W = '16:9 landscape', L = '3:2 landscape', P = '2:3 portrait', S = '1:1 square';

const list = [
  p('fv_edge', 'Extreme close-up of the curved rim of one thick, plain, polished pure gold coin lying flat in total darkness, seen from a very low angle so the rim forms a long gentle arc across the lower third of the frame like a planet horizon. A single warm light from behind grazes the rim so only a thin bright line of gold light glows along the arc, fading into black at both ends. The upper two thirds of the frame are almost pure black with a faint warm haze above the arc.', W),
  p('item_ingot', 'Three small plain precious metal bars with smooth unmarked surfaces, one gold, one silver, one platinum, lying slightly apart on a dark grey matte stone slab. Low warm light from the left, long soft shadows. Seen from slightly above.', L),
  p('item_coin', 'A short stack of thick gold coins and two silver coins seen from the side at table height, showing the fine reeded edges catching warm light, on a dark grey stone surface. One gold coin leans against the stack. The coin faces are not visible.', L),
  p('item_jewelry', 'A fine gold chain necklace, a plain gold ring and a pair of small gold hoop earrings resting on white boucle wool fabric with a soft curly texture. Soft warm light from a window on the right, seen from above at an angle.', L),
  p('item_silver', 'Antique silver cutlery: two spoons and a fork, and a small plain silver cup, on a dark walnut wood table. Soft warm side light shows the patina and tiny scratches.', L),
  p('item_scrap', 'A black velvet jeweller tray holding broken gold jewellery: a snapped thin gold chain, a single gold earring without its pair, a bent gold ring and a small gold pendant with a missing stone. Seen from directly above, soft even warm light.', L),
  p('item_industrial', 'Precious metal industrial material: a small coil of thin silver-coloured wire, a few cut offcuts of thin metal sheet, and a handful of tiny metal contact parts, arranged loosely on a light grey matte stone. Cool neutral soft light, seen from above at an angle.', L),
  p('assay_scale', 'Close-up of the hands of a Japanese woman in her forties wearing a dark navy jacket, using fine tweezers to place a plain gold ring onto the small round metal weighing pan of a precision laboratory balance on a light grey stone counter. Only the hands, the tweezers, the ring and the pan are in sharp focus; the balance display is outside the frame. Soft warm light.', L),
  p('assay_loupe', 'Close-up of a Japanese man in his fifties in a white shirt holding a jeweller loupe very close to a gold chain bracelet lying on a black velvet tray, his face out of the frame, only his hands and the loupe visible. Warm soft light from above.', L),
  p('counter', 'Inside a bright, calm jewellery buying counter in Tokyo: a light grey stone oval table, white boucle chairs, a black velvet tray with a gold necklace on it, a Japanese staff woman in her forties in a dark jacket explaining gently to a customer whose back is to the camera. Herringbone wood floor, black steel framed glass walls behind. Faces partly out of frame or turned away. Soft daylight with warm ceiling light.', L),
  p('tex_facet', 'Close-up of a large interior wall panel made of many angular triangular facets that radiate out from several points, like a carved crystal, all in one warm amber orange colour, lit by a warm LED strip from the top so the facets make soft light and shadow. The panel fills the whole frame, no edges, no objects.', W),
];

fs.mkdirSync('astra/photos/images', { recursive: true });
fs.writeFileSync('astra/photos/batch.json', JSON.stringify(list, null, 1));
fs.writeFileSync(
  'astra/photos/task.txt',
  `Read batch.json in the current folder. It is a list of items with "id" and "prompt". For each item, in order:

1. Generate exactly one image from its "prompt" with your built-in image generation tool. Send the prompt text as it is written, without shortening or rewriting it. Use the aspect ratio written at the end of the prompt. Use the highest quality the tool offers.
2. Save the image into the images folder as <id>.png (for example images/item_coin.png). Keep the original resolution. Do not post-process, crop, resize or recolour the image.

Do not change batch.json. Do not create any other files except the images and images/log.txt with one line per item: the id, a TAB, the saved file name, a TAB, and the pixel size of the image.
If an image comes back with any visible text, letters, numbers, kanji, stamp, logo or watermark in it, or with people who are clearly not Japanese, generate that item once more and keep the better one.
If image generation fails for an item, write the id, a TAB and FAILED, and continue with the next item.
If image generation is not available to you at all, write "NO_IMAGE_TOOL" into images/log.txt and stop.
`
);
console.log(list.length, list.map((x) => x.id).join(' '));
