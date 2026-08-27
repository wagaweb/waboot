import $ from 'jquery';
import { elementAvailable } from "../utils/utils";

export function initCustomerCareModal() {
    modal('.js-modal-customer-care', '#open-support');
}

export function initSizesModal() {
    modal('.js-modal-sizes', '.sizeguide__toggle');
}

function modal(modalSelector, openerSelector) {
    const $modal  = $(modalSelector);
    const $opener = $(openerSelector);

    if (!elementAvailable($modal)) return;

    $modal.attr({
        'role':        'dialog',
        'aria-modal':  'true',
        'aria-hidden': 'true',
        'inert':       ''
    });

    // The opener markup is content-managed (it can be a <button>, an <a> or a
    // <div> authored in WooCommerce/editorial content), so we normalise it here
    // instead of relying on the template. Anything that is not a native button
    // gets button semantics + keyboard focusability, and every opener receives
    // the correct initial dialog state.
    $opener.each(function () {
        if (this.tagName !== 'BUTTON') {
            if (!this.hasAttribute('role'))     this.setAttribute('role', 'button');
            if (!this.hasAttribute('tabindex')) this.setAttribute('tabindex', '0');
        }
        this.setAttribute('aria-haspopup', 'dialog');
        if (!this.hasAttribute('aria-expanded')) this.setAttribute('aria-expanded', 'false');
    });

    let _isOpen      = false;
    let _trapHandler = null;

    function open() {
        if (_isOpen) return;
        _isOpen = true;
        $modal.addClass('is-open').removeAttr('inert').attr('aria-hidden', 'false');
        $('body').addClass('modal-no-scroll');
        $opener.attr('aria-expanded', 'true');
        trapFocus();
    }

    function close() {
        _isOpen = false;
        $modal.removeClass('is-open').attr({ 'inert': '', 'aria-hidden': 'true' });
        $('body').removeClass('modal-no-scroll');
        $opener.attr('aria-expanded', 'false');
        releaseFocus();
        $opener.trigger('focus');
    }

    function trapFocus() {
        const sel = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

        $modal.find(sel).filter(':visible').first().trigger('focus');

        _trapHandler = function (e) {
            if (e.key === 'Escape') {
                close();
                return;
            }
            if (e.key !== 'Tab') return;

            const $focusable = $modal.find(sel).filter(':visible');
            const $first     = $focusable.first();
            const $last      = $focusable.last();

            if (e.shiftKey) {
                if (document.activeElement === $first[0]) {
                    e.preventDefault();
                    $last.trigger('focus');
                }
            } else {
                if (document.activeElement === $last[0]) {
                    e.preventDefault();
                    $first.trigger('focus');
                }
            }
        };

        document.addEventListener('keydown', _trapHandler);
    }

    function releaseFocus() {
        if (_trapHandler) {
            document.removeEventListener('keydown', _trapHandler);
            _trapHandler = null;
        }
    }

    $opener.on('click', function (e) {
        e.preventDefault();
        open();
    });

    // Keyboard activation for non-button openers (a native <button> already
    // fires a click on Enter/Space, so we skip it to avoid a double trigger).
    $opener.on('keydown', function (e) {
        if (this.tagName === 'BUTTON') return;
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
            e.preventDefault();
            open();
        }
    });

    $modal.on('click', '.modal__close', function () {
        close();
    });

    $modal.on('click', function (e) {
        if (!_isOpen) return;
        if ($(e.target).is(modalSelector)) {
            close();
        }
    });
}
