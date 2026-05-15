// // import gsap from 'gsap';
// import { calcViewportSize, documentReady, onWindowResize, onWindowWidthResize, pageLoad } from './utils';

import { createScrollSlider } from '../../.helpers/animations/scroll-slider/scroll-slider';
import { initDrinksSlider } from './components/drinks-slider';

initDrinksSlider();

// // gsap.config({
// // 	nullTargetWarn: false,
// // });

// const app = () => {
// 	onWindowWidthResize(() => {
// 		calcViewportSize();
// 	});

// 	pageLoad(() => {
// 		document.body.classList.add('body--loaded');
// 	});
// };

// documentReady(() => {
// 	app();
// });

window.createScrollSlider = createScrollSlider;
