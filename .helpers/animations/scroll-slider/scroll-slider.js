/* eslint-disable no-underscore-dangle */
/* eslint-disable no-param-reassign */
import { createScrollSliderAnimation } from './scroll-slider-animation';
import { createScrollSliderTrigger } from './scroll-slider-trigger';
import { setupMouseEvents } from './scroll-slider-mouse-events';
import { setupScrollController } from './scroll-slider-scroll-controller';
import { gsap, isMobile } from './scroll-slider-dependencies';
import { isTouchDevice } from '../../../src/js/utils';

/** @typedef {import('./type.d').ScrollSliderConfig} ScrollSliderConfig */
/** @typedef {import('./type.d').ScrollSliderInstance} ScrollSliderInstance */

const TOUCH_MIN_SWIPE_DELAY = 900;
const SNAP_SAFETY_TIMEOUT = 3000;
const TOUCH_LOCK_STYLES = {
	touchAction: 'none',
	overscrollBehavior: 'contain',
};

class ScrollSliderStateManager {
	constructor(config) {
		this.status = 'idle';
		this.slidesCount = 0;
	}

	set slidesCount(value) {
		this._slidesCount = value;
	}

	get slidesCount() {
		return this._slidesCount;
	}

	set snapInProgress(value) {
		this._snapInProgress = value;
	}

	get snapInProgress() {
		return this._snapInProgress;
	}

	set canSwipe(value) {
		this._canSwipe = value;
	}

	get canSwipe() {
		return this._canSwipe;
	}

	set isInPin(value) {
		this._isInPin = value;
	}

	get isInPin() {
		return this._isInPin;
	}
}

const applyTouchLock = (target) => {
	if (!target) return () => {};
	const prev = {
		touchAction: target.style.touchAction,
		overscrollBehavior: target.style.overscrollBehavior,
	};
	target.style.touchAction = TOUCH_LOCK_STYLES.touchAction;
	target.style.overscrollBehavior = TOUCH_LOCK_STYLES.overscrollBehavior;
	return () => {
		target.style.touchAction = prev.touchAction;
		target.style.overscrollBehavior = prev.overscrollBehavior;
	};
};

const syncLenis = (y) => {
	const lenis = window.lenis;
	if (!lenis) return;
	lenis.start();
	// Let Lenis know the real scroll position without animating.
	// `force` bypasses the stopped-state guard, `immediate` skips tweening.
	if (typeof lenis.scrollTo === 'function') {
		lenis.scrollTo(y, { immediate: true, force: true });
	}
	if (typeof lenis.resize === 'function') lenis.resize();
};

/**
 * Creates a scroll-controlled slider with pinning and swipe support
 * @param {ScrollSliderConfig} config - Configuration object
 * @returns {ScrollSliderInstance} - Instance methods for controlling the slider
 */
