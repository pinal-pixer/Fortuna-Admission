/**
 * Coach Carousel block (studio/coach-carousel) – front-end script.
 * Loaded only on pages that contain the block (see block.json "viewScript").
 * Dependency-free infinite scroller (replaces the old GSAP version).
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

  const CARD_MARGIN = 24;

  // Longest frame gap (ms) counted as animation time. Stops the cards from
  // jumping forward after a long stall (similar to GSAP's lag smoothing).
  const MAX_FRAME_GAP = 100;

  const CoachCarousel = {
    init() {
      // Set up top and bottom sliders
      this.setupLoop({
        containerSelector: '.coach-slider--top',
        cardSelector: '.coach-card',
        direction: 'right'
      });

      this.setupLoop({
        containerSelector: '.coach-slider--bottom',
        cardSelector: '.coach-card',
        direction: 'left'
      });
    },
    setupLoop({ containerSelector, cardSelector, direction = 'right', durationFactor = 5 }) {
      const container = document.querySelector(containerSelector);

      if (!container) return;

      let cards = Array.from(container.querySelectorAll(cardSelector));

      if (!cards.length) return;

      // Clone cards until total width is at least 2x container width
      function ensureLoopFill() {
        const containerWidth = container.offsetWidth;
        let totalWidth = cards.reduce((acc, card) => acc + card.offsetWidth + CARD_MARGIN, 0);

        while (totalWidth < containerWidth * 2) {
          cards.forEach(card => {
            const clone = card.cloneNode(true);
            container.appendChild(clone);
          });
          cards = Array.from(container.querySelectorAll(cardSelector));
          totalWidth = cards.reduce((acc, card) => acc + card.offsetWidth + CARD_MARGIN, 0);
        }

        return totalWidth;
      }

      const totalWidth = ensureLoopFill();

      // Initial position of each card (same layout the GSAP version used)
      const startX = cards.map((card, i) => i * (card.offsetWidth + CARD_MARGIN));

      // One full loop moves every card by totalWidth in (cards * durationFactor) seconds
      const duration = cards.length * durationFactor * 1000;
      const sign = direction === 'left' ? -1 : 1;

      let elapsed = 0;
      let lastTime = null;
      let rafId = null;

      // Seamless loop: wrap each card's x back into [0, totalWidth)
      const render = () => {
        const offset = sign * totalWidth * ((elapsed % duration) / duration);

        cards.forEach((card, i) => {
          const x = ((startX[i] + offset) % totalWidth + totalWidth) % totalWidth;
          card.style.transform = `translate3d(${x}px, 0px, 0px)`;
        });
      };

      const tick = (now) => {
        if (lastTime !== null) {
          elapsed += Math.min(now - lastTime, MAX_FRAME_GAP);
        }
        lastTime = now;
        render();
        rafId = requestAnimationFrame(tick);
      };

      const play = () => {
        if (rafId === null) {
          lastTime = null;
          rafId = requestAnimationFrame(tick);
        }
      };

      const pause = () => {
        if (rafId !== null) {
          cancelAnimationFrame(rafId);
          rafId = null;
        }
      };

      render();

      // Watch the .coach-carousel wrapper (NOT the slider: .coach-slider has
      // left:-100% in CSS, so it sits off-screen and would never be "visible").
      const wrapper = container.closest('.coach-carousel') || container.parentElement;

      // Check visibility using the wrapper's position in the viewport
      const isOnScreen = () => {
        const rect = wrapper.getBoundingClientRect();
        return rect.bottom > 0 && rect.top < window.innerHeight;
      };

      // Only animate while on screen and the tab is visible
      const update = () => {
        if (isOnScreen() && !document.hidden) {
          play();
        } else {
          pause();
        }
      };

      if ('IntersectionObserver' in window) {
        new IntersectionObserver(update).observe(wrapper);
      } else {
        window.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
      }

      // Also pause when the browser tab is in the background
      document.addEventListener('visibilitychange', update);

      update();
    }
  };


  onReady(function () {
    CoachCarousel.init();
  });
})();
