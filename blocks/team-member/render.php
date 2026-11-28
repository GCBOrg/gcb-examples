<?php
/**
 * Person: one card on the Team block.
 *
 * The name and the role are typed on the page. The photo opens the media library and takes a focal point.
 * The links are rows in the sidebar, three at most.
 *
 * @var array $attributes The block's field values.
 */

$as_array = static function ( $value ) {
	return is_object( $value ) ? json_decode( wp_json_encode( $value ), true ) : (array) $value;
};

$photo = $as_array( $attributes['photo'] ?? array() );
$focal = $as_array( $photo['focalPoint'] ?? array() ) + array( 'x' => 0.5, 'y' => 0.5 );
$place = round( (float) $focal['x'] * 100 ) . '% ' . round( (float) $focal['y'] * 100 ) . '%';
$links = (array) ( $attributes['links'] ?? array() );
?>
<article <?php echo get_block_wrapper_attributes( array( 'class' => 'team-member' ) ); ?>>
	<div class="team-member__photo">
		<?php if ( ! empty( $photo['url'] ) ) : ?>
			<img data-gcb-field="photo" data-gcb-field-type="image" src="<?php echo esc_url( $photo['url'] ); ?>" alt="<?php echo esc_attr( $photo['alt'] ?? '' ); ?>" style="object-position:<?php echo esc_attr( $place ); ?>">
		<?php endif; ?>
	</div>
	<h3 class="team-member__name" data-gcb-field="name" data-gcb-field-type="text"><?php echo esc_html( $attributes['name'] ?? '' ); ?></h3>
	<p class="team-member__role" data-gcb-field="role" data-gcb-field-type="text"><?php echo esc_html( $attributes['role'] ?? '' ); ?></p>
	<?php if ( $links ) : ?>
		<ul class="team-member__links" role="list">
			<?php
			foreach ( $links as $row ) :
				$row = (array) $row;
				if ( empty( $row['url'] ) || empty( $row['label'] ) ) {
					continue;
				}
				?>
				<li><a href="<?php echo esc_url( $row['url'] ); ?>"><?php echo esc_html( $row['label'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</article>
