/**
 * Quantity stepper.
 *
 * PHP stampa i due pulsanti nascosti (woocommerce/global/quantity-input.php) e li scopre questo
 * modulo: senza JavaScript non restano in pagina due comandi inerti.
 *
 * Il campo resta la fonte del valore: i pulsanti scrivono lì ed emettono 'change'. Premendoli il
 * focus resta sul pulsante, quindi il nuovo valore lo annuncia una regione live.
 */

const SELECTORS = {
    wrapper: '.quantity',
    input: 'input.qty',
    step: '.quantity__step',
};

function leggi(input, attributo, fallback) {
    const valore = parseFloat(input.getAttribute(attributo));
    return Number.isNaN(valore) ? fallback : valore;
}

function aggiorna(wrapper, input, annuncio) {
    const min = leggi(input, 'min', 1);
    const max = leggi(input, 'max', Infinity);
    const valore = parseFloat(input.value) || min;

    wrapper.querySelectorAll(SELECTORS.step).forEach((button) => {
        const passo = parseFloat(button.dataset.quantityStep);
        button.disabled = passo < 0 ? valore <= min : valore >= max;
    });

    if (annuncio) {
        annuncio.textContent = `${input.value}`;
    }
}

export function initQuantitySteppers() {
    document.querySelectorAll(SELECTORS.wrapper).forEach((wrapper) => {
        const input = wrapper.querySelector(SELECTORS.input);
        const steps = [...wrapper.querySelectorAll(SELECTORS.step)];

        if (!input || steps.length === 0 || wrapper.dataset.quantityReady === 'true') {
            return;
        }
        wrapper.dataset.quantityReady = 'true';

        steps.forEach((button) => { button.hidden = false; });

        const annuncio = document.createElement('span');
        annuncio.className = 'screen-reader-text';
        annuncio.setAttribute('aria-live', 'polite');
        wrapper.appendChild(annuncio);

        steps.forEach((button) => {
            button.addEventListener('click', () => {
                const passo = parseFloat(button.dataset.quantityStep) * (leggi(input, 'step', 1) || 1);
                const min = leggi(input, 'min', 1);
                const max = leggi(input, 'max', Infinity);
                const nuovo = Math.min(max, Math.max(min, (parseFloat(input.value) || min) + passo));

                if (nuovo === parseFloat(input.value)) {
                    return;
                }
                input.value = nuovo;
                input.dispatchEvent(new Event('change', { bubbles: true }));
                aggiorna(wrapper, input, annuncio);
            });
        });

        //Anche scrivendo a mano i limiti vanno rispettati
        input.addEventListener('change', () => aggiorna(wrapper, input, null));

        aggiorna(wrapper, input, null);
    });
}
