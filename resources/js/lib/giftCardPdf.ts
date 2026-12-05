/**
 * PDF des cartes cadeaux, fabriqué dans le navigateur, sans dépendance : chaque carte affichée (GiftCardVisual)
 * est copiée avec ses styles calculés dans une image SVG (foreignObject), dessinée sur un canevas à 300 dpi,
 * puis les pages sont assemblées en JPEG dans un PDF minimal.
 *
 * - A5 : une carte par page A5 paysage (210 × 148 mm), le fichier à joindre au mail ;
 * - A6 : 4 cartes par page A4 paysage (297 × 210 mm), bord à bord, à couper en croix au milieu.
 *
 * Fonctionne dans Chrome. Safari refuse de lire un canevas qui a reçu ce type d'image : l'erreur est remontée.
 */

export type GiftCardPdfFormat = 'a5' | 'a6';

const DPI = 300;
const MM_PER_INCH = 25.4;
const PT_PER_MM = 72 / MM_PER_INCH;

const SHEETS: Record<GiftCardPdfFormat, { widthMm: number; heightMm: number; perPage: number; cols: number }> = {
    a5: { widthMm: 210, heightMm: 148, perPage: 1, cols: 1 },
    a6: { widthMm: 297, heightMm: 210, perPage: 4, cols: 2 },
};

const mmToPx = (mm: number) => Math.round((mm / MM_PER_INCH) * DPI);

/** Attend que les images de l'élément soient chargées (ou en échec) : sans elles, la carte serait incomplète */
export function imagesLoaded(container: ParentNode): Promise<void> {
    const images = Array.from(container.querySelectorAll('img'));
    return Promise.all(
        images.map(img =>
            img.complete
                ? undefined
                : new Promise<void>(resolve => {
                      img.addEventListener('load', () => resolve(), { once: true });
                      img.addEventListener('error', () => resolve(), { once: true });
                  }),
        ),
    ).then(() => undefined);
}

const dataUrlCache = new Map<string, Promise<string>>();

function toDataUrl(src: string): Promise<string> {
    if (!dataUrlCache.has(src)) {
        dataUrlCache.set(
            src,
            fetch(src)
                .then(res => res.blob())
                .then(
                    blob =>
                        new Promise<string>((resolve, reject) => {
                            const reader = new FileReader();
                            reader.onload = () => resolve(reader.result as string);
                            reader.onerror = () => reject(reader.error);
                            reader.readAsDataURL(blob);
                        }),
                ),
        );
    }
    return dataUrlCache.get(src)!;
}

/** Copie de l'élément avec tous ses styles calculés en ligne (les cqw deviennent des px) et ses images en data: */
async function inlineClone(source: HTMLElement): Promise<HTMLElement> {
    const clone = source.cloneNode(true) as HTMLElement;
    const sources = [source, ...Array.from(source.querySelectorAll<HTMLElement>('*'))];
    const clones = [clone, ...Array.from(clone.querySelectorAll<HTMLElement>('*'))];

    await Promise.all(
        sources.map(async (el, i) => {
            const target = clones[i];
            const computed = getComputedStyle(el);
            let css = '';
            for (let p = 0; p < computed.length; p++) {
                const name = computed[p];
                css += `${name}:${computed.getPropertyValue(name)};`;
            }
            target.setAttribute('style', css);
            target.removeAttribute('class');
            if (el instanceof HTMLImageElement) {
                (target as HTMLImageElement).src = await toDataUrl(el.currentSrc || el.src);
                target.removeAttribute('srcset');
            }
        }),
    );

    clone.style.position = 'relative';
    clone.style.left = '0';
    clone.style.top = '0';
    clone.style.margin = '0';
    return clone;
}

/** Une carte rendue sur un canevas de la taille voulue (pixels à 300 dpi) */
async function rasterize(card: HTMLElement, widthPx: number, heightPx: number): Promise<HTMLCanvasElement> {
    const rect = card.getBoundingClientRect();
    const clone = await inlineClone(card);
    const xhtml = new XMLSerializer().serializeToString(clone);
    const svg =
        `<svg xmlns="http://www.w3.org/2000/svg" width="${widthPx}" height="${heightPx}" viewBox="0 0 ${rect.width} ${rect.height}" preserveAspectRatio="none">` +
        `<foreignObject x="0" y="0" width="${rect.width}" height="${rect.height}">${xhtml}</foreignObject></svg>`;

    const image = new Image();
    image.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
    await image.decode();

    const canvas = document.createElement('canvas');
    canvas.width = widthPx;
    canvas.height = heightPx;
    canvas.getContext('2d')!.drawImage(image, 0, 0, widthPx, heightPx);
    return canvas;
}

