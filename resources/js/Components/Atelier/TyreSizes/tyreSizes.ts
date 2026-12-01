/**
 * Équivalences de tailles de pneus : ETRTO (ISO 5775), pouces et ancienne notation française.
 *
 * Connaissance vélo générale, vérifiée par l'atelier : le nombre ETRTO (largeur-diamètre, en mm) est le seul
 * marquage qui ne trompe pas. Les tailles en pouces et en notation française sont des appellations commerciales,
 * parfois ambiguës : une même appellation peut correspondre à plusieurs diamètres.
 */

export interface TyreSize {
    /** Largeur-diamètre en mm, tel qu'écrit sur le flanc : « 47-622 ». */
    etrto: string;
    inches: string[];
    french: string[];
}

export interface TyreDiameterGroup {
    /** Diamètre d'accrochage du talon, en mm. */
    diameter: number;
    names: string;
    usage: string;
    sizes: TyreSize[];
}

function size(etrto: string, inches: string[] = [], french: string[] = []): TyreSize {
    return { etrto, inches, french };
}

export const TYRE_GROUPS: TyreDiameterGroup[] = [
    {
        diameter: 635,
        names: '700B · 28 x 1 1/2',
        usage: 'Anciens vélos hollandais',
        sizes: [size('40-635', ['28 x 1 1/2'], ['700 x 38B'])],
    },
    {
        diameter: 630,
        names: '27"',
        usage: 'Anciens vélos de route',
        sizes: [
            size('25-630', ['27 x 1']),
            size('28-630', ['27 x 1 1/8']),
            size('32-630', ['27 x 1 1/4']),
        ],
    },
    {
        diameter: 622,
        names: '700C · 28" · 29"',
        usage: 'Route, VTC, ville, VAE, VTT 29"',
        sizes: [
            size('23-622', [], ['700 x 23C']),
            size('25-622', ['28 x 1.00'], ['700 x 25C']),
            size('28-622', ['28 x 1 5/8 x 1 1/8'], ['700 x 28C']),
            size('32-622', ['28 x 1.25', '28 x 1 5/8 x 1 1/4'], ['700 x 32C']),
            size('35-622', ['28 x 1.35'], ['700 x 35C']),
            size('37-622', ['28 x 1.40', '28 x 1 5/8 x 1 3/8'], ['700 x 35C']),
            size('40-622', ['28 x 1.50', '28 x 1 5/8 x 1 1/2'], ['700 x 38C']),
            size('42-622', ['28 x 1.60'], ['700 x 40C']),
            size('47-622', ['28 x 1.75'], ['700 x 45C']),
            size('50-622', ['28 x 2.00', '29 x 2.00'], ['700 x 50C']),
            size('54-622', ['29 x 2.10']),
            size('57-622', ['29 x 2.25']),
            size('60-622', ['29 x 2.35']),
            size('62-622', ['29 x 2.40']),
            size('65-622', ['29 x 2.60']),
        ],
    },
    {
        diameter: 590,
        names: '650A · 26 x 1 3/8',
        usage: 'Anciens vélos de ville français et anglais',
        sizes: [size('37-590', ['26 x 1 3/8'], ['650 x 35A'])],
    },
    {
        diameter: 584,
        names: '650B · 27.5"',
        usage: 'VTT 27.5", VAE, anciens vélos de ville et randonneuses',
        sizes: [
            size('37-584', [], ['650 x 35B']),
            size('40-584', ['26 x 1 1/2'], ['650 x 38B']),
            size('47-584', ['27.5 x 1.75']),
            size('50-584', ['27.5 x 2.00']),
            size('54-584', ['27.5 x 2.10']),
            size('57-584', ['27.5 x 2.25']),
            size('60-584', ['27.5 x 2.35']),
            size('62-584', ['27.5 x 2.40']),
            size('65-584', ['27.5 x 2.60']),
            size('70-584', ['27.5 x 2.80']),
        ],
    },
    {
        diameter: 571,
        names: '650C · 26 x 1 3/4',
        usage: 'Route et triathlon petits cadres, anciens vélos',
        sizes: [
            size('23-571', ['26 x 1'], ['650 x 23C']),
            size('47-571', ['26 x 1 3/4']),
        ],
    },
    {
        diameter: 559,
        names: '26"',
        usage: 'VTT 26", anciens VTC, fatbikes 26"',
        sizes: [
            size('25-559', ['26 x 1.00']),
            size('32-559', ['26 x 1.25']),
            size('35-559', ['26 x 1.35']),
            size('37-559', ['26 x 1.40']),
            size('40-559', ['26 x 1.50']),
            size('42-559', ['26 x 1.60']),
            size('47-559', ['26 x 1.75']),
            size('50-559', ['26 x 1.90', '26 x 1.95', '26 x 2.00']),
            size('54-559', ['26 x 2.10']),
            size('57-559', ['26 x 2.125', '26 x 2.25']),
            size('60-559', ['26 x 2.35']),
            size('62-559', ['26 x 2.40']),
            size('100-559', ['26 x 4.00']),
        ],
    },
    {
        diameter: 541,
        names: '600A',
        usage: "Anciens vélos d'enfant français",
        sizes: [size('37-541', [], ['600 x 35A'])],
    },
    {
        diameter: 540,
        names: '24 x 1 3/8',
        usage: "Fauteuils roulants, anciens vélos d'enfant",
        sizes: [size('37-540', ['24 x 1 3/8'])],
    },
    {
        diameter: 507,
        names: '24"',
        usage: 'Vélos junior, VTT 24"',
        sizes: [
            size('40-507', ['24 x 1.50']),
            size('47-507', ['24 x 1.75']),
            size('50-507', ['24 x 1.90', '24 x 2.00']),
            size('54-507', ['24 x 2.10']),
            size('57-507', ['24 x 2.125']),
        ],
    },
    {
        diameter: 490,
        names: '550A',
        usage: "Anciens vélos d'enfant français",
        sizes: [size('37-490', ['22 x 1 3/8'], ['550 x 35A'])],
    },
    {
        diameter: 451,
        names: '20 x 1 1/8 · 20 x 1 3/8',
        usage: 'Pliants, BMX de course, vélos de route enfant',
        sizes: [
            size('28-451', ['20 x 1 1/8']),
            size('37-451', ['20 x 1 3/8']),
        ],
    },
    {
        diameter: 440,
        names: '500A',
        usage: "Anciens vélos d'enfant français",
        sizes: [size('37-440', [], ['500 x 35A'])],
    },
    {
        diameter: 406,
        names: '20"',
        usage: 'Vélos enfant, BMX, pliants, cargos, fatbikes 20"',
        sizes: [
            size('35-406', ['20 x 1.35']),
            size('40-406', ['20 x 1.50']),
            size('47-406', ['20 x 1.75']),
            size('50-406', ['20 x 1.95', '20 x 2.00']),
            size('54-406', ['20 x 2.10']),
            size('57-406', ['20 x 2.125']),
            size('62-406', ['20 x 2.40']),
            size('100-406', ['20 x 4.00']),
        ],
    },
    {
        diameter: 390,
        names: '450A',
        usage: "Anciens vélos d'enfant français",
        sizes: [size('37-390', ['18 x 1 3/8'], ['450 x 35A'])],
    },
    {
        diameter: 355,
        names: '18"',
        usage: 'Vélos enfant, pliants',
        sizes: [
            size('47-355', ['18 x 1.75']),
            size('50-355', ['18 x 2.00']),
        ],
    },
    {
        diameter: 349,
        names: '16 x 1 3/8',
        usage: 'Pliants (Brompton), anciens vélos enfant',
        sizes: [
            size('35-349', ['16 x 1.35']),
            size('37-349', ['16 x 1 3/8']),
        ],
    },
    {
        diameter: 340,
        names: '400A',
        usage: "Anciens vélos d'enfant français",
        sizes: [size('37-340', ['16 x 1 3/8'], ['400 x 35A'])],
    },
    {
        diameter: 305,
        names: '16"',
        usage: 'Vélos enfant, pliants, remorques',
        sizes: [
            size('40-305', ['16 x 1.50']),
            size('47-305', ['16 x 1.75']),
            size('50-305', ['16 x 2.00']),
            size('57-305', ['16 x 2.125']),
        ],
    },
    {
        diameter: 288,
        names: '350A',
        usage: "Anciens vélos d'enfant français",
        sizes: [size('37-288', ['14 x 1 5/8 x 1 3/8'], ['350 x 35A'])],
    },
    {
        diameter: 254,
        names: '14"',
        usage: 'Vélos enfant',
        sizes: [
            size('47-254', ['14 x 1.75']),
            size('50-254', ['14 x 2.00']),
        ],
    },
    {
        diameter: 203,
        names: '12" · 12 1/2"',
        usage: 'Vélos enfant, draisiennes',
        sizes: [
            size('47-203', ['12 1/2 x 1.75']),
            size('57-203', ['12 1/2 x 2 1/4']),
        ],
    },
];

