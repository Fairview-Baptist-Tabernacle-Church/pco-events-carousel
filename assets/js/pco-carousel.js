/**
 * PCO Events Carousel – vanilla-JS carousel logic.
 *
 * Features:
 *  - Slide by translating the track (GPU-accelerated, no reflows)
 *  - Prev / Next buttons
 *  - Dot navigation
 *  - Optional autoplay (pauses on hover / focus, resumes on leave)
 *  - Touch / swipe support
 *  - Keyboard navigation (← / →) when focus is inside the carousel
 *  - Infinite loop
 *  - Multiple carousel instances on one page
 *  - Respects prefers-reduced-motion
 */
( function () {
	'use strict';

	const ACTIVE_CLASS = 'is-active';
	const prefersReducedMotion =
		window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	// -------------------------------------------------------------------------
	// Initialise every carousel on the page
	// -------------------------------------------------------------------------

	function init() {
		document
			.querySelectorAll( '.pco-carousel-wrapper' )
			.forEach( initCarousel );
	}

	// -------------------------------------------------------------------------
	// Per-carousel initialisation
	// -------------------------------------------------------------------------

	function initCarousel( wrapper ) {
		const track  = wrapper.querySelector( '.pco-carousel-track' );
		const slides = Array.from( wrapper.querySelectorAll( '.pco-carousel-slide' ) );
		const dots   = Array.from( wrapper.querySelectorAll( '.pco-carousel-dot' ) );
		const btnPrev = wrapper.querySelector( '.pco-carousel-btn--prev' );
		const btnNext = wrapper.querySelector( '.pco-carousel-btn--next' );

		if ( ! track || slides.length === 0 ) return;

		const total    = slides.length;
		let   current  = 0;
		let   autoplayTimer = null;
		let   isAnimating   = false;

		// Read config from data attributes.
		const autoplayEnabled = wrapper.dataset.autoplay === 'true';
		const autoplaySpeed   = parseInt( wrapper.dataset.autoplaySpeed, 10 ) || 5000;

		// ------------------------------------------------------------------
		// Slide to a given index
		// ------------------------------------------------------------------

		function goTo( index, { fromUser = false } = {} ) {
			if ( isAnimating && ! prefersReducedMotion ) return;

			// Wrap around for infinite loop.
			const next = ( ( index % total ) + total ) % total;

			if ( next === current && fromUser ) return;

			isAnimating = true;

			// Move the track.
			track.style.transform = `translateX(-${ next * 100 }%)`;

			// Update aria / classes on slides.
			slides[ current ].classList.remove( ACTIVE_CLASS );
			slides[ current ].setAttribute( 'aria-hidden', 'true' );

			slides[ next ].classList.add( ACTIVE_CLASS );
			slides[ next ].setAttribute( 'aria-hidden', 'false' );

			// Update dots.
			if ( dots[ current ] ) {
				dots[ current ].classList.remove( ACTIVE_CLASS );
				dots[ current ].setAttribute( 'aria-selected', 'false' );
			}
			if ( dots[ next ] ) {
				dots[ next ].classList.add( ACTIVE_CLASS );
				dots[ next ].setAttribute( 'aria-selected', 'true' );
			}

			current = next;

			// Reset animation lock after transition.
			if ( prefersReducedMotion ) {
				isAnimating = false;
			} else {
				const onTransitionEnd = () => {
					isAnimating = false;
					track.removeEventListener( 'transitionend', onTransitionEnd );
				};
				track.addEventListener( 'transitionend', onTransitionEnd, { once: true } );

				// Safety-net: clear the lock after 1 s if transitionend never fires.
				setTimeout( () => { isAnimating = false; }, 1000 );
			}
		}

		function next() { goTo( current + 1, { fromUser: true } ); }
		function prev() { goTo( current - 1, { fromUser: true } ); }

		// ------------------------------------------------------------------
		// Autoplay
		// ------------------------------------------------------------------

		function startAutoplay() {
			if ( ! autoplayEnabled || total < 2 ) return;
			stopAutoplay();
			autoplayTimer = setInterval( () => { goTo( current + 1 ); }, autoplaySpeed );
		}

		function stopAutoplay() {
			if ( autoplayTimer ) {
				clearInterval( autoplayTimer );
				autoplayTimer = null;
			}
		}

		// Pause on hover / focus-within, resume on leave.
		wrapper.addEventListener( 'mouseenter', stopAutoplay );
		wrapper.addEventListener( 'focusin',    stopAutoplay );
		wrapper.addEventListener( 'mouseleave', startAutoplay );
		wrapper.addEventListener( 'focusout',   ( e ) => {
			// Only resume if focus has truly left the wrapper.
			if ( ! wrapper.contains( e.relatedTarget ) ) {
				startAutoplay();
			}
		} );

		// ------------------------------------------------------------------
		// Button handlers
		// ------------------------------------------------------------------

		if ( btnPrev ) {
			btnPrev.addEventListener( 'click', () => { prev(); } );
		}
		if ( btnNext ) {
			btnNext.addEventListener( 'click', () => { next(); } );
		}

		// ------------------------------------------------------------------
		// Dot handlers
		// ------------------------------------------------------------------

		dots.forEach( ( dot, i ) => {
			dot.addEventListener( 'click', () => { goTo( i, { fromUser: true } ); } );
		} );

		// ------------------------------------------------------------------
		// Keyboard navigation (only when focus is inside this wrapper)
		// ------------------------------------------------------------------

		wrapper.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'ArrowLeft'  ) { prev(); stopAutoplay(); }
			if ( e.key === 'ArrowRight' ) { next(); stopAutoplay(); }
		} );

		// ------------------------------------------------------------------
		// Touch / swipe support
		// ------------------------------------------------------------------

		let touchStartX = 0;
		let touchStartY = 0;
		let isDragging  = false;

		wrapper.addEventListener( 'touchstart', ( e ) => {
			touchStartX = e.touches[ 0 ].clientX;
			touchStartY = e.touches[ 0 ].clientY;
			isDragging  = true;
		}, { passive: true } );

		wrapper.addEventListener( 'touchend', ( e ) => {
			if ( ! isDragging ) return;
			isDragging = false;

			const dx = e.changedTouches[ 0 ].clientX - touchStartX;
			const dy = e.changedTouches[ 0 ].clientY - touchStartY;

			// Only treat as a horizontal swipe if horizontal motion dominates.
			if ( Math.abs( dx ) > Math.abs( dy ) && Math.abs( dx ) > 40 ) {
				if ( dx < 0 ) { next(); } else { prev(); }
			}
		}, { passive: true } );

		// ------------------------------------------------------------------
		// Bootstrap
		// ------------------------------------------------------------------

		// Ensure the track starts at position 0 without a transition flash.
		track.style.transition = 'none';
		track.style.transform  = 'translateX(0)';
		// Re-enable transitions on the next paint.
		requestAnimationFrame( () => {
			requestAnimationFrame( () => {
				track.style.transition = '';
			} );
		} );

		startAutoplay();
	}

	// -------------------------------------------------------------------------
	// Boot when DOM is ready
	// -------------------------------------------------------------------------

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}

} )();
