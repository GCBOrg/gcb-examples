<?php
/**
 * Post grid: a heading and a card for each of the latest posts.
 *
 * The heading is typed on the page. How many posts, which category and how many columns are settings in the
 * sidebar. The posts come from an ordinary WordPress query, so a new post appears here when it is published.
 *
 * @var array $attributes The block's field values.
 */

// A field that stores an object (a taxonomy choice) can arrive as an object or an array.
$as_array = static function ( $value ) {
	return is_object( $value ) ? json_decode( wp_json_encode( $value ), true ) : (array) $value;
};

$heading  = (string) ( $attributes['heading'] ?? '' );
$count    = max( 1, min( 12, (int) ( $attributes['count'] ?? 3 ) ) );
$columns  = max( 2, min( 4, (int) ( $attributes['columns'] ?? 3 ) ) );
$category = $as_array( $attributes['category'] ?? array() );
$term_ids = array_filter( array_map( 'absint', (array) ( $category['ids'] ?? array() ) ) );

$query = array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'posts_per_page'      => $count,
	'ignore_sticky_posts' => true,
	'no_found_rows'       => true,
);
if ( $term_ids ) {
	$query['category__in'] = $term_ids;
}
// On a single post, leave that post out of its own grid.
if ( is_singular( 'post' ) ) {
	$query['post__not_in'] = array( get_queried_object_id() );
}
$posts = get_posts( $query );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'post-grid', 'style' => '--post-grid-columns:' . $columns ) ); ?>>
	<?php if ( '' !== $heading ) : ?>
		<h2 class="post-grid__heading" data-gcb-field="heading" data-gcb-field-type="text"><?php echo esc_html( $heading ); ?></h2>
	<?php endif; ?>

	<?php if ( $posts ) : ?>
		<ul class="post-grid__list" role="list">
			<?php foreach ( $posts as $item ) : ?>
				<li class="post-grid__card">
					<?php if ( has_post_thumbnail( $item ) ) : ?>
						<div class="post-grid__picture">
							<?php echo get_the_post_thumbnail( $item, 'medium_large', array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
						</div>
					<?php endif; ?>
					<div class="post-grid__words">
						<time class="post-grid__date" datetime="<?php echo esc_attr( get_the_date( 'c', $item ) ); ?>"><?php echo esc_html( get_the_date( '', $item ) ); ?></time>
						<h3 class="post-grid__title"><a href="<?php echo esc_url( get_permalink( $item ) ); ?>"><?php echo esc_html( get_the_title( $item ) ); ?></a></h3>
						<p class="post-grid__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt( $item ), 24 ) ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p class="post-grid__none"><?php esc_html_e( 'No posts to show yet.', 'default' ); ?></p>
	<?php endif; ?>
</section>
