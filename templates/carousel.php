<?php
/**
 * Carousel HTML template.
 *
 * Variables available from PCO_Shortcode::render():
 *   $carousel_id     – unique HTML id for this carousel instance
 *   $events          – array of normalised event data
 *   $autoplay        – bool
 *   $autoplay_speed  – int (ms)
 *
 * @package PCO_Events_Carousel
 */

defined( 'ABSPATH' ) || exit;
?>
<div
	class="pco-carousel-wrapper"
	id="<?php echo esc_attr( $carousel_id ); ?>"
	data-autoplay="<?php echo $autoplay ? 'true' : 'false'; ?>"
	data-autoplay-speed="<?php echo esc_attr( $autoplay_speed ); ?>"
	role="region"
	aria-label="<?php esc_attr_e( 'Upcoming Events', 'pco-events-carousel' ); ?>"
>
	<!-- Track -->
	<div class="pco-carousel-track-outer" aria-live="polite">
		<ul class="pco-carousel-track" role="list">
			<?php foreach ( $events as $index => $event ) :
				$has_image  = ! empty( $event['image_url'] );
				$has_link   = ! empty( $event['church_center_url'] );
				$item_label = sprintf(
					/* translators: 1: slide number 2: total slides */
					__( 'Slide %1$d of %2$d', 'pco-events-carousel' ),
					$index + 1,
					count( $events )
				);
			?>
			<li
				class="pco-carousel-slide<?php echo $index === 0 ? ' is-active' : ''; ?>"
				role="listitem"
				aria-label="<?php echo esc_attr( $item_label ); ?>"
				aria-hidden="<?php echo $index === 0 ? 'false' : 'true'; ?>"
			>
				<?php if ( $has_link ) : ?>
				<a
					href="<?php echo esc_url( $event['church_center_url'] ); ?>"
					target="_blank"
					rel="noopener noreferrer"
					class="pco-carousel-link"
					aria-label="<?php echo esc_attr( sprintf(
						/* translators: %s event name */
						__( 'View %s on Church Center (opens in new tab)', 'pco-events-carousel' ),
						$event['name']
					) ); ?>"
				>
				<?php endif; ?>

					<div class="pco-carousel-image-wrap">
						<?php if ( $has_image ) : ?>
							<img
								src="<?php echo esc_url( $event['image_url'] ); ?>"
								alt="<?php echo esc_attr( $event['name'] ); ?>"
								class="pco-carousel-image"
								loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>"
							/>
						<?php else : ?>
							<div class="pco-carousel-image pco-carousel-image--placeholder" aria-hidden="true">
								<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="64" height="64" aria-hidden="true">
									<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
									<circle cx="8.5" cy="8.5" r="1.5"/>
									<polyline points="21 15 16 10 5 21"/>
								</svg>
							</div>
						<?php endif; ?>
					</div>

					<div class="pco-carousel-caption">
						<h3 class="pco-carousel-title"><?php echo esc_html( $event['name'] ); ?></h3>
						<?php if ( ! empty( $event['next_start_display'] ) ) : ?>
							<p class="pco-carousel-date">
								<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="14" height="14" aria-hidden="true">
									<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
									<line x1="16" y1="2" x2="16" y2="6"/>
									<line x1="8" y1="2" x2="8" y2="6"/>
									<line x1="3" y1="10" x2="21" y2="10"/>
								</svg>
								<?php echo esc_html( $event['next_start_display'] ); ?>
							</p>
						<?php endif; ?>
						<?php if ( ! empty( $event['summary'] ) && $show_summary ) : ?>
							<p class="pco-carousel-summary"><?php echo esc_html( $event['summary'] ); ?></p>
						<?php endif; ?>
					</div>

				<?php if ( $has_link ) : ?>
				</a>
				<?php endif; ?>
			</li>
			<?php endforeach; ?>
		</ul>
	</div><!-- /.pco-carousel-track-outer -->

	<?php if ( count( $events ) > 1 ) : ?>

	<!-- Prev / Next buttons -->
	<button
		class="pco-carousel-btn pco-carousel-btn--prev"
		type="button"
		aria-label="<?php esc_attr_e( 'Previous event', 'pco-events-carousel' ); ?>"
	>
		<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" aria-hidden="true">
			<polyline points="15 18 9 12 15 6"/>
		</svg>
	</button>

	<button
		class="pco-carousel-btn pco-carousel-btn--next"
		type="button"
		aria-label="<?php esc_attr_e( 'Next event', 'pco-events-carousel' ); ?>"
	>
		<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" aria-hidden="true">
			<polyline points="9 18 15 12 9 6"/>
		</svg>
	</button>

	<!-- Dot navigation -->
	<div class="pco-carousel-dots" role="tablist" aria-label="<?php esc_attr_e( 'Event slides', 'pco-events-carousel' ); ?>">
		<?php foreach ( $events as $index => $event ) : ?>
		<button
			class="pco-carousel-dot<?php echo $index === 0 ? ' is-active' : ''; ?>"
			type="button"
			role="tab"
			aria-selected="<?php echo $index === 0 ? 'true' : 'false'; ?>"
			aria-label="<?php echo esc_attr( sprintf(
				/* translators: 1: slide number 2: event name */
				__( 'Go to slide %1$d: %2$s', 'pco-events-carousel' ),
				$index + 1,
				$event['name']
			) ); ?>"
			data-index="<?php echo esc_attr( $index ); ?>"
		></button>
		<?php endforeach; ?>
	</div>

	<?php endif; ?>
</div><!-- /.pco-carousel-wrapper -->
