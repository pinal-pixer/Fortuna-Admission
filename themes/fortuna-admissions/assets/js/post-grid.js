/**
 * [post-grid] shortcode – front-end script.
 * Enqueued by fa_post_grid_shortcode() only when the shortcode is rendered.
 * Keeps the grid in view after clicking a pagination link.
 */
(function () {
  'use strict';

  function onReady(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  }

  onReady(function () {
    const paginationLinks = document.querySelectorAll('.post-grid-pagination a');

    // When a pagination link is clicked, set the flag
    paginationLinks.forEach(function (link) {
      link.addEventListener('click', function () {
        localStorage.setItem('scrollToPostGridWrapper', 'true');
      });
    });

    // On page load, scroll if flag is set
    if (localStorage.getItem('scrollToPostGridWrapper') === 'true') {
      const pagination = document.querySelector('.post-grid-pagination');

      if (pagination) {
        const wrapper = pagination.closest('.post-grid-wrapper');

        if (wrapper) {
          setTimeout(() => {
            const offset = 129; // Adjust for sticky header
            const scrollTarget = wrapper.getBoundingClientRect().top + window.scrollY - offset;

            window.scrollTo({
              top: scrollTarget
            });
          }, 50);
        }
      }

      localStorage.removeItem('scrollToPostGridWrapper');
    }
  });
})();
