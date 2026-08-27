import $ from 'jquery';

export default class {

    constructor() {
        this.$el          = $('[data-minicart]');
        this.$toggler     = $('.minicart-toggle');
        this._isOpen      = false;
        this._trapHandler = null;

        this.$el.attr('inert', '').attr('aria-hidden', 'true');

        this.initToggle();
        this.initClose();
        this.initOutsideClick();
        this.initEscape();
        this.getCartItems();
        this.handleProductDelete();

        const addedProduct = this.getParameterByName('addedProduct');
        if (addedProduct) {
            this.open();
        }

        $(document).on('click', '.ajax_add_to_cart', (e) => {
            e.stopPropagation();
            this.open();
        });
    }

    open() {
        if (this._isOpen) return;
        this._isOpen = true;
        this.$el.addClass('show').removeAttr('inert').attr('aria-hidden', 'false');
        $('body').addClass('minicart-no-scroll');
        this.showOverlay();
        this.$toggler.attr('aria-expanded', 'true');
        this.trapFocus();
    }

    close() {
        if (!this._isOpen) return;
        this._isOpen = false;
        this.$el.removeClass('show').attr('inert', '').attr('aria-hidden', 'true');
        $('body').removeClass('minicart-no-scroll');
        this.hideOverlay();
        this.releaseFocus();
        this.$toggler.attr('aria-expanded', 'false');
        this.$toggler.trigger('focus');
    }

    initToggle() {
        this.$toggler.on('click', () => {
            this._isOpen ? this.close() : this.open();
        });

        $(document).on('open-minicart', () => {
            this.open();
        });
    }

    initClose() {
        this.$el.on('click', '[data-minicart-close]', () => {
            this.close();
        });
    }

    initOutsideClick() {
        $(document).on('click', (e) => {
            if (!this._isOpen) return;
            if (this.$el[0] && this.$el[0].contains(e.target)) return;
            if (this.$toggler[0] && this.$toggler[0].contains(e.target)) return;
            this.close();
        });
    }

    initEscape() {
        $(document).on('keydown', (e) => {
            if (this._isOpen && e.key === 'Escape') {
                this.close();
            }
        });
    }

    trapFocus() {
        const sel = 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';
        const $focusable = this.$el.find(sel).filter(':visible');
        $focusable.first().trigger('focus');

        this._trapHandler = (e) => {
            if (e.key !== 'Tab') return;
            const $focusable = this.$el.find(sel).filter(':visible');
            const $first = $focusable.first();
            const $last  = $focusable.last();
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

        document.addEventListener('keydown', this._trapHandler);
    }

    releaseFocus() {
        if (this._trapHandler) {
            document.removeEventListener('keydown', this._trapHandler);
            this._trapHandler = null;
        }
    }

    showOverlay() {
        let $overlay = $('[data-minicart-overlay]');
        if (!$overlay[0]) {
            $overlay = $('<div data-minicart-overlay class="minicart-overlay"/>');
            $('body').append($overlay);
        }
        $overlay.stop(true).fadeIn('fast');
    }

    hideOverlay() {
        $('[data-minicart-overlay]').stop(true).fadeOut('fast');
    }

    getParameterByName(name, url) {
        if (!url) url = window.location.href;
        name = name.replace(/[\[\]]/g, '\\$&');
        const regex = new RegExp('[?&]' + name + '(=([^&#]*)|&|#|$)');
        const results = regex.exec(url);
        if (!results) return null;
        if (!results[2]) return '';
        return decodeURIComponent(results[2].replace(/\+/g, ' '));
    }

    getCartItems() {
        let count = 0;
        const $miniCartContainer = $('.woocommerce-mini-cart');
        if ($miniCartContainer.length) {
            $('[data-cart-item-quantity]', $miniCartContainer).each(function () {
                count += parseInt($(this).attr('data-cart-item-quantity'));
            });
            if (count > 0) {
                document.querySelectorAll('[data-cart-items]').forEach((el) => {
                    el.classList.add('show');
                    el.textContent = count;
                });
            }
        }
    }

    handleProductDelete() {
        $(document).on('click', '.mini_cart_item .remove_from_cart_button', function () {
            const $counterWrap = $('[data-cart-items]');
            const deleted = parseInt(
                $(this).parents('li.mini_cart_item')
                       .find('[data-cart-item-quantity]')
                       .attr('data-cart-item-quantity')
            );
            if (deleted > 0) {
                const next = parseInt($counterWrap.text()) - deleted;
                if (next > 0) {
                    $counterWrap.text(next);
                } else {
                    $counterWrap.text(0).hide();
                }
            }
        });
    }

}
