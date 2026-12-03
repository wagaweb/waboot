import $ from 'jquery';

const i18n = () => window.wabootI18n || {};

const ownText = ($link) => $link.clone().children().remove().end().text().trim();

export function initHeader(childSelector) {
    initHeaderHeight();
    initScrollBehavior();
    initMobileMenu(childSelector);
    initDesktopSubmenu();
}

function initHeaderHeight() {
    const header = document.querySelector('.header');
    if (!header) return;

    const setHeight = () => {
        const height = `${header.offsetHeight}px`;
        document.documentElement.style.setProperty('--header-height', height);
        document.documentElement.style.scrollPaddingTop = height;
    };

    setHeight();
    new ResizeObserver(setHeight).observe(header);
}

function initScrollBehavior() {
    let lastScroll = 0;

    $(window).on('scroll', () => {
        const current = window.scrollY;
        const { classList } = document.body;

        if (current <= 0) {
            classList.remove('scroll-up', 'scroll-down');
            lastScroll = 0;
            return;
        }
        if (current > lastScroll) {
            classList.remove('scroll-up');
            classList.add('scroll-down');
        } else if (current < lastScroll) {
            classList.remove('scroll-down');
            classList.add('scroll-up');
        }
        lastScroll = current;
    });
}

function initMobileMenu(childSelector) {
    const $nav = $('.navigation-mobile');
    if (!$nav.length) return;

    const { backLevel = 'Torna al livello precedente', openSubmenu = 'apri sottomenu' } = i18n();

    $nav.find('.sub-menu').prepend(
        `<button type="button" class="backlevel__icon" aria-label="${backLevel}">
            <i class="far fa-angle-left" aria-hidden="true"></i>
        </button>`,
    );

    $nav.find('.menu-item-has-children').each((i, el) => {
        const $item = $(el);
        $item.append(
            $('<button>', {
                type: 'button',
                class: 'sublevel__icon',
                'aria-expanded': 'false',
                'aria-label': `${ownText($item.children('a'))}: ${openSubmenu}`,
            }).html('<i class="far fa-angle-right" aria-hidden="true"></i>'),
        );
    });

    const lock = ($subs) => $subs.find('a, button').attr('tabindex', '-1');

    const unlock = ($sub) => {
        $sub.children('.backlevel__icon').attr('tabindex', '0');
        $sub.children('li').children('a, .sublevel__icon').attr('tabindex', '0');
        lock($sub.children('li').children('.sub-menu'));
    };

    lock($nav.find('.sub-menu'));

    $nav.on('click', '.sublevel__icon', function openLevel(e) {
        e.stopPropagation();
        const $btn = $(this);
        const $item = $btn.closest(childSelector);
        const $sub = $item.children('.sub-menu');
        if (!$sub.length) return;

        $sub.addClass('is-open');
        unlock($sub);
        $btn.attr('aria-expanded', 'true');
        $item.siblings('li').addClass('is-sibling-hidden');
        $sub.children('.backlevel__icon').trigger('focus');
    });

    $nav.on('click', '.backlevel__icon', function closeLevel(e) {
        e.stopPropagation();
        const $sub = $(this).closest('.sub-menu');
        const $item = $sub.closest(childSelector);

        $sub.removeClass('is-open');
        lock($sub);
        $item.children('.sublevel__icon').attr('aria-expanded', 'false').trigger('focus');
        $item.siblings('li').removeClass('is-sibling-hidden');
    });

    $nav.on('click', '[data-slidein-close]', () => {
        const $subs = $nav.find('.sub-menu').removeClass('is-open');
        lock($subs);
        $nav.find('.sublevel__icon').attr('aria-expanded', 'false');
        $nav.find('li').removeClass('is-sibling-hidden');
    });
}

function initDesktopSubmenu() {
    const $nav = $('.header__navigation');
    if (!$nav.length) return;

    const { openSubmenu = 'apri sottomenu' } = i18n();

    $nav.find('.menu-item-has-children').each((i, el) => {
        const $item = $(el);
        const $link = $item.children('a');
        const nested = $item.parents('.sub-menu').length > 0;

        $link.removeAttr('role aria-expanded aria-haspopup tabindex');

        $link.after(
            $('<button>', {
                type: 'button',
                class: 'submenu-toggle',
                'aria-expanded': 'false',
                'aria-label': `${ownText($link)}: ${openSubmenu}`,
            }).html(`<i class="far ${nested ? 'fa-angle-right' : 'fa-angle-down'}" aria-hidden="true"></i>`),
        );

        $item.children('.sub-menu').find('a, .submenu-toggle').attr('tabindex', '-1');
    });

    const open = ($btn) => {
        const $item = $btn.parent();
        $item.addClass('is-hovered');
        $btn.attr('aria-expanded', 'true');
        $item.children('.sub-menu').children('li').find('> a, > .submenu-toggle').attr('tabindex', '0');
    };

    const close = ($btn, returnFocus = false) => {
        const $item = $btn.parent();
        $item.removeClass('is-hovered');
        $item.find('.submenu-toggle').attr('aria-expanded', 'false');
        $item.find('.menu-item-has-children').removeClass('is-hovered');
        $item.children('.sub-menu').find('a, .submenu-toggle').attr('tabindex', '-1');
        if (returnFocus) $btn.trigger('focus');
    };

    $nav.on('click', '.submenu-toggle', function toggle(e) {
        e.stopPropagation();
        const $btn = $(this);
        const wasOpen = $btn.attr('aria-expanded') === 'true';

        $btn
            .parent()
            .siblings('.menu-item-has-children')
            .find('> .submenu-toggle[aria-expanded="true"]')
            .each((i, other) => close($(other)));

        if (wasOpen) close($btn);
        else open($btn);
    });

    $nav.on('keydown', '.submenu-toggle, .sub-menu a', function onEscape(e) {
        if (e.key !== 'Escape') return;
        e.preventDefault();
        e.stopPropagation();
        close($(this).closest('.menu-item-has-children').children('.submenu-toggle'), true);
    });

    $nav.find('.menu-item-has-children').each((i, el) => {
        const $item = $(el);
        const $btn = $item.children('.submenu-toggle');
        if (!$btn.length) return;

        $item.on('focusout', () => {
            setTimeout(() => {
                if (!$item[0].contains(document.activeElement)) close($btn);
            }, 0);
        });

        $item.on('mouseenter', () => open($btn));
        $item.on('mouseleave', () => close($btn));
    });
}
