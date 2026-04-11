import sharp from 'sharp';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = dirname(fileURLToPath(import.meta.url));
const root = join(__dirname, '..');
const svg = join(root, 'static/icons/icon-192.svg');

await sharp(svg).resize(192, 192).png().toFile(join(root, 'static/icons/pwa-192.png'));
await sharp(svg).resize(512, 512).png().toFile(join(root, 'static/icons/pwa-512.png'));
console.log('Wrote static/icons/pwa-192.png and pwa-512.png');