async function canvasToJpeg(canvas: HTMLCanvasElement): Promise<Uint8Array> {
    const blob = await new Promise<Blob | null>(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.92));
    if (!blob) throw new Error('Image de la page impossible à produire.');
    return new Uint8Array(await blob.arrayBuffer());
}

/** PDF minimal : une image JPEG pleine page par page */
function buildPdf(pages: { jpeg: Uint8Array; widthPx: number; heightPx: number; widthPt: number; heightPt: number }[]): Blob {
    const encoder = new TextEncoder();
    const parts: Uint8Array[] = [];
    const offsets: number[] = [];
    let length = 0;
    const push = (chunk: Uint8Array | string) => {
        const bytes = typeof chunk === 'string' ? encoder.encode(chunk) : chunk;
        parts.push(bytes);
        length += bytes.length;
    };
    const object = (id: number, body: (string | Uint8Array)[]) => {
        offsets[id] = length;
        push(`${id} 0 obj\n`);
        body.forEach(push);
        push('\nendobj\n');
    };

    // 1 : catalogue, 2 : pages, puis pour chaque page : page, contenu, image
    const pageIds = pages.map((_, i) => 3 + i * 3);
    push('%PDF-1.4\n%âãÏÓ\n');
    object(1, ['<< /Type /Catalog /Pages 2 0 R >>']);
    object(2, [`<< /Type /Pages /Count ${pages.length} /Kids [${pageIds.map(id => `${id} 0 R`).join(' ')}] >>`]);
    pages.forEach((page, i) => {
        const pageId = pageIds[i];
        const w = page.widthPt.toFixed(2);
        const h = page.heightPt.toFixed(2);
        const content = `q ${w} 0 0 ${h} 0 0 cm /Im0 Do Q`;
        object(pageId, [
            `<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${w} ${h}] /Resources << /XObject << /Im0 ${pageId + 2} 0 R >> >> /Contents ${pageId + 1} 0 R >>`,
        ]);
        object(pageId + 1, [`<< /Length ${content.length} >>\nstream\n${content}\nendstream`]);
        object(pageId + 2, [
            `<< /Type /XObject /Subtype /Image /Width ${page.widthPx} /Height ${page.heightPx} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ${page.jpeg.length} >>\nstream\n`,
            page.jpeg,
            '\nendstream',
        ]);
    });

    const count = 3 + pages.length * 3;
    const xref = length;
    push(`xref\n0 ${count}\n0000000000 65535 f \n`);
    for (let id = 1; id < count; id++) push(`${String(offsets[id]).padStart(10, '0')} 00000 n \n`);
    push(`trailer\n<< /Size ${count} /Root 1 0 R >>\nstartxref\n${xref}\n%%EOF\n`);

    return new Blob(parts as BlobPart[], { type: 'application/pdf' });
}

/** Fabrique le PDF des cartes rendues dans `container` (éléments .gift-card-visual__card) et le télécharge */
export async function downloadGiftCardsPdf(container: HTMLElement, format: GiftCardPdfFormat, filename: string): Promise<void> {
    const cards = Array.from(container.querySelectorAll<HTMLElement>('.gift-card-visual__card'));
    if (cards.length === 0) throw new Error('Aucune carte à mettre dans le PDF.');

    await document.fonts.ready;
    await imagesLoaded(container);

    const sheet = SHEETS[format];
    const pageW = mmToPx(sheet.widthMm);
    const pageH = mmToPx(sheet.heightMm);
    const rows = sheet.perPage / sheet.cols;
    const cellW = Math.floor(pageW / sheet.cols);
    const cellH = Math.floor(pageH / rows);

    const pages = [];
    for (let start = 0; start < cards.length; start += sheet.perPage) {
        const canvas = document.createElement('canvas');
        canvas.width = pageW;
        canvas.height = pageH;
        const ctx = canvas.getContext('2d')!;
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, pageW, pageH);

        const group = cards.slice(start, start + sheet.perPage);
        for (let i = 0; i < group.length; i++) {
            const cardCanvas = await rasterize(group[i], cellW, cellH);
            ctx.drawImage(cardCanvas, (i % sheet.cols) * cellW, Math.floor(i / sheet.cols) * cellH);
        }

        pages.push({
            jpeg: await canvasToJpeg(canvas),
            widthPx: pageW,
            heightPx: pageH,
            widthPt: sheet.widthMm * PT_PER_MM,
            heightPt: sheet.heightMm * PT_PER_MM,
        });
    }

    const url = URL.createObjectURL(buildPdf(pages));
    const link = document.createElement('a');
    link.href = url;
    link.download = filename.endsWith('.pdf') ? filename : `${filename}.pdf`;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 10_000);
}
