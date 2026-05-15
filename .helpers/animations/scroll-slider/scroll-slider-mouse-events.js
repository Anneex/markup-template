/* eslint-disable no-param-reassign */

import { Observer } from './scroll-slider-dependencies';

export const setupMouseEvents = ({
	mouseEventTarget,
	onSwipe,
	swipePreventCondition,
	tolerance = 50,
	debug = false,
}) => {
	const _log = (...args) =>
		debug && console.log('%c[ScrollSlider:Mouse]', 'color: #9C27B0; font-weight: bold', ...args);

	if (!mouseEventTarget) {
		console.warn('Mouse event target not provided for ScrollSlider mouse controller');
		return {};
	}

	const observer = Observer.create({
		target: mouseEventTarget,
		type: 'wheel,touch,pointer',
		wheelSpeed: -1,
		tolerance,
		preventDefault: false,
		onUp: () => {
			const prevented = swipePreventCondition?.('forward');
			_log('onUp (forward):', { prevented, scrollY: window.scrollY.toFixed(1) });
			if (prevented) return;
			onSwipe?.('forward');
		},
		onDown: () => {
			const prevented = swipePreventCondition?.('backward');
			_log('onDown (backward):', { prevented, scrollY: window.scrollY.toFixed(1) });
			if (prevented) return;
			onSwipe?.('backward');
		},
	});

	return {
		observer,
	};
};
