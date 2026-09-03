import $ from 'jquery';

/**
 * Tiene allineati i radio degli attributi e le select di WooCommerce.
 *
 * Il valore ufficiale resta nella select: add-to-cart-variation.js interroga quella. Serve anche
 * la direzione select -> radio, perché WooCommerce riscrive le option disponibili a ogni
 * ricalcolo e i radio da disabilitare vanno aggiornati di conseguenza.
 */

const GROUP = '.variation-choices';

function syncFromSelect(group, select) {
    const disponibili = [...select.options].filter((o) => o.value !== '').map((o) => o.value);

    group.querySelectorAll('input[type="radio"]').forEach((radio) => {
        const utilizzabile = disponibili.includes(radio.value);
        radio.disabled = !utilizzabile;
        radio.closest('.variation-choice').classList.toggle('is-unavailable', !utilizzabile);
        if (radio.checked && !utilizzabile) {
            radio.checked = false;
        }
        if (utilizzabile && radio.value === select.value) {
            radio.checked = true;
        }
    });

    if (select.value === '') {
        group.querySelectorAll('input[type="radio"]:checked').forEach((r) => { r.checked = false; });
    }
}

export function alterAttributesView() {
    const groups = [...document.querySelectorAll(GROUP)];

    if (groups.length === 0) {
        return;
    }

    groups.forEach((group) => {
        const select = document.getElementById(group.dataset.select);
        if (!select) {
            return;
        }

        group.addEventListener('change', (e) => {
            if (!e.target.matches('input[type="radio"]')) {
                return;
            }
            select.value = e.target.value;
            $(select).trigger('change');
        });

        //Ricliccare la scelta attiva la annulla: serve perché il tema toglie il pulsante "Svuota"
        group.addEventListener('click', (e) => {
            const radio = e.target.closest('input[type="radio"]');
            if (!radio || !radio.checked || select.value !== radio.value) {
                return;
            }
            e.preventDefault();
            radio.checked = false;
            select.value = '';
            $(select).trigger('change');
        });

        $(select).on('change', () => syncFromSelect(group, select));
        syncFromSelect(group, select);
    });

    //WooCommerce riscrive le option a ogni ricalcolo: è il momento in cui i radio vanno riallineati
    $('.variations_form').on('woocommerce_update_variation_values reset_data', () => {
        groups.forEach((group) => {
            const select = document.getElementById(group.dataset.select);
            if (select) {
                syncFromSelect(group, select);
            }
        });
    });
}
