/**
 * Pixel art build: 32x32 text matrices -> PNG (1x, @2x, @4x, @8x) + SVG.
 *
 * Source:  resources/pixel/<category>/<name>.txt
 *          32 lines x 32 chars, one palette index (0-9a-f) per pixel, "." = transparent.
 * Palette: resources/pixel/palette.json (single source of truth).
 * Output:  public/images/pixel/<category>/<name>{,@2x,@3x,@4x,@6x,@8x}.png, <name>.svg
 *          and a dark-theme twin <name>.dark{,@Nx}.png whose dark outer outline becomes a light rim.
 *          Also resources/css/pixel-palette.css (--px-0 ... --px-f) and the Tordi favicons
 *          (favicon.svg, favicon-32.png, favicon.ico, apple-touch-icon.png, app-icon-192/512.png).
 *
 * Zero dependencies (node:zlib). Upscaling is pure integer pixel replication
 * (nearest neighbour), so no resampling or anti-aliasing can sneak in.
 *
 * Usage: node resources/pixel/build.mjs [--out <dir>] [--only <name,name>] [--palette <file>] [--check]
 */
import { readFileSync, writeFileSync, mkdirSync, readdirSync, statSync } from 'node:fs';
import { join, relative, dirname, basename } from 'node:path';
import { deflateSync } from 'node:zlib';
import { fileURLToPath } from 'node:url';

const SIZE = 32;
const SCALES = [2, 3, 4, 6, 8];
const DARK_OUTLINE = ['0', '1', '7', '8', 'b', 'f'];
const RIM = 'e';
const root = dirname(fileURLToPath(import.meta.url));
const args = process.argv.slice(2);
const option = (name) => (args.includes(name) ? args[args.indexOf(name) + 1] : null);
const outDir = option('--out') ?? join(root, '../../public/images/pixel');
const only = option('--only')?.split(',') ?? null;
const checkOnly = args.includes('--check');

const palette = JSON.parse(readFileSync(option('--palette') ?? join(root, 'palette.json'), 'utf8'));
const indices = Object.keys(palette.colors);
const rgb = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));

/** @returns {string[]} all .txt sources below the pixel folder */
const sources = (dir) => readdirSync(dir).flatMap((entry) => {
    const path = join(dir, entry);

    if (statSync(path).isDirectory()) {
        return sources(path);
    }

    return path.endsWith('.txt') ? [path] : [];
});

function validate(name, rows) {
    const errors = [];
    const warnings = [];

    if (rows.length !== SIZE) {
        errors.push(`${rows.length} satır var, ${SIZE} olmalı`);
    }

    rows.forEach((row, y) => {
        if (row.length !== SIZE) {
            errors.push(`satır ${y + 1}: ${row.length} karakter, ${SIZE} olmalı`);
        }

        [...row].forEach((char, x) => {
            if (char !== '.' && ! indices.includes(char)) {
                errors.push(`(${x},${y}): "${char}" palette yok`);
            }
        });
    });

    const used = new Set(rows.join('').replaceAll('.', ''));

    if (used.size > palette.maxColorsPerAsset) {
        errors.push(`${used.size} renk kullanılmış, en fazla ${palette.maxColorsPerAsset}`);
    }

    // Orphan pixels: a lone pixel none of whose 8 neighbours share its colour.
    rows.forEach((row, y) => [...row].forEach((char, x) => {
        if (char === '.' || errors.length) {
            return;
        }

        const lonely = [-1, 0, 1].every((dy) => [-1, 0, 1].every((dx) => (dx === 0 && dy === 0) || rows[y + dy]?.[x + dx] !== char));

        if (lonely && ! (palette.allowLonely ?? []).includes(char)) {
            warnings.push(`(${x},${y}) yalnız piksel "${char}"`);
        }
    }));

    return { errors, warnings, colors: used.size };
}

function crcTable() {
    const table = new Uint32Array(256);

    for (let n = 0; n < 256; n++) {
        let c = n;

        for (let k = 0; k < 8; k++) {
            c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
        }

        table[n] = c >>> 0;
    }

    return table;
}

const CRC = crcTable();
const crc32 = (buffer) => {
    let c = 0xffffffff;

    for (const byte of buffer) {
        c = CRC[(c ^ byte) & 0xff] ^ (c >>> 8);
    }

    return (c ^ 0xffffffff) >>> 0;
};

function chunk(type, data) {
    const length = Buffer.alloc(4);
    length.writeUInt32BE(data.length);
    const body = Buffer.concat([Buffer.from(type, 'ascii'), data]);
    const crc = Buffer.alloc(4);
    crc.writeUInt32BE(crc32(body));

    return Buffer.concat([length, body, crc]);
}

/** Palette-indexed PNG-8 with a single fully transparent entry (no partial alpha). */
function png(rows, scale, background = null) {
    const size = rows.length * scale;
    const transparent = indices.length;
    const plte = Buffer.from(indices.flatMap((index) => rgb(palette.colors[index])));
    const trns = Buffer.from([...indices.map(() => 255), 0]);
    const plteWithClear = Buffer.concat([plte, Buffer.from([0, 0, 0])]);
    const raw = Buffer.alloc(size * (size + 1));

    for (let y = 0; y < size; y++) {
        raw[y * (size + 1)] = 0;

        for (let x = 0; x < size; x++) {
            const char = rows[Math.floor(y / scale)][Math.floor(x / scale)];
            const pixel = char === '.' ? background : char;
            raw[y * (size + 1) + 1 + x] = pixel === null ? transparent : indices.indexOf(pixel);
        }
    }

    const header = Buffer.alloc(13);
    header.writeUInt32BE(size, 0);
    header.writeUInt32BE(size, 4);
    header.set([8, 3, 0, 0, 0], 8);

    return Buffer.concat([
        Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]),
        chunk('IHDR', header),
        chunk('PLTE', plteWithClear),
        chunk('tRNS', trns),
        chunk('IDAT', deflateSync(raw, { level: 9 })),
        chunk('IEND', Buffer.alloc(0)),
    ]);
}

