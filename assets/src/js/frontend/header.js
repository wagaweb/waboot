import $ from 'jquery';

export function initHeader(selector){
    initHeaderHeight();
    initScrollBehavior();
    backOnSubmenu();
    mobileDropdown(selector);
    accessibleSubmenu();
}

function initHeaderHeight() {
    const header = document.querySelector('.header');
    if (!header) return;
    const setHeight = () => {
        document.documentElement.style.setProperty('--header-height', header.offsetHeight + 'px');
        //Con l'header fisso, senza questo ogni salto ad ancora — skip link compreso — atterra
        //coperto. L'altezza dipende dal layout (topbar, navbar, ...) quindi si misura, non si fissa.
        document.documentElement.style.scrollPaddingTop = header.offsetHeight + 'px';
    };
    setHeight();
    new ResizeObserver(setHeight).observe(header);
}

function initScrollBehavior() {
    const body = document.body;
    let lastScroll = 0;

    window.addEventListener('scroll', () => {
        const currentScroll = window.pageYOffset;
        if (currentScroll <= 0) {
            body.classList.remove('scroll-up', 'scroll-down');
            lastScroll = 0;
            return;
        }
        if (currentScroll > lastScroll) {
            body.classList.remove('scroll-up');
            body.classList.add('scroll-down');
        } else if (currentScroll < lastScroll) {
            body.classList.remove('scroll-down');
            body.classList.add('scroll-up');
        }
        lastScroll = currentScroll;
    }, { passive: true });
}

function backOnSubmenu() {
    const i18n       = window.wabootI18n || {};
    const backLabel  = i18n.backLevel   || 'Torna al livello precedente';
    const openSuffix = i18n.openSubmenu || 'apri sottomenu';

    $('.navigation-mobile .sub-menu').prepend(
        '<button type="button" class="backlevel__icon" aria-label="' + backLabel + '">' +
        '<i class="far fa-angle-left" aria-hidden="true"></i>' +
        '</button>'
    );
    $('.navigation-mobile .menu-item-has-children').each(function () {
        const $li       = $(this);
        const labelText = $li.children('a').clone().children().remove().end().text().trim();
        $li.append(
            $('<button>', {
                type:            'button',
                class:           'sublevel__icon',
                'aria-label':    labelText + ': ' + openSuffix,
                'aria-expanded': 'false'
            }).html('<i class="far fa-angle-right" aria-hidden="true"></i>')
        );
    });

    $('.navigation-mobile .sub-menu').find('a, button').attr('tabindex', '-1');
}

function mobileDropdown(el) {
    const $nav = $('.navigation-mobile');
    if (!$nav.length) return;

    function lockSubmenu($submenu) {
        $submenu.find('a, button').attr('tabindex', '-1');
    }

    function unlockSubmenu($submenu) {
        $submenu.children('.backlevel__icon').attr('tabindex', '0');
        $submenu.children('li').children('a, .sublevel__icon').attr('tabindex', '0');
        $submenu.children('li').children('.sub-menu').find('a, button').attr('tabindex', '-1');
    }

    $nav.on('click', '.sublevel__icon', function (e) {
        e.stopPropagation();
        const $btn     = $(this);
        const $li      = $btn.closest(el);
        const $submenu = $li.children('.sub-menu');
        $submenu.addClass('is-open');
        unlockSubmenu($submenu);
        $btn.attr('aria-expanded', 'true');
        $li.siblings('li').addClass('is-sibling-hidden');
        $submenu.children('.backlevel__icon').trigger('focus');
    });

    $nav.on('click', '.backlevel__icon', function (e) {
        e.stopPropagation();
        const $submenu = $(this).closest('.sub-menu');
        const $li      = $submenu.closest(el);
        $submenu.removeClass('is-open');
        lockSubmenu($submenu);
        $li.children('.sublevel__icon').attr('aria-expanded', 'false');
        $li.siblings('li').removeClass('is-sibling-hidden');
        $li.children('.sublevel__icon').trigger('focus');
    });

    $nav.on('click', '[data-slidein-close]', function () {
        $nav.find('.sub-menu').removeClass('is-open').each(function () {
            $(this).find('a, button').attr('tabindex', '-1');
        });
        $nav.find('.sublevel__icon').attr('aria-expanded', 'false');
        $nav.find('li').removeClass('is-sibling-hidden');
    });
}

function accessibleSubmenu() {
    const $nav = $('.header__navigation');
    if (!$nav.length) return;

    const i18n       = window.wabootI18n || {};
    const openSuffix = i18n.openSubmenu || 'apri sottomenu';

    $nav.find('.menu-item-has-children').each(function () {
        const $li       = $(this);
        const $a        = $li.children('a');
        const isNested  = $li.parents('.sub-menu').length > 0;
        const labelText = $a.clone().children().remove().end().text().trim();
        const iconClass = isNested ? 'fa-angle-right' : 'fa-angle-down';

        $a.removeAttr('role aria-expanded aria-haspopup tabindex');

        const $btn = $('<button>', {
            type:           'button',
            class:          'submenu-toggle',
            'aria-expanded': 'false',
            'aria-label':   labelText + ': ' + openSuffix
        }).html(`<i class="far ${iconClass}" aria-hidden="true"></i>`);

        $a.after($btn);

        $li.children('.sub-menu').find('a, .submenu-toggle').attr('tabindex', '-1');
    });

    function openSubmenu($btn) {
        const $li = $btn.parent();
        $li.addClass('is-hovered');
        $btn.attr('aria-expanded', 'true');
        $li.children('.sub-menu').children('li').find('> a, > .submenu-toggle').attr('tabindex', '0');
    }

    function closeSubmenu($btn, returnFocus) {
        const $li = $btn.parent();
        $li.removeClass('is-hovered');
        $btn.attr('aria-expanded', 'false');
        $li.find('.submenu-toggle').attr('aria-expanded', 'false');
        $li.find('.menu-item-has-children').removeClass('is-hovered');
        $li.children('.sub-menu').find('a, .submenu-toggle').attr('tabindex', '-1');
        if (returnFocus) $btn.trigger('focus');
    }

    $nav.on('click', '.submenu-toggle', function (e) {
        e.stopPropagation();
        const $btn   = $(this);
        const isOpen = $btn.attr('aria-expanded') === 'true';

        $btn.parent().siblings('.menu-item-has-children')
            .find('> .submenu-toggle[aria-expanded="true"]')
            .each(function () { closeSubmenu($(this)); });

        isOpen ? closeSubmenu($btn) : openSubmenu($btn);
    });

    $nav.on('keydown', '.submenu-toggle, .sub-menu a', function (e) {
        if (e.key !== 'Escape') return;
        e.preventDefault();
        e.stopPropagation();
        const $btn = $(this).closest('.menu-item-has-children').children('.submenu-toggle');
        closeSubmenu($btn, true);
    });

    $nav.find('.menu-item-has-children').on('focusout', function () {
        const $li  = $(this);
        const $btn = $li.children('.submenu-toggle');
        setTimeout(function () {
            if (!$li[0].contains(document.activeElement)) {
                closeSubmenu($btn);
            }
        }, 0);
    });

    $nav.find('.menu-item-has-children')
        .on('mouseenter', function () {
            $(this).addClass('is-hovered');
        })
        .on('mouseleave', function () {
            const $li  = $(this);
            const $btn = $li.children('.submenu-toggle');
            $li.removeClass('is-hovered');
            if ($btn.length) closeSubmenu($btn);
        });
}