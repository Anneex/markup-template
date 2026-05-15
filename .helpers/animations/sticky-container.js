import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/dist/ScrollTrigger';
import { exist, onWindowChangeOrientation } from '../utils';
import { BREAKPOINTS } from '../utils/constants';

export const stickyContainer = () => {
	const SELECTORS = {
		target: '[data-sticky]',
		wrapper: '[data-sticky-wrap]',
		header: '[data-header]',
	};

	const $targets = document.querySelectorAll(SELECTORS.target);
	if (!exist($targets)) return;

	let instances = [];
	const initializationDelay = 250;

	const $header = document.querySelector(SELECTORS.header);
	const screenIndent = {
		top: 85,
		bottom: 0,
	};
	// const headerOffset = ($header?.clientHeight || 0) + screenIndent.top;
	const headerOffset = 0 + screenIndent.top;

	gsap.registerPlugin(ScrollTrigger);

	const init = () => {
		return Array.from($targets).map(($target) => {
			const $parent = $target.parentElement.closest('*:not(.pin-spacer)');
			const endOffset = Number($target.dataset.endOffset) || 0;

			const $targetHeight = $target.offsetHeight;
			const forceTopSticky = $target.dataset.forceTopSticky;

			const fitInScreen = forceTopSticky || $targetHeight < window.innerHeight - headerOffset;

			const instance = ScrollTrigger.create({
				trigger: $target,
				pin: $target,
				pinType: 'fixed',
				endTrigger: $parent,
				pinSpacing: false,
				// markers: true,
				// anticipatePin: 1,
				start: fitInScreen ? `top top+=${headerOffset}` : `bottom bottom-=${screenIndent.bottom}`,
				end: fitInScreen
					? // ? `bottom-=${$targetHeight + headerOffset + endOffset} top`
					  `bottom-=${$targetHeight + headerOffset + endOffset} top`
					: `bottom-=${endOffset} bottom-=${screenIndent.bottom}`,

				onEnter: () => {
					if ($targetHeight !== $target.offsetHeight)
						console.error('> Please disable loading=lazy for sticky content.');
				},
			});

			return instance;
		});
	};

	if (window.innerWidth >= BREAKPOINTS.mediaPoint1) {
		setTimeout(() => {
			ScrollTrigger.refresh();
			instances = init();
		}, initializationDelay);
	}

	onWindowChangeOrientation(() => {
		ScrollTrigger.refresh();

		instances.forEach((instance) => {
			instance?.disable();
			instance?.kill();
		});

		if (window.innerWidth >= BREAKPOINTS.mediaPoint1) {
			instances = init();
		}
	});
};

export default stickyContainer;
