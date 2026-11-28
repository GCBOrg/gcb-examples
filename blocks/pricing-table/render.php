<?php
/**
 * Pricing table: a heading, an intro and up to four plans.
 *
 * Each plan is a block of its own (gcb/pricing-plan). The <Repeater> marker says where the plans go, which block
 * a plan is, and how few and how many there can be. WordPress won't save a page outside those limits.
 *
 * @var array $attributes The block's field values.
 */

$heading = (string) ( $attributes['heading'] ?? '' );
$intro   = (string) ( $attributes['intro'] ?? '' );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'pricing-table' ) ); ?>>
	<?php if ( '' !== $heading ) : ?>
		<h2 class="pricing-table__heading" data-gcb-field="heading" data-gcb-field-type="text"><?php echo esc_html( $heading ); ?></h2>
	<?php endif; ?>
	<?php if ( '' !== $intro ) : ?>
		<p class="pricing-table__intro" data-gcb-field="intro" data-gcb-field-type="textarea"><?php echo esc_html( $intro ); ?></p>
	<?php endif; ?>
	<div class="pricing-table__plans">
		<Repeater
			allowedBlocks='["gcb/pricing-plan"]'
			addButtonLabel="Add plan"
			min="1"
			max="4"
			defaultChildren="3"
			editLayout="grid"
		/>
	</div>
</section>
