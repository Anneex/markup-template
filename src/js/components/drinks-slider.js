import Swiper from 'swiper';
import { Navigation } from 'swiper/modules';

const initDrinksSlider = () => {
	const el = document.querySelector('.drinks__slider');
	if (!el) return;

	new Swiper(el, {
		modules: [Navigation],
		slidesPerView: 'auto',
		spaceBetween: 32,
		navigation: {
			prevEl: '.swiper__button_prev',
			nextEl: '.swiper__button_next',
		},
	});
};

export { initDrinksSlider };
