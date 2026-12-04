import $ from 'jquery';

const FOCUSABLE = [
    'a[href]',
    'button:not([disabled])',
    'input:not([type="hidden"]):not([disabled])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

const reachable = (i, el) => el.tabIndex >= 0 && !el.closest('[inert]');

export class Slidein {
    constructor(element, { toggler = '#slidein-toggle' } = {}) {
        this.$el = $(element);
        this.$toggler = $(toggler);
        this.isOpen = false;
        this.onKeydown = null;
        this.$inertPage = $();

        this.$el.attr({ inert: '', 'aria-hidden': 'true' });

        this.$toggler.on('click', () => (this.isOpen ? this.close() : this.open()));

        this.$el.on('click', '[data-slidein-close]', () => this.close());

        $(document).on('click', ({ target }) => {
            if (!this.isOpen) return;
            if (this.$el[0].contains(target)) return;
            if (this.$toggler[0] && this.$toggler[0].contains(target)) return;
            this.close(false);
        });
    }

    open() {
        this.isOpen = true;
        this.$el.addClass('show').removeAttr('inert').attr('aria-hidden', 'false');
        // Closed panels are already inert: only what was live gets restored on close.
        this.$inertPage = $('body')
            .children()
            .not(this.$el)
            .not('[data-slidein-overlay], script, style, [inert]')
            .attr('inert', '');
        $('body').addClass('slidein-no-scroll');
        this.$toggler.attr('aria-expanded', 'true');
        Slidein.overlay().addClass('is-visible');
        this.trapFocus();
    }

    close(returnFocus = true) {
        this.isOpen = false;
        this.$el.removeClass('show').attr({ inert: '', 'aria-hidden': 'true' });
        this.$inertPage.removeAttr('inert');
        this.$inertPage = $();
        $('body').removeClass('slidein-no-scroll');
        this.$toggler.attr('aria-expanded', 'false');
        Slidein.overlay().removeClass('is-visible');
        this.releaseFocus(returnFocus);
    }

    trapFocus() {
        const $wanted = this.$el.find('[data-slidein-focus]').filter(':visible');
        const $start = $wanted.length ? $wanted : this.$el.find(FOCUSABLE).filter(':visible').filter(reachable);
        $start.first().trigger('focus');

        this.onKeydown = (e) => {
            if (e.key === 'Escape') {
                if (!this.closeOpenSubmenu()) this.close();
                return;
            }
            if (e.key !== 'Tab') return;

            const $openSub = this.$el.find('.sub-menu.is-open');
            const $context = $openSub.length ? $openSub.last() : this.$el;
            const $items = $context.find(FOCUSABLE).filter(':visible').filter(reachable);
            if (!$items.length) return;

            const first = $items.first()[0];
            const last = $items.last()[0];

            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                $items.last().trigger('focus');
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                $items.first().trigger('focus');
            }
        };

        document.addEventListener('keydown', this.onKeydown);
    }

    releaseFocus(returnFocus) {
        if (this.onKeydown) {
            document.removeEventListener('keydown', this.onKeydown);
            this.onKeydown = null;
        }
        if (returnFocus) this.$toggler.trigger('focus');
    }

    closeOpenSubmenu() {
        const $sub = this.$el.find('.sub-menu.is-open').last();
        if (!$sub.length) return false;

        const $item = $sub.closest('.menu-item-has-children');
        $sub.removeClass('is-open').attr('inert', '');
        $item.children('.sublevel__icon').attr('aria-expanded', 'false');
        $item.siblings('li').removeClass('is-sibling-hidden');
        $item.children('.sublevel__icon').trigger('focus');

        return true;
    }

    static overlay() {
        let $overlay = $('[data-slidein-overlay]');
        if (!$overlay.length) {
            $overlay = $('<div data-slidein-overlay class="slidein-overlay"/>').appendTo('body');
        }
        return $overlay;
    }
}

$.fn.slidein = function slidein(options) {
    return this.each(function initOne() {
        if (!$.data(this, 'slidein')) $.data(this, 'slidein', new Slidein(this, options));
    });
};
