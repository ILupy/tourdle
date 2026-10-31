/**
 * Draws the end-of-game result card on a <canvas> and returns it as a PNG.
 *
 * No screenshot library: the card is painted from the same data the page
 * shows, at 3x (1080px wide), with image smoothing off so the pixel art
 * characters and icons stay crisp. The share button and countdown are left
 * out; a Tourdle signature goes at the bottom instead.
 */

const WIDTH = 360;
const SCALE = 3;
const PAD = 24;
const FONT = '"Instrument Sans", ui-sans-serif, system-ui, sans-serif';
// 32x32 icons are drawn at exactly 64 output pixels (2x) so their pixels stay even.
const ICON = 64 / SCALE;

const COLORS = {
    top: '#001a33',
    middle: '#003366',
    bottom: '#0b4f8a',
    yellow: '#FFCC00',
    navy: '#002447',
    correct: '#10b981',
    present: '#fbbf24',
    absent: 'rgba(255,255,255,0.25)',
    soft: 'rgba(255,255,255,0.10)',
    softer: 'rgba(255,255,255,0.05)',
    line: 'rgba(255,255,255,0.12)',
    muted: 'rgba(219,234,254,0.75)',
};

// Colour blind mode (Settings → Appearance): orange and blue instead of green and yellow.
const COLORBLIND = { correct: '#f5793a', present: '#3d8fe0' };

// Older phones (iOS < 16) have no roundRect on the canvas: draw the rounded corners by hand.
if (typeof CanvasRenderingContext2D !== 'undefined' && ! CanvasRenderingContext2D.prototype.roundRect) {
    CanvasRenderingContext2D.prototype.roundRect = function (x, y, width, height, radius) {
        const r = Math.max(0, Math.min(radius, width / 2, height / 2));
        this.moveTo(x + r, y);
        this.arcTo(x + width, y, x + width, y + height, r);
        this.arcTo(x + width, y + height, x, y + height, r);
        this.arcTo(x, y + height, x, y, r);
        this.arcTo(x, y, x + width, y, r);
        this.closePath();
    };
}

const loadImage = (src) => new Promise((resolve) => {
    const image = new Image();
    image.onload = () => resolve(image);
    image.onerror = () => resolve(null);
    image.src = src;
});

function wrap(ctx, text, maxWidth) {
    const lines = [];
    let line = '';

    for (const word of text.split(' ')) {
        const next = line ? `${line} ${word}` : word;

        if (ctx.measureText(next).width > maxWidth && line) {
            lines.push(line);
            line = word;
        } else {
            line = next;
        }
    }

    return line ? [...lines, line] : lines;
}

function pill(ctx, x, y, width, height, fill) {
    ctx.fillStyle = fill;
    ctx.beginPath();
    ctx.roundRect(x, y, width, height, height / 2);
    ctx.fill();
}

/**
 * @param {object} data  See the result card in tourdle-game.blade.php.
 * @returns {Promise<Blob>}
 */
