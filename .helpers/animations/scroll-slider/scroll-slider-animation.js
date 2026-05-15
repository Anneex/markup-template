import { ScrollSliderAnimationSlide } from './scroll-slider-animation-slide';
import { gsap, ScrollTrigger } from './scroll-slider-dependencies';

class ScrollSliderSlides {
	// Set initial states for slides

	constructor({
		slides,
		timeline,
		onSlideChange,
		onEnter,
		onEnterBack,
		onLeave,
		onLeaveBack,
		scrollSpaceTop = 0,
		scrollSpaceBottom = 0,
		pinLength,
		debug = false,
	}) {
		this.debug = debug;
		this._log = (...args) =>
			debug && console.log('%c[ScrollSlider:Slides]', 'color: #FF9800; font-weight: bold', ...args);
		this.onSlideChange = onSlideChange;
		this.onEnter = onEnter;
		this.onEnterBack = onEnterBack;
		this.onLeave = onLeave;
		this.onLeaveBack = onLeaveBack;
		this.timeline = timeline;
		this.slides = [];
		this.scrollSpaceTop = scrollSpaceTop;
		this.scrollSpaceBottom = scrollSpaceBottom;
		this.pinLength = pinLength;

		if (slides && slides.length > 0) {
			this.setupSlides(slides);
		}
	}

	setupSlides(slides) {
		const lastIndex = slides.length - 1;
		const topOffset =
			lastIndex > 0 && this.pinLength > 0 ? (this.scrollSpaceTop / this.pinLength) * lastIndex : 0;
		const bottomOffset =
			lastIndex > 0 && this.pinLength > 0 ? (this.scrollSpaceBottom / this.pinLength) * lastIndex : 0;

		this._log('setupSlides:', {
			slidesCount: slides.length,
			lastIndex,
			topOffset,
			bottomOffset,
			scrollSpaceTop: this.scrollSpaceTop,
			scrollSpaceBottom: this.scrollSpaceBottom,
		});

		if (this.scrollSpaceTop > 0) {
			this.timeline.to({}, { duration: topOffset }, 0);
		}

		for (let i = 0; i < lastIndex; i += 1) {
			const labelTime = topOffset + i + 0.02 + 1;

			this.timeline.addLabel(`slide-${i}`, labelTime);

			this._log(`Label slide-${i} at time:`, labelTime);

			const animationSlide = new ScrollSliderAnimationSlide({
				index: i,
				debug: this.debug,
				onEnter: () => {
					this._log(`Slide ${i}: onEnter → entering slide ${i + 1}`);
					this.onSlideChange?.(i + 1);
					this.onEnter?.(slides[i + 1], i + 1);
				},
				onLeave: () => {
					this._log(`Slide ${i}: onLeave → leaving slide ${i}`);
					this.onLeave?.(slides[i], i);
				},
				onEnterBack: () => {
					this._log(`Slide ${i}: onEnterBack → entering back slide ${i}`);
					this.onSlideChange?.(i);
					this.onEnterBack?.(slides[i], i);
				},
				onLeaveBack: () => {
					this._log(`Slide ${i}: onLeaveBack → leaving back slide ${i + 1}`);
					this.onLeaveBack?.(slides[i + 1], i + 1);
				},
			});

			this.slides.push(animationSlide);
		}

		this.timeline.call(() => {}, [], topOffset + lastIndex);
		this.timeline.to({}, { duration: 1 }, topOffset + lastIndex);

		if (this.scrollSpaceBottom > 0) {
			this.timeline.to({}, { duration: bottomOffset }, topOffset + lastIndex);
		}

		this._log('Timeline total duration:', this.timeline.duration());
		this._log('Timeline labels:', this.timeline.labels);
	}

	getSlides() {
		return this.slides;
	}
}

/**
 * Creates scroll slider animation using GSAP and ScrollTrigger
 * @param {Object} config - Configuration object
 * @param {ScrollTrigger} config.scrollTrigger - ScrollTrigger instance to control the animation
 * @param {Object[]} config.slides - Array of slide elements to animate
 * @param {function({index: number}): void} [config.onSlideChange] - Callback for when the active slide index changes
 * @param {function(Object, number): void} [config.onEnter] - Callback for when a slide enters the viewport
 * @param {function(Object, number): void} [config.onEnterBack] - Callback for when a slide enters the viewport from the bottom
 * @param {function(Object, number): void} [config.onLeave] - Callback for when a slide leaves the viewport
 * @param {function(Object, number): void} [config.onLeaveBack] - Callback for when a slide leaves the viewport towards the bottom
 * @returns {Object|null} - Returns an object containing the timeline if successful, or null if there was an error
 */
export function createScrollSliderAnimation({
	scrollTrigger,
	slides,
	onSlideChange,
	onEnter,
	onEnterBack,
	onLeave,
	onLeaveBack,
	scrollSpaceTop = 0,
	scrollSpaceBottom = 0,
	pinLength,
	debug = false,
}) {
	const _log = (...args) =>
		debug && console.log('%c[ScrollSlider:Animation]', 'color: #E91E63; font-weight: bold', ...args);
	if (scrollTrigger instanceof ScrollTrigger === false) {
		console.error('Invalid ScrollTrigger instance provided to createScrollSliderAnimation');
		return null;
	}

	if (!Array.isArray(slides) || slides.length === 0) {
		console.error('Slides array is required and cannot be empty for createScrollSliderAnimation');
		return null;
	}

	const timeline = gsap.timeline({});
	const scrollSliderSlidesInstance = new ScrollSliderSlides({
		slides,
		timeline,
		onSlideChange,
		onEnter,
		onEnterBack,
		onLeave,
		onLeaveBack,
		scrollSpaceTop,
		scrollSpaceBottom,
		pinLength,
		debug,
	});

	const scrollSliderSlides = scrollSliderSlidesInstance.getSlides();

	scrollSliderSlides.forEach((animationSlide, index) => {
		timeline.call(
			() => {
				const direction = scrollTrigger.direction;
				_log(`Timeline callback at slide-${index}:`, {
					direction,
					directionLabel: direction > 0 ? 'forward' : 'backward',
					animationSlideIndex: animationSlide.index,
					scrollProgress: scrollTrigger.progress?.toFixed(4),
					scrollY: window.scrollY.toFixed(1),
				});
				animationSlide.leaveSlide(direction);
				animationSlide.enterSlide(direction);
			},
			[],
			`slide-${index}`,
		);
	});

	return {
		timeline,
		kill: () => {
			if (timeline) timeline.kill();
		},
		revert: () => {
			if (timeline) timeline.revert();
		},
	};
}
