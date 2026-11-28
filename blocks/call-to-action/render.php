<?php
/**
 * Call to action: a heading, a line of text and one or two buttons, in one of three tones.
 *
 * The heading, the text and each button's label are typed on the page. The second button is printed only when
 * it has a label. Tone has no marker, so it is a setting in the block's sidebar.
 *
 * @var array $attributes The block's field values.
 */

// A field that stores an object (a link) can arrive as an object or an array.
$as_array = static function ( $value ) {
	return is_object( $value ) ? json_decode( wp_json_encode( $value ), true ) : (array) $value;
};

$tones   = array( 'dark', 'light', 'accent' );
$tone    = in_array( $attributes['tone'] ?? '', $tones, true ) ? $attributes['tone'] : 'dark';
$text    = (string) ( $attributes['text'] ?? '' );
$buttons = array(
	'button'       => $as_array( $attributes['button'] ?? array() ),
	'secondButton' => $as_array( $attributes['secondButton'] ?? array() ),
);
$buttons = array_filter(
	$buttons,
	static function ( $button ) {
		return ! empty( $button['text'] );
	}
);
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'call-to-action call-to-action--' . $tone ) ); ?>>
	<h2 class="call-to-action__heading" data-gcb-field="heading" data-gcb-field-type="text"><?php echo esc_html( $attributes['heading'] ?? '' ); ?></h2>
	<?php if ( '' !== $text ) : ?>
		<p class="call-to-action__text" data-gcb-field="text" data-gcb-field-type="textarea"><?php echo esc_html( $text ); ?></p>
	<?php endif; ?>
	<?php if ( $buttons ) : ?>
		<p class="call-to-action__buttons">
			<?php foreach ( $buttons as $key => $button ) : ?>
				<a class="call-to-action__button<?php echo 'secondButton' === $key ? ' call-to-action__button--second' : ''; ?>" data-gcb-field="<?php echo esc_attr( $key ); ?>" data-gcb-field-type="url" href="<?php echo esc_url( $button['url'] ?? '#' ); ?>"<?php echo ! empty( $button['opensInNewTab'] ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( $button['text'] ); ?></a>
			<?php endforeach; ?>
		</p>
	<?php endif; ?>
</section>