export async function renderResultCard(data) {
    await document.fonts?.ready;

    const [avatar, ...icons] = await Promise.all([
        loadImage(data.avatar),
        ...data.chips.map((chip) => loadImage(chip.icon)),
        loadImage(data.wordmark),
    ]);
    const wordmark = icons.pop();

    // First pass measures the height, the second one paints.
    const measure = document.createElement('canvas').getContext('2d');
    measure.font = `500 14px ${FONT}`;
    const subtitleLines = wrap(measure, data.subtitle, WIDTH - PAD * 2);

    // Chips wrap onto more lines when they do not fit the card width.
    measure.font = `700 12px ${FONT}`;
    const chipWidth = (chip) => 10 + ICON + 6 + measure.measureText(chip.text).width + 14;
    const chipLines = [];
    for (const chip of data.chips) {
        const line = chipLines[chipLines.length - 1];
        const lineWidth = line ? line.reduce((sum, item) => sum + chipWidth(item) + 8, -8) : 0;

        if (line && lineWidth + 8 + chipWidth(chip) <= WIDTH - PAD * 2) {
            line.push(chip);
        } else {
            chipLines.push([chip]);
        }
    }
    const chipsHeight = chipLines.length > 0 ? chipLines.length * 36 - 8 + 24 : 0;

    const gridHeight = data.rows.length * 20;
    const statsHeight = data.results ? 28 + 14 + 64 + data.results.distribution.length * 24 + (data.results.topText ? 30 : 0) + 24 : 0;
    // Mirrors the y steps of the painting below.
    const height = PAD + 72 + 18 + 30 + 24 + subtitleLines.length * 20 + 10 + chipsHeight + gridHeight + 24 + statsHeight + 64;

    const canvas = document.createElement('canvas');
    canvas.width = WIDTH * SCALE;
    canvas.height = height * SCALE;
    const ctx = canvas.getContext('2d');
    ctx.scale(SCALE, SCALE);
    ctx.imageSmoothingEnabled = false;

    // Background: the same navy gradient as the card, with soft circles.
    const background = ctx.createLinearGradient(0, 0, WIDTH, height);
    background.addColorStop(0, COLORS.top);
    background.addColorStop(0.5, COLORS.middle);
    background.addColorStop(1, COLORS.bottom);
    ctx.fillStyle = background;
    ctx.beginPath();
    ctx.roundRect(0, 0, WIDTH, height, 28);
    ctx.fill();
    ctx.save();
    ctx.clip();
    ctx.fillStyle = 'rgba(255,255,255,0.05)';
    ctx.beginPath();
    ctx.arc(WIDTH - 20, 20, 80, 0, Math.PI * 2);
    ctx.fill();
    ctx.fillStyle = 'rgba(255,204,0,0.08)';
    ctx.beginPath();
    ctx.arc(10, 300, 70, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();

    ctx.textAlign = 'center';
    ctx.textBaseline = 'alphabetic';
    let y = PAD;

    // Character
    if (avatar) {
        ctx.drawImage(avatar, WIDTH / 2 - 32, y, 64, 64);
    }
    y += 72 + 18;

    // Meta line, title, subtitle
    ctx.fillStyle = COLORS.muted;
    ctx.font = `700 11px ${FONT}`;
    ctx.letterSpacing = '3px';
    ctx.fillText(data.meta.toLocaleUpperCase('tr-TR'), WIDTH / 2, y);
    ctx.letterSpacing = '0px';
    y += 30;

    ctx.fillStyle = '#ffffff';
    ctx.font = `800 26px ${FONT}`;
    ctx.fillText(data.title, WIDTH / 2, y);
    y += 24;

    ctx.fillStyle = 'rgba(219,234,254,0.9)';
    ctx.font = `500 14px ${FONT}`;
    for (const line of subtitleLines) {
        ctx.fillText(line, WIDTH / 2, y);
        y += 20;
    }
    y += 10;

    // Chips (one or more centred lines)
    ctx.font = `700 12px ${FONT}`;
    for (const line of chipLines) {
        const lineWidth = line.reduce((sum, chip) => sum + chipWidth(chip) + 8, -8);
        let x = (WIDTH - lineWidth) / 2;

        for (const chip of line) {
            const width = chipWidth(chip);
            const icon = icons[data.chips.indexOf(chip)];
            pill(ctx, x, y, width, 28, chip.primary ? COLORS.yellow : COLORS.soft);
            if (icon) {
                ctx.drawImage(icon, x + 10, y + (28 - ICON) / 2, ICON, ICON);
            }
            ctx.fillStyle = chip.primary ? COLORS.navy : '#ffffff';
            ctx.textAlign = 'left';
            ctx.fillText(chip.text, x + 10 + ICON + 6, y + 18.5);
            ctx.textAlign = 'center';
            x += width + 8;
        }
        y += 36;
    }
    y += chipLines.length > 0 ? 24 - 8 : 0;

    // Result grid (letters hidden)
    const colorblind = typeof document !== 'undefined' && document.documentElement.classList.contains('colorblind');
    const tile = 16;
    const gap = 4;
    for (const row of data.rows) {
        let tileX = (WIDTH - (row.length * tile + (row.length - 1) * gap)) / 2;
        for (const status of row) {
            ctx.fillStyle = (colorblind ? COLORBLIND[status] : null) ?? COLORS[status] ?? COLORS.absent;
            ctx.beginPath();
            ctx.roundRect(tileX, y, tile, tile, 4);
            ctx.fill();
            tileX += tile + gap;
        }
        y += tile + gap;
    }
    y += 24;

    // Class results
    if (data.results) {
        const results = data.results;
        ctx.fillStyle = COLORS.line;
        ctx.fillRect(0, y, WIDTH, 1);
        ctx.fillStyle = 'rgba(0,0,0,0.10)';
        ctx.fillRect(0, y + 1, WIDTH, statsHeight - 1);
        y += 28;

        ctx.textAlign = 'left';
        ctx.fillStyle = '#ffffff';
        ctx.font = `800 14px ${FONT}`;
        ctx.fillText('Bugün sınıf nasıl yaptı?', PAD, y);
        ctx.textAlign = 'right';
        ctx.fillStyle = COLORS.muted;
        ctx.font = `500 11px ${FONT}`;
        ctx.fillText(`${results.played} kişi oynadı`, WIDTH - PAD, y);
        y += 14;

        const boxWidth = (WIDTH - PAD * 2 - 16) / 3;
        results.boxes.forEach(([value, label], index) => {
            const boxX = PAD + index * (boxWidth + 8);
            ctx.fillStyle = COLORS.soft;
            ctx.beginPath();
            ctx.roundRect(boxX, y, boxWidth, 52, 12);
            ctx.fill();
            ctx.textAlign = 'center';
            ctx.fillStyle = '#ffffff';
            ctx.font = `800 18px ${FONT}`;
            ctx.fillText(value, boxX + boxWidth / 2, y + 25);
            ctx.fillStyle = COLORS.muted;
            ctx.font = `600 9px ${FONT}`;
            ctx.letterSpacing = '1px';
            ctx.fillText(label.toLocaleUpperCase('tr-TR'), boxX + boxWidth / 2, y + 42);
            ctx.letterSpacing = '0px';
        });
        y += 64;

        const max = Math.max(1, ...results.distribution.map(([, count]) => count));
        const barX = PAD + 16;
        const barWidth = WIDTH - PAD - barX;
        for (const [attempt, count, mine] of results.distribution) {
            ctx.textAlign = 'right';
            ctx.fillStyle = COLORS.muted;
            ctx.font = `700 11px ${FONT}`;
            ctx.fillText(String(attempt), PAD + 8, y + 13);

            ctx.fillStyle = COLORS.softer;
            ctx.beginPath();
            ctx.roundRect(barX, y, barWidth, 18, 5);
            ctx.fill();

            const width = Math.max(barWidth * 0.08, (count / max) * barWidth);
            ctx.fillStyle = mine ? COLORS.yellow : (count > 0 ? 'rgba(255,255,255,0.25)' : COLORS.soft);
            ctx.beginPath();
            ctx.roundRect(barX, y, width, 18, 5);
            ctx.fill();

            ctx.fillStyle = mine ? COLORS.navy : '#ffffff';
            ctx.font = `800 11px ${FONT}`;
            ctx.fillText(String(count), barX + width - 6, y + 13);
            y += 24;
        }

        if (results.topText) {
            ctx.textAlign = 'center';
            ctx.fillStyle = COLORS.yellow;
            ctx.font = `700 12px ${FONT}`;
            ctx.fillText(results.topText, WIDTH / 2, y + 14);
            y += 30;
        }
        y += 24;
    }

    // Signature
    ctx.fillStyle = COLORS.line;
    ctx.fillRect(0, y, WIDTH, 1);
    if (wordmark) {
        const markHeight = 18;
        const markWidth = wordmark.width / wordmark.height * markHeight;
        ctx.imageSmoothingEnabled = true;
        ctx.drawImage(wordmark, WIDTH / 2 - markWidth / 2, y + 16, markWidth, markHeight);
        ctx.imageSmoothingEnabled = false;
    }
    ctx.textAlign = 'center';
    ctx.fillStyle = COLORS.muted;
    ctx.font = `500 10px ${FONT}`;
    ctx.fillText(data.signature, WIDTH / 2, y + 50);

    return new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
}

/**
 * Share the card image (phone share sheet) or download it as a PNG file.
 */
export async function shareResultCard(data) {
    const blob = await renderResultCard(data);
    const file = new File([blob], data.fileName, { type: 'image/png' });

    if (navigator.canShare?.({ files: [file] }) && /Mobi|Android|iPhone|iPad/i.test(navigator.userAgent)) {
        try {
            await navigator.share({ files: [file] });

            return 'shared';
        } catch (error) {
            if (error.name === 'AbortError') {
                return 'cancelled';
            }
        }
    }

    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = data.fileName;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(link.href), 4000);

    return 'downloaded';
}
