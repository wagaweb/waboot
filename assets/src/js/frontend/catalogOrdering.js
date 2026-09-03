/**
 * Catalog ordering.
 *
 * WooCommerce invia il form appena la select emette `change`: è un cambio di contesto causato da
 * un input (WCAG 3.2.2), e chi scorre le opzioni da tastiera ricarica la pagina al primo
 * spostamento. Il template del tema stampa un pulsante di invio, quindi l'auto-submit va fermato.
 *
 * Il loro handler è delegato dal form: si intercetta il change in fase di *cattura*, mentre è
 * ancora sulla select, e se ne ferma la propagazione. Più robusto che sganciarlo, che dipenderebbe
 * dall'ordine di esecuzione degli script.
 */
export function initCatalogOrdering() {
    const forms = document.querySelectorAll('.woocommerce-ordering');

    forms.forEach((form) => {
        const select = form.querySelector('select.orderby');
        const submit = form.querySelector('.woocommerce-ordering__submit');

        if (!select || !submit) {
            return; //Senza pulsante l'auto-submit resta l'unico modo per ordinare: non lo togliamo
        }

        select.addEventListener('change', (event) => {
            event.stopPropagation();
        }, true);
    });
}
