<?php
/**
 * Store locator: a heading, an intro and a list of stores, with a search box that filters the list.
 *
 * The heading, the intro and each store's name are typed on the page in the editor (the data-gcb-field
 * attributes). The stores are rows of a repeater field, kept in the sidebar.
 *
 * @var array $attributes The block's field values.
 */

$heading = (string) ( $attributes['heading'] ?? '' );
$intro   = (string) ( $attributes['intro'] ?? '' );
$stores  = (array) ( $attributes['stores'] ?? array() );
$id      = wp_unique_id( 'store-search-' );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'store-locator' ) ); ?>>
	<h2 class="store-locator__heading" data-gcb-field="heading" data-gcb-field-type="text"><?php echo esc_html( $heading ); ?></h2>

	<?php if ( '' !== $intro ) : ?>
		<p class="store-locator__intro" data-gcb-field="intro" data-gcb-field-type="textarea"><?php echo esc_html( $intro ); ?></p>
	<?php endif; ?>

	<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Search by suburb or postcode', 'default' ); ?></label>
	<input class="store-locator__search" id="<?php echo esc_attr( $id ); ?>" type="search" placeholder="<?php esc_attr_e( 'Suburb or postcode', 'default' ); ?>" autocomplete="off">

	<ul class="store-locator__list" role="list">
		<?php
		foreach ( $stores as $i => $row ) :
			$row    = (array) $row;
			$row_id = (string) ( $row['_id'] ?? $i );
			$name   = (string) ( $row['name'] ?? '' );
			$phone  = (string) ( $row['phone'] ?? '' );
			$where  = trim( implode( ', ', array_filter( array( $row['address'] ?? '', $row['suburb'] ?? '' ) ) ) . ' ' . ( $row['postcode'] ?? '' ) );
			$search = strtolower( $name . ' ' . $where );
			?>
			<li class="store-locator__store" data-store-search="<?php echo esc_attr( $search ); ?>">
				<h3 class="store-locator__name" data-gcb-field="stores" data-gcb-row="<?php echo esc_attr( $row_id ); ?>" data-gcb-subfield="name" data-gcb-field-type="text"><?php echo esc_html( $name ); ?></h3>
				<?php if ( '' !== $where ) : ?>
					<p class="store-locator__where"><?php echo esc_html( $where ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $row['hours'] ) ) : ?>
					<p class="store-locator__hours"><?php echo esc_html( $row['hours'] ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $phone ) : ?>
					<p class="store-locator__phone"><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></p>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<p class="store-locator__none" hidden><?php esc_html_e( 'No stores match that search.', 'default' ); ?></p>
</section>
