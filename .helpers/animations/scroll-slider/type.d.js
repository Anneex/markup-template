/**
 * @typedef {Object} Slide
 */

/**
 * Callback for initialization/destruction
 * @callback LifecycleCallback
 * @returns {void}
 */

/**
 * Callback for navigation completion
 * @callback NavigationCompleteCallback
 * @returns {void}
 */

/**
 * @callback SlideEvent
 * @param {Slide} slide - The slide element involved in the event
 * @param {number} index - The index of the slide involved in the event
 * @returns {void}
 */

/**
 * @callback SlideChangeEvent
 * @param {number} index - The index of the active slide
 * @returns {void}
 */

/**
 * @typedef {Object} GoToSlideParams
 * @property {number} slideIndex - The index of the slide to navigate to
 * @property {NavigationCompleteCallback} [onComplete] - Callback to execute after navigation is complete
 */

/**
 * @typedef {Object} ScrollSliderConfig
 * @property {Slide[]} slides - Array of slide elements to animate
 * @property {number} [swipeDelay=800] - Delay in ms before the next swipe is allowed
 * @property {number} pinLength - Length of the scroll trigger pin (in pixels)
 * @property {HTMLElement} scrollTrackWrapper - Wrapper element for the scroll track (used for pinning)
 * @property {HTMLElement} scrollStickyTarget - Target element that becomes sticky during scroll (used for pinning)
 * @property {HTMLElement} [mouseEventTarget] - Element to attach mouse/touch event listeners for swipe gestures (defaults to scrollStickyTarget)
 * @property {string} [viewportTrigger='top'] - Viewport position for scroll trigger start/end
 * @property {number} [anticipatePin=1] - Distance to anticipate pin (in pixels)
 * @property {boolean} [scrub=true] - Whether to enable scrub animation
 * @property {boolean} [snapScrolling=true] - Whether to enable scrub animation
 * @property {SlideChangeEvent} [onSlideChange] - Callback for when the active slide changes
 * @property {SlideEvent} [onSlideEnter] - Callback for when a slide enters the viewport (forward scroll)
 * @property {SlideEvent} [onSlideEnterBack] - Callback for when a slide enters the viewport (backward scroll)
 * @property {SlideEvent} [onSlideLeave] - Callback for when a slide leaves the viewport (forward scroll)
 * @property {SlideEvent} [onSlideLeaveBack] - Callback for when a slide leaves the viewport (backward scroll)
 * @property {LifecycleCallback} [onInit] - Callback for when the scroll slider is initialized
 * @property {LifecycleCallback} [onDestroy] - Callback for when the scroll slider is destroyed
 * @property {Number} [scrollSpaceTop] - The top distance during which the slider will not scroll when entering/exiting. Additional indentation for implementing incoming or outgoing animations.
 * @property {Number} [scrollSpaceBottom] - The bottom distance during which the slider will not scroll when entering/exiting. Additional indentation for implementing incoming or outgoing animations.
 */

/**
 * @typedef {Object} ScrollSliderInstance
 * @property {LifecycleCallback} destroy - Destroy the scroll slider and clean up all resources
 * @property {LifecycleCallback} revert - Revert the scroll slider to its initial state
 * @property {(params: GoToSlideParams) => void} goToSlide - Navigate to a specific slide
 * @property {() => number} getActiveIndex - Get the index of the currently active slide
 */