/** Largeur en pouces (notation décimale) et largeur ETRTO habituellement marquée sur le flanc. */
export const WIDTH_CONVERSIONS: { inches: string; etrto: string }[] = [
    { inches: '1.00', etrto: '25' },
    { inches: '1.25', etrto: '32' },
    { inches: '1.35', etrto: '35' },
    { inches: '1.40', etrto: '37' },
    { inches: '1.50', etrto: '40' },
    { inches: '1.60', etrto: '42' },
    { inches: '1.75', etrto: '47' },
    { inches: '1.90 à 2.00', etrto: '50' },
    { inches: '2.10', etrto: '54' },
    { inches: '2.25', etrto: '57' },
    { inches: '2.35', etrto: '60' },
    { inches: '2.40', etrto: '62' },
    { inches: '2.60', etrto: '65' },
    { inches: '2.80', etrto: '70' },
    { inches: '4.00', etrto: '100' },
];

export interface ValveType {
    name: string;
    otherNames: string;
    rimHole: string;
    inflation: string;
}

export const VALVES: ValveType[] = [
    {
        name: 'Presta (VP)',
        otherNames: 'valve française, SV chez Schwalbe',
        rimHole: '6,5 mm',
        inflation: 'Gonflage à l\'embout Presta, après avoir dévissé la petite molette.',
    },
    {
        name: 'Schrader (VS)',
        otherNames: 'valve auto, AV chez Schwalbe',
        rimHole: '8,5 mm',
        inflation: 'Gonflage à l\'embout auto.',
    },
    {
        name: 'Dunlop (DV)',
        otherNames: 'valve hollandaise ou anglaise',
        rimHole: '8,5 mm',
        inflation: 'Gonflage à l\'embout Presta.',
    },
];

