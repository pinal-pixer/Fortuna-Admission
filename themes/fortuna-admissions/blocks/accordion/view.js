/**
 * Accordion block (studio/accordion) – front-end script.
 * Loaded only on pages that contain the block (see block.json "viewScript").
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
    document.querySelectorAll('.accordion-item__toggle').forEach(function (toggle) {
      toggle.addEventListener('click', function (e) {
        e.preventDefault();

        const parent = this.parentElement;
        const isActive = parent.classList.contains('active');

        document.querySelectorAll('.accordion-item').forEach(function (item) {
          item.classList.remove('active');
        });

        if (!isActive) {
          parent.classList.add('active');
        }
      });
    });
  });
})();
