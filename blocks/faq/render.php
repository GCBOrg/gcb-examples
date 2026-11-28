<?php
/**
 * FAQ: a heading and a list of questions, each a native <details> that opens and closes with no script.
 *
 * The heading is typed on the page. The questions are rows of a repeater field, kept in the sidebar.
 * On the front of the site the same rows are printed once more as FAQPage structured data (JSON-LD).
 *
 * @var array $attributes The block's field values.
 */

$heading = (string) ( $attributes['heading'] ?? '' );
$items   = array();

foreach ( (array) ( $attributes['items'] ?? array() ) as $row ) {
	$row      = (array) $row;
	$question = trim( (string) ( $row['question'] ?? '' ) );
	$answer   = trim( (string) ( $row['answer'] ?? '' ) );
	if ( '' !== $question ) {
		$items[] = array( 'question' => $question, 'answer' => $answer );
	}
}

// The editor draws its preview through the REST API. Structured data is for the page only.
$in_editor = ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_admin();
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'faq-block' ) ); ?>>
	<?php if ( '' !== $heading ) : ?>
		<h2 class="faq-block__heading" data-gcb-field="heading" data-gcb-field-type="text"><?php echo esc_html( $heading ); ?></h2>
	<?php endif; ?>

	<div class="faq-block__list">
		<?php foreach ( $items as $item ) : ?>
			<details class="faq-block__item">
				<summary class="faq-block__question"><?php echo esc_html( $item['question'] ); ?></summary>
				<?php if ( '' !== $item['answer'] ) : ?>
					<div class="faq-block__answer">
						<p><?php echo nl2br( esc_html( $item['answer'] ) ); ?></p>
					</div>
				<?php endif; ?>
			</details>
		<?php endforeach; ?>
	</div>

	<?php
	if ( ! $in_editor ) :
		$schema = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => array(),
		);
		foreach ( $items as $item ) {
			if ( '' === $item['answer'] ) {
				continue;
			}
			$schema['mainEntity'][] = array(
				'@type'          => 'Question',
				'name'           => $item['question'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $item['answer'],
				),
			);
		}
		// JSON_HEX_TAG keeps a "</script>" typed into an answer from ending the tag.
		if ( $schema['mainEntity'] ) :
			?>
			<script type="application/ld+json"><?php echo wp_json_encode( $schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
			<?php
		endif;
	endif;
	?>
</section>
