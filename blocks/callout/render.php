<?php
/**
 * Callout: a heading and a short message in a box, in one of three tones.
 *
 * The heading and the text are marked data-gcb-field, so they are typed where they sit on the page.
 * Tone has no marker, so it appears in the block's sidebar.
 *
 * @var array $attributes The block's field values.
 */

$tones = array( 'note', 'tip', 'warning' );
$tone  = in_array( $attributes['tone'] ?? '', $tones, true ) ? $attributes['tone'] : 'note';
?>
<aside <?php echo get_block_wrapper_attributes( array( 'class' => 'callout callout--' . $tone ) ); ?>>
	<p class="callout__heading" data-gcb-field="heading" data-gcb-field-type="text"><?php echo esc_html( $attributes['heading'] ?? '' ); ?></p>
	<p class="callout__text" data-gcb-field="text" data-gcb-field-type="textarea"><?php echo esc_html( $attributes['text'] ?? '' ); ?></p>
</aside>
