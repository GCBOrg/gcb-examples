<?php
/**
 * Logo strip: a heading and a row of logos.
 *
 * The heading is typed on the page. The logos are rows of a repeater field, kept in the sidebar: each row is a
 * picture from the media library and, if you give it one, an address the logo links to. A logo is always shown
 * whole, and its Scale (80 to 125 per cent) evens out one that reads small or large beside the others.
 *
 * @var array $attributes The block's field values.
 */

// A field that stores an object (an image) can arrive as an object or an array.
$as_array = static function ( $value ) {
	return is_object( $value ) ? json_decode( wp_json_encode( $value ), true ) : (array) $value;
};

$heading = (string) ( $attributes['heading'] ?? '' );
$logos   = array();

foreach ( (array) ( $attributes['logos'] ?? array() ) as $row ) {
	$row  = $as_array( $row );
	$logo = $as_array( $row['logo'] ?? array() );
	if ( ! empty( $logo['url'] ) ) {
		$logos[] = array(
			'url'    => $logo['url'],
			// A linked logo needs a name, so fall back to the picture's title.
			'alt'    => (string) ( ( $logo['alt'] ?? '' ) ?: ( $logo['title'] ?? '' ) ),
			'width'  => (int) ( $logo['width'] ?? 0 ),
			'height' => (int) ( $logo['height'] ?? 0 ),
			'scale'  => max( 80, min( 125, (float) ( $logo['scale'] ?? 100 ) ) ) / 100,
			// esc_url() empties an address it won't allow, and then the logo isn't linked.
			'link'   => esc_url( trim( (string) ( $row['link'] ?? '' ) ) ),
		);
	}
}

// The editor draws its preview through the REST API. There, an empty strip says what to do next.
$in_editor = ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_admin();

if ( ! $logos && ! $in_editor ) {
	return;
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'logo-strip' ) ); ?>>
	<?php if ( '' !== $heading ) : ?>
		<p class="logo-strip__heading" data-gcb-field="heading" data-gcb-field-type="text"><?php echo esc_html( $heading ); ?></p>
	<?php endif; ?>
	<?php if ( $logos ) : ?>
		<ul class="logo-strip__list" role="list">
			<?php foreach ( $logos as $logo ) : ?>
				<li class="logo-strip__item" style="--logo-scale:<?php echo esc_attr( $logo['scale'] ); ?>">
					<?php if ( '' !== $logo['link'] ) : ?>
						<a href="<?php echo esc_url( $logo['link'] ); ?>">
					<?php endif; ?>
					<img src="<?php echo esc_url( $logo['url'] ); ?>" alt="<?php echo esc_attr( $logo['alt'] ); ?>"<?php echo $logo['width'] && $logo['height'] ? ' width="' . esc_attr( $logo['width'] ) . '" height="' . esc_attr( $logo['height'] ) . '"' : ''; ?> loading="lazy">
					<?php if ( '' !== $logo['link'] ) : ?>
						</a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p class="logo-strip__empty"><?php esc_html_e( 'Add logos in the sidebar.', 'default' ); ?></p>
	<?php endif; ?>
</section>
