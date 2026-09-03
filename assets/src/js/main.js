import $ from 'jquery';
import {initHeader} from './frontend/header';
import { Slidein } from "./frontend/slidein.js";
import Cart from './frontend/cart.js';
import MiniCart from './frontend/minicart.js';
import {initCustomCheckoutActions} from './frontend/checkout.js';
import {alterAttributesView} from './frontend/attributes.js';
import {enableProductGallery} from './frontend/productGallery.js';
import {initEuVat} from "./frontend/checkout/invoicing";
import {initCustomerCareModal, initSizesModal} from "./frontend/modal.js";
import {initCatalogOrdering} from './frontend/catalogOrdering.js';
import {initCatalogLoadMore} from './frontend/catalogLoadMore.js';
import {initCatalogPriceRange} from './frontend/catalogPriceRange.js';
import {initCatalogFiltersDrawer} from './frontend/catalogFiltersDrawer.js';
import {initCatalogFiltersForm} from './frontend/catalogFiltersForm.js';
import {initQuantitySteppers} from './frontend/quantity.js';
import {isCartPage, isCheckOutPage, isSingleProductPage} from "./utils/wp";

$.fn.slidein = function (options) {
    return this.each(function () {
        if (!$.data(this, "slidein")) {
            $.data(this, "slidein", new Slidein(this, options));
        }
    });
};

$(window).on('load',function(){
    if(isSingleProductPage()) {
        enableProductGallery();
    }
});

$(document).ready(function() {
    initHeader('.menu-item-has-children');
    initCatalogOrdering();
    initCatalogLoadMore();
    initCatalogPriceRange();
    initCatalogFiltersDrawer();
    initCatalogFiltersForm();
    initQuantitySteppers();
    initCustomerCareModal();
    initSizesModal();

    scrollToAnimate();
    initCarousels();
    initGalleryFormatCarousel();

    $("[data-slidein-nav]").slidein({
        toggler: ".slidein-nav__toggle",
    });

    $("[data-slidein-search]").slidein({
        toggler: ".slidein-search__toggle",
    });

    $("a").each(function(){
        var my_href = $(this).attr("href");
        if(/\.(?:jpg|jpeg|gif|png)/i.test(my_href)){
            $(this).addClass('venobox');
        }
    });
    // Exclude product gallery links: those are initialised in productGallery.js
    // after Slick setup to avoid losing handlers when Slick moves DOM nodes.
    $('.venobox').not('.product-images__carousel a').venobox();
    venoboxCarouselGutenbergGallery();

    //new CatalogFilters();

    // WooCommerce Addon Start

    let $sitecart = $('[data-minicart]');
    if ($sitecart.length > 0) {
        new MiniCart();
    }

    if(isCartPage()) {
        new Cart();
    }

    if(isCheckOutPage()) {
        initCustomCheckoutActions();
        initEuVat();
    }

    if(isSingleProductPage()) {
        alterAttributesView();
        $('form.bundle_form').attr('action','?addedProduct=true');
        printSalePercentage('p.price');
        $('.single_variation_wrap').on('show_variation', (e, v) => {
            const price = $('.woocommerce-variation-price .price');
            if (price.length > 0) {
                $('p.price').replaceWith(
                    `<p class="price">${price.html()}</p>`
                );
                price.remove();
                printSalePercentage('p.price');
            }
        });
    }

    // WooCommerce Addon End

});

