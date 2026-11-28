<?php
/**
 * Plan: one card on the Pricing table block.
 *
 * The name, the price, the period, each feature and the button's label are typed on the page. The features are
 * rows of a repeater field, ten at most. Featured is a switch in the sidebar: it adds the is-featured class and
 * shows the badge.
 *
 * @var array $attributes The block's field values.
 */

// A field that stores an object (a link) can arrive as an object or an array.
$as_array = static function ( $value ) {
	return is_object( $value ) ? json_decode( wp_json_encode( $value ), true ) : (array) $value;
};

$button   = $as_array( $attributes['button'] ?? array() );
$features = (array) ( $attributes['features'] ?? array() );
$featured = ! empty( $attributes['featured'] );
$badge    = (string) ( $attributes['badge'] ?? '' );
$period   = (string) ( $attributes['period'] ?? '' );
?>
<article <?php echo get_block_wrapper_attributes( array( 'class' => 'pricing-plan' . ( $featured ? ' is-featured' : '' ) ) ); ?>>
	<?php if ( $featured && '' !== $badge ) : ?>
		<p class="pricing-plan__badge" data-gcb-field="badge" data-gcb-field-type="text"><?php echo esc_html( $badge ); ?></p>
	<?php endif; ?>
	<h3 class="pricing-plan__name" data-gcb-field="name" data-gcb-field-type="text"><?php echo esc_html( $attributes['name'] ?? '' ); ?></h3>
	<p class="pricing-plan__cost">
		<span class="pricing-plan__price" data-gcb-field="price" data-gcb-field-type="text"><?php echo esc_html( $attributes['price'] ?? '' ); ?></span>
		<?php if ( '' !== $period ) : ?>
			<span class="pricing-plan__period" data-gcb-field="period" data-gcb-field-type="text"><?php echo esc_html( $period ); ?></span>
		<?php endif; ?>
	</p>
	<?php if ( $features ) : ?>
		<ul class="pricing-plan__features" role="list">
			<?php
			foreach ( $features as $i => $row ) :
				$row    = (array) $row;
				$row_id = (string) ( $row['_id'] ?? $i );
				?>
				<li data-gcb-field="features" data-gcb-row="<?php echo esc_attr( $row_id ); ?>" data-gcb-subfield="text" data-gcb-field-type="text"><?php echo esc_html( $row['text'] ?? '' ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php if ( ! empty( $button['text'] ) ) : ?>
		<a class="pricing-plan__button" data-gcb-field="button" data-gcb-field-type="url" href="<?php echo esc_url( $button['url'] ?? '#' ); ?>"<?php echo ! empty( $button['opensInNewTab'] ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( $button['text'] ); ?></a>
	<?php endif; ?>
</article>