/** Texte comparable : minuscules, sans espaces ni guillemets, virgule en point, × en x. */
export function normalizeSizeText(text: string): string {
    return text
        .toLowerCase()
        .replace(/,/g, '.')
        .replace(/[×*]/g, 'x')
        .replace(/pouces?/g, '')
        .replace(/["″“”]/g, '')
        .replace(/\s+/g, '');
}

/**
 * Garde les diamètres et les tailles qui correspondent à la recherche.
 * Un diamètre trouvé par son nombre ou son appellation (« 622 », « 650B ») est gardé en entier ;
 * sinon, seules les tailles dont l'ETRTO, les pouces ou la notation française contiennent la recherche restent.
 */
export function filterTyreGroups(groups: TyreDiameterGroup[], query: string): TyreDiameterGroup[] {
    const needle = normalizeSizeText(query);

    if (needle === '') {
        return groups;
    }

    return groups.flatMap((group) => {
        if (String(group.diameter).includes(needle) || normalizeSizeText(group.names).includes(needle)) {
            return [group];
        }

        const sizes = group.sizes.filter((tyre) =>
            [tyre.etrto, ...tyre.inches, ...tyre.french].some((label) => normalizeSizeText(label).includes(needle)),
        );

        return sizes.length > 0 ? [{ ...group, sizes }] : [];
    });
}
