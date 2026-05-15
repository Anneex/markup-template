/* eslint-disable no-param-reassign */

import { gsap } from './scroll-slider-dependencies';

const EDGE_BUFFER = 2;

export const setupScrollController = ({
	scrollTrigger,
	scrollSliderState,
	scrollSpaceTop = 0,
	scrollSpaceBottom = 0,
	isTouch = false,
	debug = false,
}) => {
	const _log = (...args) =>
		debug && console.log('%c[ScrollSlider:Controller]', 'color: #2196F3; font-weight: bold', ...args);
	if (!scrollSliderState) {
		console.warn('ScrollSlider instance not provided for mouse controller');
		return {};
	}

	if (!scrollTrigger) {
		console.warn('ScrollTrigger instance not provided for ScrollSlider mouse controller');
		return {};
	}

	const st = scrollTrigger;

	let activeScrollTween = null;

	// Slide zone start/end accounting for pinIndent
	const getSlideZone = () => {
		const slideStart = st.start + scrollSpaceTop;
		const slideEnd = st.end - scrollSpaceBottom;
		_log('getSlideZone:', {
			'st.start': st.start,
			'st.end': st.end,
			slideStart,
			slideEnd,
			slideRange: slideEnd - slideStart,
			scrollSpaceTop,
			scrollSpaceBottom,
		});
		return { slideStart, slideEnd };
	};

	const getActiveIndex = () => {
		if (scrollSliderState.slidesCount <= 0) return -1;

		const { slideStart, slideEnd } = getSlideZone();
		const progress = (window.scrollY - slideStart) / (slideEnd - slideStart);
		const clampedProgress = Math.max(0, Math.min(1, progress));
		const activeIndex = Math.round(clampedProgress * (scrollSliderState.slidesCount - 1));

		_log('getActiveIndex:', {
			scrollY: window.scrollY.toFixed(1),
			slideStart,
			slideEnd,
			rawProgress: progress.toFixed(4),
			clampedProgress: clampedProgress.toFixed(4),
			slidesCount: scrollSliderState.slidesCount,
			activeIndex,
		});

		return activeIndex;
	};

	const goToSlide = ({ slideIndex, onComplete }) => {
		if (scrollSliderState.slidesCount <= 1) {
			onComplete?.();
			return;
		}

		const { slideStart, slideEnd } = getSlideZone();
		const progress = slideIndex / (scrollSliderState.slidesCount - 1);
		const rawScrollTo = slideStart + (slideEnd - slideStart) * progress;

		// Never land exactly on st.end — that fires ScrollTrigger onLeave
		// and unpins the element mid-animation (critical for last slide with
		// scrollSpaceBottom = 0). Keep a tiny buffer inside the pin zone.
		const scrollToPosition = Math.min(rawScrollTo, st.end - EDGE_BUFFER);

		_log('goToSlide:', {
			slideIndex,
			slideStart,
			slideEnd,
			slideProgress: progress.toFixed(4),
			rawScrollTo: rawScrollTo.toFixed(1),
			scrollToPosition: scrollToPosition.toFixed(1),
			currentScrollY: window.scrollY.toFixed(1),
			delta: (scrollToPosition - window.scrollY).toFixed(1),
			isTouch,
		});

		if (activeScrollTween) {
			activeScrollTween.kill();
			activeScrollTween = null;
		}

		if (isTouch) {
			// Mobile Safari swallows instant scroll changes under native touch
			// momentum. An animated tween gives Lenis/iOS a chance to settle.
			// autoKill stays off — touch-action lock already prevents the user
			// from fighting the tween, and we must guarantee onComplete fires
			// so the snapInProgress flag always gets cleared.
			const distance = Math.abs(scrollToPosition - window.scrollY);
			const duration = Math.min(0.5, Math.max(0.25, distance / 2200));

			let finished = false;
			const finish = () => {
				if (finished) return;
				finished = true;
				activeScrollTween = null;
				onComplete?.();
			};

			activeScrollTween = gsap.to(window, {
				scrollTo: { y: scrollToPosition, autoKill: false },
				duration,
				ease: 'power2.out',
				onComplete: finish,
				onInterrupt: finish,
			});
			return;
		}

		gsap.set(window, {
			scrollTo: { y: scrollToPosition, autoKill: false },
		});

		onComplete?.();
	};

	return {
		goToSlide,
		getActiveIndex,
	};
};
