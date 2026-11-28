<?php
/**
 * Team: a heading and a grid of people.
 *
 * Each person is a block of its own (gcb/team-member). The <Repeater> marker says where they go, which block a
 * person is, and how few and how many there can be. WordPress won't save a page outside those limits.
 *
 * @var array $attributes The block's field values.
 */

$heading = (string) ( $attributes['heading'] ?? '' );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'team-block' ) ); ?>>
	<?php if ( '' !== $heading ) : ?>
		<h2 class="team-block__heading" data-gcb-field="heading" data-gcb-field-type="text"><?php echo esc_html( $heading ); ?></h2>
	<?php endif; ?>
	<div class="team-block__grid">
		<Repeater
			allowedBlocks='["gcb/team-member"]'
			addButtonLabel="Add person"
			min="1"
			max="12"
			defaultChildren="3"
			editLayout="grid"
		/>
	</div>
</section>
