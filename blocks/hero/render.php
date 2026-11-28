<?php
/**
 * Hero: an eyebrow, a heading, an intro, a button and a photo.
 *
 * Everything marked data-gcb-field is edited where it sits on the page: the words and the button's label are
 * typed, the button's address is set from the Link button in the block toolbar, and the photo is swapped from
 * the Photo button there.
 *
 * @var array $attributes The block's field values.
 */

// A field that stores an object (a link, an image) can arrive as an object or an array.
$as_array = static function ( $value ) {
	return is_object( $value ) ? json_decode( wp_json_encode( $value ), true ) : (array) $value;
};

$button = $as_array( $attributes['button'] ?? array() );
$photo  = $as_array( $attributes['photo'] ?? array() );
$focal  = $as_array( $photo['focalPoint'] ?? array() ) + array( 'x' => 0.5, 'y' => 0.5 );
$place  = round( (float) $focal['x'] * 100 ) . '% ' . round( (float) $focal['y'] * 100 ) . '%';
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'hero-block' ) ); ?>>
	<div class="hero-block__words">
		<p class="hero-block__eyebrow" data-gcb-field="eyebrow" data-gcb-field-type="text"><?php echo esc_html( $attributes['eyebrow'] ?? '' ); ?></p>
		<h1 class="hero-block__heading" data-gcb-field="heading" data-gcb-field-type="text"><?php echo esc_html( $attributes['heading'] ?? '' ); ?></h1>
		<p class="hero-block__intro" data-gcb-field="intro" data-gcb-field-type="textarea"><?php echo esc_html( $attributes['intro'] ?? '' ); ?></p>
		<?php if ( ! empty( $button['text'] ) ) : ?>
			<a class="hero-block__button" data-gcb-field="button" data-gcb-field-type="url" href="<?php echo esc_url( $button['url'] ?? '#' ); ?>"<?php echo ! empty( $button['opensInNewTab'] ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( $button['text'] ); ?></a>
		<?php endif; ?>
	</div>
	<div class="hero-block__photo">
		<?php if ( ! empty( $photo['url'] ) ) : ?>
			<img data-gcb-field="photo" data-gcb-field-type="image" src="<?php echo esc_url( $photo['url'] ); ?>" alt="<?php echo esc_attr( $photo['alt'] ?? '' ); ?>" style="object-position:<?php echo esc_attr( $place ); ?>">
		<?php endif; ?>
	</div>
</section>
