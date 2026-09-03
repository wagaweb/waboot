import $ from 'jquery';

export function enableProductGallery() {
    productCarousel('.product-images__carousel', {
        dotsContainer: '.product-images__dots',
    });
}

function productCarousel(selector, args) {
    const $carousel      = $(selector);
    if (!$carousel.length) return;

    const $dotsContainer = $(args.dotsContainer);
    const $dotItems      = $dotsContainer.find('.product-images__dot');
    const i18n           = window.wabootI18n || {};
    const prevLabel      = i18n.prevSlide || 'Diapositiva precedente';
    const nextLabel      = i18n.nextSlide  || 'Diapositiva successiva';

    const prevArrow = `<button type="button" class="slick-prev" aria-label="${prevLabel}"><svg width="20px" viewBox="0 0 50 94.1" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="m49.1 93.1c1.2-1.3 1.3-3.3 0-4.5-1.4-1.5-2.9-2.9-4.4-4.4-3.5-3.5-6.9-7-10.4-10.4-4.2-4.2-8.4-8.5-12.6-12.7l-10.9-10.9c-1-1-2.1-2.1-3.1-3.2l2.1-2.1c3.5-3.5 6.9-7 10.4-10.4 4.2-4.2 8.4-8.5 12.6-12.7l10.9-10.9c1.8-1.8 3.6-3.5 5.3-5.3l0.1-0.1c1.2-1.2 1.3-3.4 0-4.5-1.3-1.2-3.2-1.3-4.5 0-1.4 1.5-2.9 2.9-4.4 4.4-3.5 3.5-6.9 7-10.4 10.4-4.2 4.2-8.4 8.5-12.6 12.7l-10.9 10.9c-1.8 1.8-3.6 3.5-5.3 5.3l-0.1 0.1c-1.2 1.2-1.2 3.3 0 4.5 1.4 1.5 2.9 2.9 4.4 4.4 3.5 3.5 6.9 7 10.4 10.4 4.2 4.2 8.4 8.5 12.6 12.7l10.9 10.9c1.8 1.8 3.5 3.6 5.3 5.3l0.1 0.1c1.2 1.2 3.3 1.3 4.5 0z"/></svg></button>`;
    const nextArrow = `<button type="button" class="slick-next" aria-label="${nextLabel}"><svg width="20px" viewBox="0 0 50 94.1" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="m0.9 0.9c-1.2 1.3-1.3 3.3 0 4.5 1.4 1.5 2.9 2.9 4.4 4.4 3.5 3.5 6.9 7 10.4 10.4 4.2 4.2 8.4 8.5 12.6 12.7l10.9 10.9c1 1 2.1 2.1 3.1 3.2l-2.1 2.1c-3.5 3.5-6.9 7-10.4 10.4-4.2 4.2-8.4 8.5-12.6 12.7l-10.9 10.9c-1.8 1.9-3.6 3.6-5.3 5.5l-0.1 0.1c-1.2 1.2-1.3 3.4 0 4.5 1.3 1.2 3.2 1.3 4.5 0 1.4-1.5 2.9-2.9 4.4-4.4 3.5-3.5 6.9-7 10.4-10.4 4.2-4.2 8.4-8.5 12.6-12.7l10.9-10.9c1.8-1.8 3.6-3.5 5.3-5.3l0.1-0.1c1.2-1.2 1.2-3.3 0-4.5-1.4-1.5-2.9-2.9-4.4-4.4-3.5-3.5-6.9-7-10.4-10.4-4.2-4.2-8.4-8.5-12.6-12.7l-10.9-10.9c-1.8-1.9-3.5-3.8-5.3-5.5l-0.1-0.1c-1.2-1.2-3.3-1.3-4.5 0z"/></svg></button>`;

    $carousel.slick({
        slidesToShow:   1,
        slidesToScroll: 1,
        infinite:       false,
        dots:           false,
        arrows:         true,
        prevArrow,
        nextArrow,
        responsive: [
            {
                // below 992px the sidebar is hidden — enable built-in slick dots instead
                breakpoint: 992,
                settings: {
                    arrows: true,
                    dots:   true,
                    customPaging: function (slider, i) {
                        const i18n    = window.wabootI18n || {};
                        const slideOf = i18n.slideOf || 'Diapositiva %1$s di %2$s';
                        const label   = slideOf.replace('%1$s', i + 1).replace('%2$s', slider.slideCount);
                        return $('<button type="button">').attr('aria-label', label);
                    },
                }
            }
        ]
    });

    /*
      Slick marca le frecce inutilizzabili con aria-disabled e una classe, ma non con l'attributo
      disabled: restano nell'ordine di tabulazione. Qui lo stato passa sull'attributo vero.
    */
    const sincronizzaFrecce = () => {
        $carousel.find('.slick-arrow').each(function () {
            this.disabled = this.getAttribute('aria-disabled') === 'true';
        });
    };

    $carousel.on('init reInit afterChange setPosition', sincronizzaFrecce);
    sincronizzaFrecce();

    $carousel.on('afterChange', function (e, slick, currentSlide) {
        $dotItems.removeClass('active').attr('aria-current', 'false');
        $dotsContainer.find(`[data-index="${currentSlide}"]`)
            .addClass('active')
            .attr('aria-current', 'true');
    });

    $dotItems.on('click', function (e) {
        const $this = $(this);
        $dotItems.removeClass('active').attr('aria-current', 'false');
        $this.addClass('active').attr('aria-current', 'true');
        $carousel.slick('slickGoTo', parseInt($this.data('index'), 10));
    });

    // Initialise venobox AFTER Slick has set up the DOM.
    // Binding it earlier (document.ready in main.js) loses the handlers
    // because Slick moves slide elements into its own .slick-slide wrappers.
    if (typeof $.fn.venobox === 'function') {
        $carousel.find('a.venobox').venobox({
            numeratio: true,
            infinigall: true,
        });
    }

    initLightboxKeyboard($carousel);
}