export function createScrollSlider({
	slides,
	swipeDelay = 800,
	pinLength,
	scrollTrackWrapper,
	scrollStickyTarget,
	mouseEventTarget: _mouseEventTarget,
	snapScrolling = true,
	onSlideChange,
	onSlideEnter,
	onSlideEnterBack,
	onSlideLeave,
	onSlideLeaveBack,
	onDestroy,
	onInit,
	onEnter,
	onLeave,
	onLeaveBack,
	onEnterBack,
	viewportTrigger,
	anticipatePin,
	scrub = 0,
	scrollSpaceTop = 75,
	scrollSpaceBottom = 0,
	onPinStateChange: _onPinStateChange,
	touchTolerance,
	debug = false,
	snapImplementation: _snapImplementation = 'auto', // 'allow-retries' | 'disable-if-not-supported' | 'auto'
}) {
	const _log = (...args) =>
		debug && console.log('%c[ScrollSlider:Main]', 'color: #00BCD4; font-weight: bold', ...args);

	if (scrollSpaceTop < 0 || scrollSpaceBottom < 0) {
		_log('WARNING: negative scrollSpace values clamped to 0', { scrollSpaceTop, scrollSpaceBottom });
	}
	const _scrollSpaceTop = Math.max(0, scrollSpaceTop);
	const _scrollSpaceBottom = Math.max(0, scrollSpaceBottom);

	const { tablet, phone } = isMobile();
	const isTouch = isTouchDevice() || phone || tablet;
	const isSnapSupported = !phone && !tablet;
	const snapImplementation = _snapImplementation === 'auto' ? 'allow-retries' : _snapImplementation;
	const snapRetriesEnabled = snapImplementation === 'allow-retries' && !isTouch;

	const snapAllowed =
		snapImplementation === 'disable-if-not-supported' && !isSnapSupported
			? false
			: snapImplementation === 'allow-retries';

	const effectiveSwipeDelay = isTouch ? Math.max(swipeDelay, TOUCH_MIN_SWIPE_DELAY) : swipeDelay;

	_log('=== INIT ===', {
		slidesCount: slides?.length,
		pinLength,
		swipeDelay: effectiveSwipeDelay,
		viewportTrigger,
		anticipatePin,
		scrub,
		scrollSpaceTop: _scrollSpaceTop,
		scrollSpaceBottom: _scrollSpaceBottom,
		snapScrolling,
		snapAllowed,
		snapRetriesEnabled,
		isTouch,
	});

	const scrollSlider = new ScrollSliderStateManager();

	const instaceMethods = {
		destroy: () => {},
		revert: () => {},
		goToSlide: () => {},
		getActiveIndex: () => {},
	};

	if (typeof pinLength !== 'number') {
		console.warn('ScrollSlider: pinLength should be a number');
		return instaceMethods;
	}
	if (!scrollTrackWrapper || !scrollStickyTarget) {
		console.warn('ScrollSlider: scrollTrackWrapper and scrollStickyTarget are required');
		return instaceMethods;
	}

	if (!Array.isArray(slides) || slides.length === 0) {
		console.warn('ScrollSlider: slides array is required and cannot be empty');
		return instaceMethods;
	}

	scrollSlider.slidesCount = slides.length;

	if (_mouseEventTarget === scrollStickyTarget) {
		console.warn(
			'ScrollSlider: mouseEventTarget is also scrollStickyTarget. To avoid unexpected behavior, choose an outer element as mouseEventTarget or do not provide mouseEventTarget at all (it will fallback to scrollTrackWrapper)',
		);
	}

	const mouseEventTarget = _mouseEventTarget || scrollTrackWrapper;
	const timeline = gsap.timeline({});
	let scrollSliderAnimation = null;
	let scrollSliderTrigger = null;
	let mouseEvents = null;

	let snapThrottleTM = null;
	let snapSafetyTM = null;
	let releaseTouchLock = null;

	const beginSnap = () => {
		scrollSlider.snapInProgress = true;
		clearTimeout(snapSafetyTM);
		// Last-resort guard: if any tween/callback fails to fire, the slider
		// can permanently lock (snapInProgress stuck true). Force-clear after
		// SNAP_SAFETY_TIMEOUT so the user can always swipe again.
		snapSafetyTM = setTimeout(() => {
			if (!scrollSlider.snapInProgress) return;
			console.warn('ScrollSlider: snap safety timeout — force clearing snapInProgress');
			scrollSlider.snapInProgress = false;
			releaseTouchLock?.();
			releaseTouchLock = null;
			window.lenis?.start();
		}, SNAP_SAFETY_TIMEOUT);
	};

	const endSnap = () => {
		scrollSlider.snapInProgress = false;
		clearTimeout(snapSafetyTM);
		snapSafetyTM = null;
	};

	const onCanSwipe = (state) => {
		scrollSlider.canSwipe = state;
	};

	const onPinStateChange = (state) => {
		scrollSlider.isInPin = state;
		_onPinStateChange?.(state);
	};

	const lockTouch = () => {
		if (!isTouch) return;
		releaseTouchLock?.();
		releaseTouchLock = applyTouchLock(scrollStickyTarget);
	};

	const unlockTouch = () => {
		releaseTouchLock?.();
		releaseTouchLock = null;
	};

	instaceMethods.destroy = () => {
		if (scrollSliderTrigger) scrollSliderTrigger.kill();
		if (timeline) timeline.kill();
		if (scrollSliderAnimation) scrollSliderAnimation.kill?.();
		if (mouseEvents) mouseEvents.observer?.kill();
		clearTimeout(snapThrottleTM);
		clearTimeout(snapSafetyTM);
		unlockTouch();
		onDestroy?.();
	};
	instaceMethods.revert = () => {
		if (scrollSliderTrigger) scrollSliderTrigger.kill();
		if (timeline) timeline.revert();
		if (scrollSliderAnimation) scrollSliderAnimation.revert?.();
		if (mouseEvents) mouseEvents.observer?.kill();
		clearTimeout(snapThrottleTM);
		clearTimeout(snapSafetyTM);
		unlockTouch();
		onDestroy?.();
	};

	scrollSliderTrigger = createScrollSliderTrigger({
		pinLength,
		onCanSwipe,
		onPinStateChange,
		scrollTimeline: timeline,
		scrollTrackWrapper,
		scrollStickyTarget,
		viewportTrigger,
		anticipatePin,
		scrub,
		onEnter,
		onLeave,
		onLeaveBack,
		onEnterBack,
		scrollSpaceTop: _scrollSpaceTop,
		scrollSpaceBottom: _scrollSpaceBottom,
		debug,
	});

	scrollSliderAnimation = createScrollSliderAnimation({
		slides,
		scrollTrigger: scrollSliderTrigger,
		onSlideChange,
		onEnter: onSlideEnter,
		onEnterBack: onSlideEnterBack,
		onLeave: onSlideLeave,
		onLeaveBack: onSlideLeaveBack,
		scrollSpaceTop: _scrollSpaceTop,
		scrollSpaceBottom: _scrollSpaceBottom,
		pinLength,
		debug,
	});

	const { goToSlide, getActiveIndex } = setupScrollController({
		scrollSliderState: scrollSlider,
		scrollTrigger: scrollSliderTrigger,
		scrollSpaceTop: _scrollSpaceTop,
		scrollSpaceBottom: _scrollSpaceBottom,
		isTouch,
		debug,
	});

	instaceMethods.goToSlide = goToSlide;
	instaceMethods.getActiveIndex = getActiveIndex;

	// Important note:
	// Since scrollTo method can be prevented on mobile safari simply by holding the finger on the screen,
	// we need to add a delay before allowing another snap after swipe.
	const swipeAttemps = [];

	const clearSwipeAttemps = () => {
		swipeAttemps.forEach((tm) => clearTimeout(tm));
		swipeAttemps.length = 0;
	};

	const isNextSlideExist = (currentIndex, direction) => {
		const isForward = direction === 'forward';
		const nextSlideIndex = isForward ? currentIndex + 1 : currentIndex - 1;
		const nextSlideExist = isForward ? nextSlideIndex < scrollSlider.slidesCount : nextSlideIndex >= 0;
		return nextSlideExist;
	};

	if (snapAllowed) {
		mouseEvents = setupMouseEvents({
			mouseEventTarget,
			debug,
			tolerance: touchTolerance ?? (isTouch ? 80 : 50),
			swipePreventCondition: (direction) => {
				const currentIndex = getActiveIndex?.();

				if (!scrollSlider.isInPin || scrollSlider.snapInProgress || typeof currentIndex !== 'number') {
					_log('swipePreventCondition: PREVENTED (basic)', {
						direction,
						currentIndex,
						isInPin: scrollSlider.isInPin,
						snapInProgress: scrollSlider.snapInProgress,
					});
					return true;
				}

				const nextExists = isNextSlideExist(currentIndex, direction);
				const isBoundaryExit = !nextExists;

				if (isBoundaryExit) {
					_log('swipePreventCondition: ALLOWED (boundary exit)', {
						direction,
						currentIndex,
					});
					return false;
				}

				if (!scrollSlider.canSwipe) {
					_log('swipePreventCondition: PREVENTED (not in swipe zone)', {
						direction,
						currentIndex,
						canSwipe: scrollSlider.canSwipe,
					});
					return true;
				}

				_log('swipePreventCondition: ALLOWED (normal swipe)', {
					direction,
					currentIndex,
				});
				return false;
			},
			onSwipe: (direction) => {
				const currentIndex = getActiveIndex?.();
				const isForward = direction === 'forward';
				const nextExists = typeof currentIndex === 'number' && isNextSlideExist(currentIndex, direction);

				if (!nextExists) {
					_log('onSwipe: EXIT PIN', {
						direction,
						currentIndex,
						scrollY: window.scrollY.toFixed(1),
						pinStart: scrollSliderTrigger.start,
						pinEnd: scrollSliderTrigger.end,
					});

					beginSnap();
					clearTimeout(snapThrottleTM);
					clearSwipeAttemps();
					window.lenis?.stop();
					lockTouch();

					const exitPosition = isForward ? scrollSliderTrigger.end + 1 : scrollSliderTrigger.start - 1;
					const exitDistance = Math.abs(exitPosition - window.scrollY);
					const exitDuration = Math.min(0.6, Math.max(0.2, exitDistance / 1000));

					let exitFinished = false;
					const finishExit = () => {
						if (exitFinished) return;
						exitFinished = true;
						// Release native scroll handling immediately so the page
						// doesn't feel frozen during the swipeDelay throttle.
						unlockTouch();
						syncLenis(window.scrollY);
						snapThrottleTM = setTimeout(() => {
							endSnap();
							_log('exit snap complete, syncY:', window.scrollY.toFixed(1));
						}, effectiveSwipeDelay);
					};

					gsap.to(window, {
						scrollTo: { y: exitPosition, autoKill: false },
						duration: exitDuration,
						ease: 'power2.out',
						onComplete: finishExit,
						onInterrupt: finishExit,
					});
					return;
				}

				beginSnap();
				clearTimeout(snapThrottleTM);
				window.lenis?.stop();
				lockTouch();

				const nextIndex =
					typeof currentIndex === 'number' ? (isForward ? currentIndex + 1 : currentIndex - 1) : 0;

				_log('onSwipe:', {
					direction,
					currentIndex,
					nextIndex,
					scrollY: window.scrollY.toFixed(1),
				});

				const attemptToSwipe = () => {
					goToSlide({
						slideIndex: nextIndex,
						onComplete: () => {
							// Tween is done — release touch + lenis immediately so the
							// page stays responsive. snapInProgress stays true for
							// effectiveSwipeDelay to throttle rapid re-swipes.
							clearSwipeAttemps();
							unlockTouch();
							syncLenis(window.scrollY);
							snapThrottleTM = setTimeout(() => {
								endSnap();
								_log('snap throttle complete, syncY:', window.scrollY.toFixed(1));
							}, effectiveSwipeDelay);
						},
					});
				};

				if (snapRetriesEnabled) {
					const TOUCH_TRESHOLD = {
						fast: 200,
						normal: 400,
						long: 600,
					};

					Object.values(TOUCH_TRESHOLD).forEach((delay) => {
						swipeAttemps.push(
							setTimeout(() => {
								attemptToSwipe();
							}, delay),
						);
					});
				} else {
					attemptToSwipe();
				}
			},
		});
	}

	if (scrollSliderAnimation && scrollSliderAnimation.timeline) {
		timeline.add(scrollSliderAnimation.timeline);
	}

	onInit?.();

	return instaceMethods;
}
