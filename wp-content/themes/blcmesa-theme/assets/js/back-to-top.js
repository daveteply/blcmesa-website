/**
 * Back to Top Button (IntersectionObserver, zero scroll listeners)
 * Bethlehem Lutheran Church (blcmesa.org)
 */
(function () {
  'use strict';

  function initBackToTop() {
    var btn = document.querySelector('.blc-back-to-top');
    var sentinel = document.querySelector('.blc-scroll-sentinel');
    if (!btn || !sentinel) {
      return;
    }

    function setVisible(visible) {
      var wasFocused = document.activeElement === btn;
      btn.classList.toggle('is-visible', visible);
      btn.setAttribute('aria-hidden', visible ? 'false' : 'true');
      btn.tabIndex = visible ? 0 : -1;

      if (!visible && wasFocused) {
        var topTarget = document.querySelector('header a, main, body');
        if (topTarget) {
          if (!topTarget.hasAttribute('tabindex') && topTarget.tagName !== 'A') {
            topTarget.setAttribute('tabindex', '-1');
          }
          topTarget.focus({ preventScroll: true });
        }
      }
    }

    if ('IntersectionObserver' in window) {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          setVisible(!entry.isIntersecting);
        });
      });
      observer.observe(sentinel);
    } else {
      setVisible(true);
    }

    btn.addEventListener('click', function () {
      var prefersReducedMotion =
        window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      window.scrollTo({
        top: 0,
        behavior: prefersReducedMotion ? 'auto' : 'smooth',
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBackToTop);
  } else {
    initBackToTop();
  }
})();
