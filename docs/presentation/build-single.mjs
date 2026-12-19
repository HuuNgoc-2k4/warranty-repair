// Gộp index.html cùng giao diện, font, ảnh, tiếng thành một file thuyet-trinh.html mở ở đâu cũng chạy.
//   node build-single.mjs
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, extname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = dirname(fileURLToPath(import.meta.url));
const OUTPUT = 'thuyet-trinh.html';
const MIME = { '.ttf': 'font/ttf', '.webp': 'image/webp', '.mp3': 'audio/mpeg', '.m4a': 'audio/mp4' };

const text = (file) => readFileSync(join(ROOT, file), 'utf8');
const dataUri = (file) => `data:${MIME[extname(file)]};base64,${readFileSync(join(ROOT, file)).toString('base64')}`;

const css = text('deck.css').replace(/url\((fonts\/[^)]+)\)/g, (_, file) => `url(${dataUri(file)})`);
const html = text('index.html')
  .replace('<link rel="stylesheet" href="deck.css">', () => `<style>\n${css}</style>`)
  .replace(/src="(img\/[^"]+)"/g, (_, file) => `src="${dataUri(file)}"`)
  .replace(/<script src="([^"]+)"><\/script>/g, (_, file) => {
    const code = text(file).replace(/"(audio\/[^"]+\.(?:mp3|m4a))"/g, (match, audio) => `"${dataUri(audio)}"`);
    return `<script>\n${code}</script>`;
  });

const leftover = html.match(/(?:src|href)="(?!data:)[^"]+"|url\((?!data:|#)[^)]+\)/g);
if (leftover) { throw new Error(`Còn file chưa gộp: ${leftover.join(', ')}`); }
writeFileSync(join(ROOT, OUTPUT), html);
console.log(`${OUTPUT}: ${(Buffer.byteLength(html) / 1048576).toFixed(1)} MB`);