/**
 * Keyboard accessibility for the venobox lightbox:
 * - Arrow keys navigate between gallery images
 * - Escape closes the lightbox
 * - Focus moves to the close button on open
 * - Focus returns to the triggering link on close
 *
 * Uses MutationObserver on <body> to detect when venobox appends / removes
 * the .vbox-overlay element (standard venobox behaviour).
 */
function initLightboxKeyboard($carousel) {
    let $trigger = null;

    // Remember which link opened the lightbox so we can restore focus on close
    $carousel.on('click', 'a.venobox', function () {
        $trigger = $(this);
    });

    // Arrow / Escape navigation while the overlay is in the DOM
    $(document).on('keydown.productGallery', function (e) {
        const overlay = document.querySelector('.vbox-overlay');
        if (!overlay) return;

        switch (e.key) {
            case 'Escape': {
                e.preventDefault();
                const closeBtn = overlay.querySelector('.vbox-close');
                if (closeBtn) closeBtn.click();
                break;
            }
            case 'ArrowRight':
            case 'ArrowDown': {
                e.preventDefault();
                const nextBtn = overlay.querySelector('.vbox-next');
                if (nextBtn) nextBtn.click();
                break;
            }
            case 'ArrowLeft':
            case 'ArrowUp': {
                e.preventDefault();
                const prevBtn = overlay.querySelector('.vbox-prev');
                if (prevBtn) prevBtn.click();
                break;
            }
        }
    });

    // Watch for venobox appending / removing the overlay from <body>
    new MutationObserver(function (mutations) {
        for (const m of mutations) {
            for (const node of m.addedNodes) {
                if (node.nodeType === 1 && node.classList.contains('vbox-overlay')) {
                    // Overlay opened — move focus to close button
                    setTimeout(() => {
                        const closeBtn = node.querySelector('.vbox-close');
                        if (closeBtn) closeBtn.focus();
                    }, 50);
                }
            }
            for (const node of m.removedNodes) {
                if (node.nodeType === 1 && node.classList.contains('vbox-overlay')) {
                    // Overlay closed — return focus to the link that opened it
                    if ($trigger) {
                        $trigger.focus();
                        $trigger = null;
                    }
                }
            }
        }
    }).observe(document.body, { childList: true });
}
