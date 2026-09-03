/**
 * Catalog price range.
 *
 * I due <input type="range"> sono già utilizzabili come li stampa PHP: tastiera e annuncio del
 * valore li dà il browser, e il form funziona senza JavaScript. Qui si aggiunge solo l'<output>
 * sincronizzato e il blocco dell'incrocio fra le maniglie.
 *
 * Il valore della maniglia che si sta muovendo non si tocca mai: a spostarsi è l'altra.
 */

const SELECTORS = {
    fieldset: '.catalog-filters__price',
    min: '#catalog-filter-min-price',
    max: '#catalog-filter-max-price',
    connect: '.price-range__connect',
};

/**
 * Si sostituiscono solo le cifre nel testo già stampato dal server: decimali e separatori
 * continuano a seguire le impostazioni del negozio. Il pattern si ferma alle cifre — prendere
 * anche lo spazio finale incollerebbe l'importo al simbolo di valuta.
 */
function formatPrice(value, template, settings) {
    const amount = Number(value).toFixed(settings.decimals);
    const [whole, decimals] = amount.split('.');
    const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, settings.thousandSeparator);
    const formatted = decimals ? grouped + settings.decimalSeparator + decimals : grouped;
    return template.replace(/\d[\d.,]*/, formatted);
}

export function initCatalogPriceRange() {
    const fieldset = document.querySelector(SELECTORS.fieldset);

    if (!fieldset) {
        return;
    }

    const min = fieldset.querySelector(SELECTORS.min);
    const max = fieldset.querySelector(SELECTORS.max);

    if (!min || !max || min.type !== 'range') {
        return; //Markup diverso da quello atteso: meglio non toccare nulla
    }

    const settings = {
        decimals: parseInt(fieldset.dataset.priceDecimals || '2', 10),
        decimalSeparator: fieldset.dataset.decimalSeparator || ',',
        thousandSeparator: fieldset.dataset.thousandSeparator || '.',
    };

    const sync = (input) => {
        const output = document.getElementById(input.dataset.output || '');
        if (!output) {
            return;
        }
        if (!output.dataset.template) {
            output.dataset.template = output.textContent.trim();
        }
        output.textContent = formatPrice(input.value, output.dataset.template, settings);
    };

    //Porzione di traccia evidenziata fra le due maniglie: è l'unico pezzo del layout che il CSS
    //da solo non può calcolare, perché dipende dai valori correnti
    const connect = fieldset.querySelector(SELECTORS.connect);
    const paintConnect = () => {
        if (!connect) {
            return;
        }
        const from = Number(min.min);
        const span = Number(min.max) - from;
        if (span <= 0) {
            return;
        }
        const start = ((Number(min.value) - from) / span) * 100;
        const end = ((Number(max.value) - from) / span) * 100;
        connect.style.left = `${start}%`;
        connect.style.width = `${Math.max(0, end - start)}%`;
    };

    min.addEventListener('input', () => {
        if (Number(min.value) > Number(max.value)) {
            max.value = min.value;
            sync(max);
        }
        sync(min);
        paintConnect();
    });

    max.addEventListener('input', () => {
        if (Number(max.value) < Number(min.value)) {
            min.value = max.value;
            sync(min);
        }
        sync(max);
        paintConnect();
    });

    sync(min);
    sync(max);
    paintConnect();
}