function scrollToAnimate(){
    $('a[href^="#"]:not(.skip-link)').on('click', function(event) {
        const target = $(this.getAttribute('href'));
        if( target.length ) {
            event.preventDefault();
            const headerHeight = parseInt(
                getComputedStyle(document.documentElement).getPropertyValue('--header-height')
            ) || 0;
            $('html, body').stop().animate({
                scrollTop: target.offset().top - headerHeight
            }, 1000);
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
  const mq = window.matchMedia('(max-width: 782px)');
  if (!mq.matches) return;

  const wrappers = document.querySelectorAll('._horizontal-scroller-wrapper');

  wrappers.forEach(function (wrapper) {
    const scroller = wrapper.querySelector('._horizontal-scroller');
    const prev = wrapper.querySelector('._horizontal-scroller-prev');
    const next = wrapper.querySelector('._horizontal-scroller-next');

    if (!scroller || !prev || !next) return;

    const getScrollAmount = function () {
      const firstItem = scroller.querySelector(':scope > *');
      if (!firstItem) return scroller.clientWidth;
      return firstItem.getBoundingClientRect().width + 16;
    };

    prev.addEventListener('click', function () {
      scroller.scrollBy({
        left: -getScrollAmount(),
        behavior: 'smooth',
      });
    });

    next.addEventListener('click', function () {
      scroller.scrollBy({
        left: getScrollAmount(),
        behavior: 'smooth',
      });
    });
  });
});

function initGalleryFormatCarousel() {
  const $gallery = $('.gallery-format-carousel');
  if (!$gallery.length) return;

  const i18n      = window.wabootI18n || {};
  const prevLabel = i18n.prevSlide || 'Diapositiva precedente';
  const nextLabel = i18n.nextSlide || 'Diapositiva successiva';
  const slideOf   = i18n.slideOf  || 'Diapositiva %1$s di %2$s';

  $gallery.slick({
    adaptiveHeight: true,
    infinite: true,
    arrows: true,
    dots: true,
    prevArrow: '<button type="button" class="slick-prev" aria-label="' + prevLabel + '"><i class="far fa-arrow-left" aria-hidden="true"></i></button>',
    nextArrow: '<button type="button" class="slick-next" aria-label="' + nextLabel + '"><i class="far fa-arrow-right" aria-hidden="true"></i></button>',
    customPaging: function (slider, i) {
      var label = slideOf.replace('%1$s', i + 1).replace('%2$s', slider.slideCount);
      return $('<button type="button">').attr('aria-label', label);
    },
  });
}

function initCarousels() {
  let $carousel = $('._horizontal-scroller');

  function checkCarousel() {
    let windowWidth = $(window).width();

    if (windowWidth < 1024) {
      if (!$carousel.hasClass('slick-initialized')) {
        var i18n     = window.wabootI18n || {};
        var prevLabel = i18n.prevSlide || 'Diapositiva precedente';
        var nextLabel = i18n.nextSlide || 'Diapositiva successiva';
        var slideOf   = i18n.slideOf  || 'Diapositiva %1$s di %2$s';

        $carousel.slick({
          infinite: false,
          slidesToShow: 3,
          slidesToScroll: 1,
          arrows: true,
          dots: true,
          prevArrow: '<button type="button" class="slick-prev" aria-label="' + prevLabel + '"><i class="far fa-arrow-left" aria-hidden="true"></i></button>',
          nextArrow: '<button type="button" class="slick-next" aria-label="' + nextLabel + '"><i class="far fa-arrow-right" aria-hidden="true"></i></button>',
          customPaging: function (slider, i) {
            var label = slideOf.replace('%1$s', i + 1).replace('%2$s', slider.slideCount);
            return $('<button type="button">').attr('aria-label', label);
          },
          responsive: [
            {
              breakpoint: 768,
              settings: {
                slidesToShow: 2.2,
                slidesToScroll: 1,
                centerMode: false
              }
            },
            {
              breakpoint: 480,
              settings: {
                slidesToShow: 1.2,
                slidesToScroll: 1,
              }
            }
          ]
        });
      }
    } else {
      if ($carousel.hasClass('slick-initialized')) {
        $carousel.slick('unslick');
      }
    }
  }

  checkCarousel();

  $(window).on('resize', function () {
    clearTimeout(window.carouselTimer);
    window.carouselTimer = setTimeout(checkCarousel, 200);
  });
}

function venoboxCarouselGutenbergGallery() {
    var pageGallery = 1;
    $(".wp-block-gallery").each(function() {
        $(this).find('figure a').attr('data-gall', 'venobox-gallery-'+pageGallery);
        pageGallery++;
    });
}

function printSalePercentage(selector) {
    $(selector).each(function () {
        const $price = $(this);
        const regular = Number(
            $price
                .find('del bdi')
                .clone()
                .children()
                .remove()
                .end()
                .text()
                .replace(',', '.')
        );
        const current = Number(
            $price
                .find('ins bdi')
                .clone()
                .children()
                .remove()
                .end()
                .text()
                .replace(',', '.')
        );
        if (regular > 0 && !Number.isNaN(current)) {
            const percentage = 100 - (current * 100) / regular;
            $price.append(
                '<span class="sale-percentage">-' +
                Math.round(percentage) +
                '%</span>'
            );
        }
    });
}
