// Keyed by category slug (see app/Support/CategoryTree.php).
export const PAYLOAD_CONFIG = {
    'kombi-i-dostavna-vozila':         { label: 'Nosivost',           placeholder: 'npr. 800 kg, 1.5 t' },
    'mali-kamioni':                    { label: 'Nosivost',           placeholder: 'npr. 1.5 t, 3.5 t' },
    'sanducari-i-cerade':              { label: 'Nosivost',           placeholder: 'npr. 5 t, 24 t' },
    'sleperi-i-kamioni-sa-prikolicom': { label: 'Nosivost',           placeholder: 'npr. 24 t, 40 t' },
    'hladnjace':                       { label: 'Nosivost',           placeholder: 'npr. 1.5 t, 22 t' },
    'kiperi':                          { label: 'Nosivost',           placeholder: 'npr. 10 t, 30 t' },
    'cisterne-i-silosi':               { label: 'Zapremina',          placeholder: 'npr. 30.000 l, 60 m³' },
    'opasan-teret-adr':                { label: 'Nosivost',           placeholder: 'npr. 20 t, 24 t' },
    'auto-transporteri':               { label: 'Kapacitet',          placeholder: 'npr. 6 vozila, 8 vozila' },
    'prevoz-stoke':                    { label: 'Kapacitet',          placeholder: 'npr. 20 goveda, 100 svinja' },
    'slep-sluzba-i-pauk-vozila':       { label: 'Maks. masa vozila',  placeholder: 'npr. do 3.5 t, do 7.5 t' },
    'pokretne-radionice-i-ostalo':     { label: 'Nosivost',           placeholder: 'npr. 3.5 t' },
    'bageri-i-mini-bageri':            { label: 'Zapremina kašike',   placeholder: 'npr. 0.1 m³, 1.2 m³' },
    'utovarivaci-buldozeri-i-valjci':  { label: 'Radna težina',       placeholder: 'npr. 8 t, 20 t' },
    'mikseri-za-beton':                { label: 'Zapremina miksera',  placeholder: 'npr. 6 m³, 8 m³' },
    'dizalice':                        { label: 'Nosivost dizalice',  placeholder: 'npr. 8 t, 80 t' },
    'traktori-i-prikolice':            { label: 'Nosivost prikolice', placeholder: 'npr. 5 t, 10 t' },
    'poljoprivredne-cisterne':         { label: 'Zapremina cisterne', placeholder: 'npr. 5.000 l, 10.000 l' },
    'minibus-i-kombi-za-putnike':      { label: 'Broj sedišta',       placeholder: 'npr. 8+1, 22 sedišta' },
    'gradski-i-prigradski-autobusi':   { label: 'Broj mesta',         placeholder: 'npr. 80 mesta, 150 mesta' },
    'turisticki-i-skolski-autobusi':   { label: 'Broj sedišta',       placeholder: 'npr. 50 sedišta, 80 sedišta' },
    'zeleznicki-transport':            { label: 'Nosivost',           placeholder: 'npr. 60 t, 80 t' },
    'vodeni-transport':                { label: 'Nosivost',           placeholder: 'npr. 500 t, 5.000 DWT' },
    'vazdusni-transport':              { label: 'Nosivost',           placeholder: 'npr. 1 t, 60 t' },
};

const DEFAULT_PAYLOAD = { label: 'Nosivost', placeholder: 'npr. 10 tona' };

export function getPayloadConfig(categoryId, categories) {
    if (!categoryId) return DEFAULT_PAYLOAD;
    const id = parseInt(categoryId);
    const found = categories.find(c => c.id === id);
    return (found && PAYLOAD_CONFIG[found.slug]) ? PAYLOAD_CONFIG[found.slug] : DEFAULT_PAYLOAD;
}
