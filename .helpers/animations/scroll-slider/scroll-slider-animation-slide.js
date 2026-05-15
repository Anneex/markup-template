export class ScrollSliderAnimationSlide {
	constructor({ index, onEnter, onLeave, onEnterBack, onLeaveBack, debug = false }) {
		this.index = index;
		this.onEnter = onEnter;
		this.onLeave = onLeave;
		this.onEnterBack = onEnterBack;
		this.onLeaveBack = onLeaveBack;
		this.debug = debug;
	}

	enterSlide(direction) {
		if (direction > 0) {
			if (this.debug)
				console.log(`%c[AnimSlide:${this.index}] enterSlide FORWARD → onEnter`, 'color: #8BC34A');
			this.onEnter?.(this);
		} else {
			if (this.debug)
				console.log(`%c[AnimSlide:${this.index}] enterSlide BACKWARD → onEnterBack`, 'color: #8BC34A');
			this.onEnterBack?.(this);
		}
	}

	leaveSlide(direction) {
		if (direction > 0) {
			if (this.debug)
				console.log(`%c[AnimSlide:${this.index}] leaveSlide FORWARD → onLeave`, 'color: #FF5722');
			this.onLeave?.(this);
		} else {
			if (this.debug)
				console.log(`%c[AnimSlide:${this.index}] leaveSlide BACKWARD → onLeaveBack`, 'color: #FF5722');
			this.onLeaveBack?.(this);
		}
	}
}
