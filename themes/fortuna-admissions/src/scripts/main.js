import Modals from './main/modals';
import MobileMenu from './main/mobile-menu';
import NavMenu from './main/nav-menu';

// Accordion, Coach Carousel and Post Grid scripts are no longer bundled here.
// They load only where needed:
//   blocks/accordion/view.js       – block.json "viewScript"
//   blocks/coach-carousel/view.js  – block.json "viewScript"
//   assets/js/post-grid.js         – enqueued by the [post-grid] shortcode

Modals.init();
MobileMenu.init();
NavMenu.init();