/** One <path> per colour; every horizontal run becomes "M x y h n v1 h-n z". */
function svg(rows, label) {
    const paths = new Map();

    rows.forEach((row, y) => {
        let x = 0;

        while (x < SIZE) {
            const char = row[x];
            let width = 1;

            while (x + width < SIZE && row[x + width] === char) {
                width++;
            }

            if (char !== '.') {
                paths.set(char, (paths.get(char) ?? '') + `M${x} ${y}h${width}v1h-${width}z`);
            }

            x += width;
        }
    });

    const body = [...paths].map(([char, d]) => `<path fill="${palette.colors[char]}" d="${d}"/>`).join('');

    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${SIZE} ${SIZE}" width="${SIZE}" height="${SIZE}" shape-rendering="crispEdges" role="img" aria-label="${label}">${body}</svg>`;
}

/** Dark theme twin: dark outline pixels touching transparency become a light rim. */
function darkTwin(rows) {
    return rows.map((row, y) => [...row].map((char, x) => {
        const touchesClear = [[1, 0], [-1, 0], [0, 1], [0, -1]].some(([dx, dy]) => (rows[y + dy]?.[x + dx] ?? '.') === '.');

        return touchesClear && DARK_OUTLINE.includes(char) ? RIM : char;
    }).join(''));
}

function writeAsset(target, name, rows) {
    writeFileSync(join(target, `${name}.png`), png(rows, 1));

    for (const scale of SCALES) {
        writeFileSync(join(target, `${name}@${scale}x.png`), png(rows, scale));
    }
}

/** favicon.ico for browsers that ask for it on their own: PNG images inside an ICO container. */
function ico(images, sizes) {
    const header = Buffer.alloc(6);
    header.writeUInt16LE(0, 0);
    header.writeUInt16LE(1, 2);
    header.writeUInt16LE(images.length, 4);
    let offset = 6 + images.length * 16;
    const entries = images.map((image, index) => {
        const entry = Buffer.alloc(16);
        entry.writeUInt8(sizes[index] >= 256 ? 0 : sizes[index], 0);
        entry.writeUInt8(sizes[index] >= 256 ? 0 : sizes[index], 1);
        entry.writeUInt16LE(1, 4);
        entry.writeUInt16LE(32, 6);
        entry.writeUInt32LE(image.length, 8);
        entry.writeUInt32LE(offset, 12);
        offset += image.length;

        return entry;
    });

    return Buffer.concat([header, ...entries, ...images]);
}

let failed = false;

for (const file of sources(root)) {
    const name = basename(file, '.txt');

    if (only && ! only.includes(name)) {
        continue;
    }

    const category = relative(root, dirname(file));
    const rows = readFileSync(file, 'utf8').replace(/\r/g, '').split('\n').filter((row) => row.length > 0);
    const { errors, warnings, colors } = validate(name, rows);

    if (errors.length) {
        failed = true;
        console.error(`✗ ${category}/${name}\n  ${errors.slice(0, 12).join('\n  ')}`);
        continue;
    }

    console.log(`✓ ${category}/${name}  ${SIZE}x${SIZE}, ${colors} renk${warnings.length ? `, ${warnings.length} uyarı: ${warnings.slice(0, 6).join('; ')}` : ''}`);

    if (checkOnly) {
        continue;
    }

    const target = join(outDir, category);
    mkdirSync(target, { recursive: true });
    writeAsset(target, name, rows);
    writeAsset(target, `${name}.dark`, darkTwin(rows));
    writeFileSync(join(target, `${name}.svg`), svg(rows, name));

    if (category === 'characters' && name === 'tordi' && ! option('--out')) {
        const publicDir = join(root, '../../public');
        const padded = [...Array(2).fill('.'.repeat(SIZE + 4)), ...rows.map((row) => `..${row}..`), ...Array(2).fill('.'.repeat(SIZE + 4))];
        writeFileSync(join(publicDir, 'favicon-32.png'), png(rows, 1));
        writeFileSync(join(publicDir, 'favicon.svg'), svg(rows, 'Tourdle'));
        writeFileSync(join(publicDir, 'apple-touch-icon.png'), png(padded, 5, 'c'));
        writeFileSync(join(publicDir, 'favicon.ico'), ico([png(rows, 1), png(rows, 2)], [SIZE, SIZE * 2]));

        // Home screen app icons (manifest.webmanifest): Tordi in the safe middle of a light tile.
        const padTo = (grid) => {
            const side = (grid - SIZE) / 2;
            const blank = '.'.repeat(grid);

            return [...Array(side).fill(blank), ...rows.map((row) => '.'.repeat(side) + row + '.'.repeat(side)), ...Array(side).fill(blank)];
        };
        writeFileSync(join(publicDir, 'app-icon-192.png'), png(padTo(48), 4, 'c'));
        writeFileSync(join(publicDir, 'app-icon-512.png'), png(padTo(64), 8, 'c'));
    }
}

if (! checkOnly && ! option('--out')) {
    const css = Object.entries(palette.colors).map(([index, hex]) => `    --px-${index}: ${hex};`).join('\n');
    writeFileSync(join(root, '../css/pixel-palette.css'), `/* Generated by resources/pixel/build.mjs from palette.json — do not edit by hand. */\n:root {\n${css}\n}\n`);
}

if (failed) {
    process.exitCode = 1;
}
