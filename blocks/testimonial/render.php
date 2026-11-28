<?php
/**
 * Testimonial: a quote, who said it and their role, with a photo if there is one.
 *
 * The quote, the name and the role are marked data-gcb-field, so they are typed where they sit on the page.
 * The photo is optional: with none chosen, no <img> is printed and the name stands on its own.
 *
 * @var array $attributes The block's field values.
 */

// A field that stores an object (an image) can arrive as an object or an array.
$as_array = static function ( $value ) {
	return is_object( $value ) ? json_decode( wp_json_encode( $value ), true ) : (array) $value;
};

$photo = $as_array( $attributes['photo'] ?? array() );
$focal = $as_array( $photo['focalPoint'] ?? array() ) + array( 'x' => 0.5, 'y' => 0.5 );
$place = round( (float) $focal['x'] * 100 ) . '% ' . round( (float) $focal['y'] * 100 ) . '%';
$role  = (string) ( $attributes['role'] ?? '' );
?>
<figure <?php echo get_block_wrapper_attributes( array( 'class' => 'testimonial-block' ) ); ?>>
	<blockquote class="testimonial-block__quote">
		<p data-gcb-field="quote" data-gcb-field-type="textarea"><?php echo nl2br( esc_html( $attributes['quote'] ?? '' ) ); ?></p>
	</blockquote>
	<figcaption class="testimonial-block__by">
		<?php if ( ! empty( $photo['url'] ) ) : ?>
			<img class="testimonial-block__photo" data-gcb-field="photo" data-gcb-field-type="image" src="<?php echo esc_url( $photo['url'] ); ?>" alt="<?php echo esc_attr( $photo['alt'] ?? '' ); ?>" width="56" height="56" loading="lazy" style="object-position:<?php echo esc_attr( $place ); ?>">
		<?php endif; ?>
		<span class="testimonial-block__who">
			<span class="testimonial-block__name" data-gcb-field="name" data-gcb-field-type="text"><?php echo esc_html( $attributes['name'] ?? '' ); ?></span>
			<?php if ( '' !== $role ) : ?>
				<span class="testimonial-block__role" data-gcb-field="role" data-gcb-field-type="text"><?php echo esc_html( $role ); ?></span>
			<?php endif; ?>
		</span>
	</figcaption>
</figure>
