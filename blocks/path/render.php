<?php


if (!defined('ABSPATH')) {
    exit;
}

use GCBLite\Contract\PathValue;

$start = [
    'points' => [[-0.05, 0.5], [0.25, 0.32], [0.5, 0.5], [0.75, 0.68], [1.05, 0.5]],
    /* each box is set clear of the line where it bends: up and to the left of a dot on a rise, down and to the left of
       one on a fall (centred on its dot, a box's corner sat on the line), and wide enough for a heading's words */
    'stops'  => [['at' => 0.2, 'box' => [-0.04, -0.06, 0.2], 'side' => 'above'], ['at' => 0.5, 'box' => [-0.09, 0.05, 0.2], 'side' => 'below'], ['at' => 0.8, 'box' => [-0.05, -0.07, 0.2], 'side' => 'above']],
];
/* the value as stored (or the start), and the same made sound to read here: PathValue::css takes the stored form */
$raw   = PathValue::sound($attributes['path'] ?? null) ? $attributes['path'] : $start;
/* A TRAIN SET (path-value.js): the path as it stands with the nodes added after its pattern, each one more piece of
   track with that piece's boxes — so an editor adds a node and the line grows by itself. */
$path = PathValue::extended($raw);


$items = null;
if (!empty($attributes['fill']) && !empty($attributes['posts']['postType']) && class_exists('\GCBLite\Blocks\Queries\QueryLoop')) {
    $found = \GCBLite\Blocks\Queries\QueryLoop::query((array) $attributes['posts'], 1, [], []);
    $items = array_map(static fn($p) => (int) $p->ID, $found['posts']);
}
/**
 * The list a Path is filled from. Return an array to fill it, null to leave the block as it was made.
 * Each thing is a post (its ID or the WP_Post), or an array of what its box gives the Rider
 * ({ image, alt, title, date, url }, and keys of your own). See blocks/path/README.md.
 *
 * @param array|null $items      the list from the block's own setting, null when it has none
 * @param array      $attributes the block's own (`$attributes['className']` to tell one Path from another)
 * @param WP_Block   $block      the block
 */
$items  = apply_filters('gcb_path_items', $items, $attributes, $block);
$looped = is_array($items) && $block instanceof WP_Block && !(defined('REST_REQUEST') && REST_REQUEST);
if ($looped) {
    $items = array_values($items);
    $path  = PathValue::for_items($raw, count($items)) ?: $path;
}
/* a line with nodes added is taller than the 8 screens one drawn line may be */
$tall  = !empty($path['tall']) ? max(1, min(400, (float) $path['tall'])) : 0;
$hold  = isset($attributes['scroll']) && is_numeric($attributes['scroll']) ? max(1.5, min(6, (float) $attributes['scroll'])) : 3;
$id    = 'gcb-path-' . substr(md5(wp_json_encode($path) . ($block->parsed_block['attrs']['anchor'] ?? '') . wp_unique_id()), 0, 8);

/* what the player needs of each stop: where on the line, and for a box how it is set off and whether it rides */
$stops = [];
$boxes = 0;
foreach ($path['stops'] as $s) {
    $stops[] = ['at' => $s['at'], 'box' => $s['box'] ? [$s['box'][0], $s['box'][1]] : null, 'ride' => !empty($s['ride']), 'always' => !empty($s['always'])];
    $boxes  += $s['box'] ? 1 : 0;
}
$css = PathValue::css_of($path, '.' . $id . ' .gcb-path__dot:nth-child(%d)', '.' . $id . ' .gcb-layout__box:nth-child(%d)');

$wrap = get_block_wrapper_attributes([
    'class'          => 'gcb-path ' . $id . ($tall ? ' is-tall' : ''),
    'style'          => '--gcb-path-tall:' . ($tall ?: 1) . ';--gcb-path-hold:' . $hold,
    'data-gcb-stops' => wp_json_encode($stops),
]);
?>
<div <?php echo $wrap; ?>>
	<?php if ($css !== '') : ?><style><?php echo $css; // selectors and numbers only (PathValue::css) ?></style><?php endif; ?>
	<div class="gcb-path__hold">
		<div class="gcb-path__stage">
			<svg class="gcb-path__art" viewBox="0 0 1000 1000" preserveAspectRatio="none" aria-hidden="true">
				<path class="gcb-path__ghost" d="<?php echo esc_attr(PathValue::d($path['points'])); ?>" />
				<path class="gcb-path__line" d="<?php echo esc_attr(PathValue::d($path['points'])); ?>" pathLength="1" />
			</svg>
			<div class="gcb-path__dots" aria-hidden="true"><?php echo str_repeat('<i class="gcb-path__dot"></i>', count($stops)); ?></div>
			<div class="gcb-path__boxes">
				<?php if ($looped) : ?>
				<?php
				/* which of the block's boxes each stop of the pattern has: its place among the pattern's boxed stops */
				$sound = PathValue::sound($raw);
				$child = [];
				$n     = 0;
				foreach ($sound['stops'] as $i => $s) {
				    if ($s['box']) {
				        $child[$i] = $n++;
				    }
				}
				$kids = $block->parsed_block['innerBlocks'] ?? [];
				$at   = 0;
				foreach ($path['stops'] as $s) {
				    if (!$s['box']) {
				        continue;
				    }
				    $kid = $kids[$child[$s['from'] ?? -1] ?? -1] ?? null;
				    if (!$kid) {
				        echo '<div class="gcb-layout__box"></div>';
				        continue;
				    }
				    /* a box that rides is the Rider's: printed once, as it is. Every other box is printed for its
				       thing: `gcb/item` is the thing (a Path rider source reads it), and for a post WordPress's own
				       postId and postType too, so its Post Title, Post Date and Post Excerpt blocks show that post. */
				    $context = (array) $block->context;
				    if (empty($s['ride'])) {
				        $item = $items[$at++] ?? null;
				        $item = $item instanceof WP_Post ? (int) $item->ID : (is_numeric($item) ? (int) $item : (is_array($item) ? $item : null));
				        $context['gcb/item'] = $item;
				        if (is_int($item) && get_post($item)) {
				            $context['postId']   = $item;
				            $context['postType'] = get_post_type($item);
				        }
				    }
				    /* and the post is the current post while its box is printed, as in WordPress's own post list: some of
				       its blocks (Post Title) and every template tag read that, not the context */
				    $is_post = isset($context['postId']);
				    if ($is_post) {
				        $GLOBALS['post'] = get_post($context['postId']); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- as core/post-template does
				        setup_postdata($GLOBALS['post']);
				    }
				    echo (new WP_Block($kid, $context))->render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks
				    if ($is_post) {
				        wp_reset_postdata();
				    }
				}
				?>
				<?php else : ?>
				<Repeater
					allowedBlocks='["gcb/layout-box"]'
					addButtonLabel="Add node"
					min="1"
					max="60"
					editLayout="grid"
					template='[["gcb/layout-box",{},[["core/heading",{"level":3,"placeholder":"A stop"}],["core/paragraph",{"placeholder":"What is here."}]]],["gcb/layout-box",{},[["core/heading",{"level":3,"placeholder":"A stop"}],["core/paragraph",{"placeholder":"What is here."}]]],["gcb/layout-box",{},[["core/heading",{"level":3,"placeholder":"A stop"}],["core/paragraph",{"placeholder":"What is here."}]]]]'
				/>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
