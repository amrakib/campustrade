/*
 * Starts the page's scripts. Each part has its own file:
 * components/  Alpine components, used in the pages as x-data="name(...)"
 * board.js     F2 search and filters that load without a page reload
 * cart.js      F6 add to cart and remove, in place
 * live.js      live updates over Reverb
 * navbar.js, reveal.js  motion
 */
import Alpine from 'alpinejs';
import chatScroll from './components/chat-scroll';
import handoverDemo from './components/handover-demo';
import listingForm from './components/listing-form';
import paintSelect from './components/paint-select';
import priceRange from './components/price-range';
import { onBoardPosted } from './board';
import './cart';
import { startLive } from './live';
import './navbar';
import { revealOnScroll } from './reveal';

document.addEventListener('DOMContentLoaded', revealOnScroll);

Alpine.data('chatScroll', chatScroll);
Alpine.data('handoverDemo', handoverDemo);
Alpine.data('listingForm', listingForm);
Alpine.data('paintSelect', paintSelect);
Alpine.data('priceRange', priceRange);

// F2: whether the board's filter bar is open (closed at first). A store, so it stays open while the board reloads in place.
Alpine.store('boardFilters', { open: false });

window.Alpine = Alpine;
Alpine.start();

startLive({ onBoardPosted });
