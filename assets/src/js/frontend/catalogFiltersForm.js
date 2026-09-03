/**
 * Catalog filters: ripulisce la query string prodotta dal form.
 *
 * Gli slider ai propri estremi non mandano nulla, i gruppi di caselle diventano un solo parametro
 * con i valori separati da virgola (la forma che WooCommerce usa già), i query_type_* restano
 * solo se il loro attributo ha qualcosa di scelto. Serve a non moltiplicare gli URL che mostrano
 * la stessa pagina. Senza JavaScript non cambia niente: il server interpreta bene anche il resto.
 */

const SELECTORS = {
    form: '.catalog-filters__form',
    priceInputs: 'input[type="range"][name="min_price"], input[type="range"][name="max_price"]',
    groupBoxes: 'input[type="checkbox"][name$="[]"]',
    queryTypes: 'input[name^="query_type_"]',
};

export function initCatalogFiltersForm() {
    const form = document.querySelector(SELECTORS.form);

    if (!form) {
        return;
    }

    form.addEventListener('submit', () => {
        //Il campo si toglie dall'invio rimuovendo il name, non con disabled: disabled si vedrebbe
        //(slider e caselle grigi nell'istante prima che la pagina cambi)
        const undo = [];

        const drop = (input) => {
            const name = input.name;
            input.removeAttribute('name');
            undo.push(() => input.setAttribute('name', name));
        };

        form.querySelectorAll(SELECTORS.priceInputs).forEach((input) => {
            const bound = input.name === 'min_price' ? input.min : input.max;
            if (String(input.value) === String(bound)) {
                drop(input);
            }
        });

        const chosen = new Map();

        form.querySelectorAll(SELECTORS.groupBoxes).forEach((box) => {
            const key = box.name.slice(0, -2); //via le parentesi finali: filter_color[] -> filter_color
            if (!chosen.has(key)) {
                chosen.set(key, []);
            }
            if (box.checked) {
                chosen.get(key).push(box.value);
            }
            drop(box);
        });

        chosen.forEach((values, key) => {
            if (values.length === 0) {
                return;
            }
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = key;
            hidden.value = values.join(',');
            form.appendChild(hidden);
            undo.push(() => hidden.remove());
        });

        form.querySelectorAll(SELECTORS.queryTypes).forEach((input) => {
            const attribute = input.name.slice('query_type_'.length);
            const values = chosen.get(`filter_${attribute}`);
            if (!values || values.length === 0) {
                drop(input);
            }
        });

        //Serve per il ritorno "indietro" del browser: la pagina viene ripresa com'era stata
        //lasciata, e senza questo si ritroverebbe un form a cui manca metà dei name
        window.setTimeout(() => undo.forEach((restore) => restore()), 0);
    });
}
