import { ScrollTrigger } from './scroll-slider-dependencies';

export function createScrollSliderTrigger({
	pinLength,
	onCanSwipe,
	onPinStateChange,
	scrollTimeline,
	scrollTrackWrapper,
	scrollStickyTarget,
	viewportTrigger = 'top',
	anticipatePin = 1,
	scrub = true,
	onEnter,
	onLeave,
	onLeaveBack,
	onEnterBack,
	scrollSpaceTop = 0,
	scrollSpaceBottom = 0,
	debug = false,
}) {
	const _log = (...args) =>
		debug && console.log('%c[ScrollSlider:Trigger]', 'color: #4CAF50; font-weight: bold', ...args);
	const pinEnabled = typeof pinLength === 'number';
	const totalPinLength = pinLength + scrollSpaceTop + scrollSpaceBottom;

	_log('Config:', {
		pinLength,
		scrollSpaceTop,
		scrollSpaceBottom,
		totalPinLength,
		viewportTrigger,
		anticipatePin,
		scrub,
		pinEnabled,
	});

	let isInPin = false;
	let canSwipe = false;

	const setSwipeState = (state) => {
		if (canSwipe === state) return;
		canSwipe = state;
		onCanSwipe?.(canSwipe);
	};

	const setIsInPin = (state) => {
		if (isInPin === state) return;
		isInPin = state;
		onPinStateChange?.(isInPin);
	};

	const checkSwipeAvailability = (scrollProgress) => {
		if (!isInPin) {
			setSwipeState(false);
			return;
		}

		if (scrollSpaceTop === 0 && scrollSpaceBottom === 0) {
			setSwipeState(true);
			return;
		}

		const topPercentage = scrollSpaceTop / totalPinLength;
		const bottomPercentage = scrollSpaceBottom / totalPinLength;
		const isInSwipeZone = scrollProgress >= topPercentage && scrollProgress <= 1 - bottomPercentage;

		_log('SwipeZone check:', {
			scrollProgress: scrollProgress.toFixed(4),
			topPercentage: topPercentage.toFixed(4),
			bottomPercentage: bottomPercentage.toFixed(4),
			isInSwipeZone,
		});

		setSwipeState(isInSwipeZone);
	};

	if (pinEnabled) scrollTrackWrapper?.style.setProperty('padding-bottom', `${totalPinLength}px`);

	const scrollTrigger = ScrollTrigger.create({
		trigger: scrollTrackWrapper,
		animation: scrollTimeline,
		start: `top ${viewportTrigger}`,
		end: `top+=${totalPinLength} ${viewportTrigger}`,
		pin: pinEnabled ? scrollStickyTarget : false,
		pinSpacing: false,
		anticipatePin,
		scrub,
		markers: debug,

		onUpdate: (self) => {
			_log('onUpdate:', {
				progress: self.progress.toFixed(4),
				direction: self.direction,
				scrollY: window.scrollY.toFixed(1),
				start: self.start,
				end: self.end,
				velocity: self.getVelocity().toFixed(0),
			});
			checkSwipeAvailability(self.progress);
		},

		onEnter: () => {
			_log('>>> onEnter — scrollY:', window.scrollY.toFixed(1));
			setIsInPin(true);
			onEnter?.();
		},

		onLeave: () => {
			_log('<<< onLeave — scrollY:', window.scrollY.toFixed(1));
			setIsInPin(false);
			setSwipeState(false);
			onLeave?.();
		},

		onEnterBack: () => {
			_log('>>> onEnterBack — scrollY:', window.scrollY.toFixed(1));
			setIsInPin(true);
			onEnterBack?.();
		},

		onLeaveBack: () => {
			_log('<<< onLeaveBack — scrollY:', window.scrollY.toFixed(1));
			setIsInPin(false);
			setSwipeState(false);
			onLeaveBack?.();
		},
	});

	_log('ScrollTrigger created:', {
		start: scrollTrigger.start,
		end: scrollTrigger.end,
		startRule: `top ${viewportTrigger}`,
		endRule: `top+=${totalPinLength} ${viewportTrigger}`,
	});

	return scrollTrigger;
}
