/**
 * Catalog filters: cassetto laterale sotto $large.
 *
 * PHP stampa il pannello nel flusso, più il comando e il pulsante di chiusura come `hidden`
 * (woocommerce-filters.php): li scopre questo modulo, così senza JavaScript il pannello resta
 * aperto e utilizzabile dov'è.
 *
 * Il breakpoint sta solo nel foglio di stile, mai qui: "modalità cassetto" vuol dire "il comando
 * è visibile", domanda che si gira al CSS. I 992px restano scritti in _catalog-filters.scss.
 */

const SELECTORS = {
    panel: '.catalog-filters',
    toggle: '.catalog-filters__toggle',
    close: '[data-catalog-filters-close]',
    overlay: '.catalog-filters__overlay',
};

//summary is focusable and opens the groups: leaving it out would let Tab escape the drawer
const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]),'
    + ' textarea:not([disabled]), summary, [tabindex]:not([tabindex="-1"])';

const BODY_NO_SCROLL = 'catalog-filters-no-scroll';
const BODY_ENHANCED = 'catalog-filters-js';

export function initCatalogFiltersDrawer() {
    const panel = document.querySelector(SELECTORS.panel);
    const toggle = document.querySelector(SELECTORS.toggle);

    if (!panel || !toggle) {
        return;
    }

    const overlay = document.querySelector(SELECTORS.overlay);
    let isOpen = false;
    let trapHandler = null;

    document.body.classList.add(BODY_ENHANCED);
    toggle.hidden = false;
    document.querySelectorAll(SELECTORS.close).forEach((el) => {
        if (el !== overlay) {
            el.hidden = false;
        }
    });

    //Il CSS decide se siamo in modalità cassetto: se il comando non è visibile, non lo siamo
    const isDrawer = () => window.getComputedStyle(toggle).display !== 'none';

    function focusables() {
        return Array.from(panel.querySelectorAll(FOCUSABLE)).filter((el) => el.offsetParent !== null);
    }

    function trapFocus() {
        trapHandler = (e) => {
            if (e.key === 'Escape') {
                close();
                return;
            }
            if (e.key !== 'Tab') {
                return;
            }

            const items = focusables();
            if (items.length === 0) {
                return;
            }
            const first = items[0];
            const last = items[items.length - 1];

            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        };
        document.addEventListener('keydown', trapHandler);
    }

    function releaseFocus() {
        if (trapHandler) {
            document.removeEventListener('keydown', trapHandler);
            trapHandler = null;
        }
    }

    function open() {
        if (isOpen || !isDrawer()) {
            return;
        }
        isOpen = true;
        panel.classList.add('is-open');
        panel.removeAttribute('inert');
        panel.setAttribute('aria-hidden', 'false');
        toggle.setAttribute('aria-expanded', 'true');
        document.body.classList.add(BODY_NO_SCROLL);
        if (overlay) {
            overlay.hidden = false;
        }
        trapFocus();

        const closeButton = panel.querySelector(SELECTORS.close);
        (closeButton || focusables()[0] || panel).focus();
    }

    function close({ restoreFocus = true } = {}) {
        if (!isOpen) {
            return;
        }
        isOpen = false;
        panel.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        document.body.classList.remove(BODY_NO_SCROLL);
        if (overlay) {
            overlay.hidden = true;
        }
        releaseFocus();
        applyDrawerState();
        if (restoreFocus) {
            toggle.focus();
        }
    }

    /**
     * A chiuso, in modalità cassetto, il pannello esce da tab e dagli screen reader: è fuori
     * schermo, e contenuto fuori schermo ancora raggiungibile è il difetto classico.
     */
    function applyDrawerState() {
        if (isDrawer()) {
            panel.setAttribute('role', 'dialog');
            panel.setAttribute('aria-modal', 'true');
            if (!isOpen) {
                panel.setAttribute('inert', '');
                panel.setAttribute('aria-hidden', 'true');
            }
            return;
        }
        panel.removeAttribute('role');
        panel.removeAttribute('aria-modal');
        panel.removeAttribute('inert');
        panel.removeAttribute('aria-hidden');
    }

    toggle.addEventListener('click', () => {
        isOpen ? close() : open();
    });

    document.querySelectorAll(SELECTORS.close).forEach((el) => {
        el.addEventListener('click', () => close());
    });

    //Allargando la finestra col cassetto aperto si finirebbe con lo scroll bloccato e la trappola
    //del focus attiva su una barra laterale che ormai è parte della pagina
    window.addEventListener('resize', () => {
        if (isOpen && !isDrawer()) {
            close({ restoreFocus: false });
            return;
        }
        applyDrawerState();
    });

    applyDrawerState();
}
