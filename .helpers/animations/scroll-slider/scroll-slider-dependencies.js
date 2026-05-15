/**
 * File for manage all lib dependencies and resolve them in one place
 */

// import gsap from 'gsap';
import isMobile from 'ismobilejs';

// import { ScrollTrigger } from 'gsap/dist/ScrollTrigger';
// import { ScrollToPlugin } from 'gsap/dist/ScrollToPlugin';
// import { Observer } from 'gsap/dist/Observer';

// Uncomment if you want to use global variables instead of imports
const { gsap, ScrollTrigger, ScrollToPlugin, Observer } = window;

// gsap.registerPlugin(ScrollToPlugin, Observer, ScrollTrigger);

export { gsap, ScrollTrigger, ScrollToPlugin, Observer, isMobile };
