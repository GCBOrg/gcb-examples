<?php


if (!defined('ABSPATH')) {
    exit;
}

$gap   = isset($attributes['gap']) && is_numeric($attributes['gap']) ? max(0, min(96, (int) $attributes['gap'])) : 24;
$count = isset($block) && is_object($block) && isset($block->inner_blocks) && (is_array($block->inner_blocks) || $block->inner_blocks instanceof \Countable)
    ? count($block->inner_blocks)
    : 0;
$id    = 'l' . substr(md5(uniqid('', true)), 0, 8);
$css   = class_exists('\GCBLite\Contract\Fields')
    ? \GCBLite\Contract\Fields::layout_css(
        $attributes['layout'] ?? null,
        ['cols' => 3, 'minCols' => 1, 'maxCols' => 12, 'minItemPx' => 200, 'containerPx' => 1200, 'gapPx' => $gap],
        max(1, $count),
        '.gcb-layout-' . $id,
        '.gcb-layout-' . $id . ' > :nth-child(%d)'
    )
    : '';
$cols  = 3;
if (is_array($attributes['layout'] ?? null) && (int) ($attributes['layout']['cols'] ?? 0) >= 1) {
    $cols = (int) $attributes['layout']['cols'];
}


$triggers = isset($attributes['triggers']) && is_string($attributes['triggers']) ? trim($attributes['triggers']) : '';
/* a script with anything wrong in it is not played at all: the page stands as drawn, and the field says why */
if ($triggers !== '' && class_exists('\GCBLite\Contract\TriggersValue') && \GCBLite\Contract\TriggersValue::faults($triggers)) {
    $triggers = '';
}
if ($triggers !== '' && !is_admin()) {
    wp_enqueue_script('gcblite-triggers');
}

$wrap = get_block_wrapper_attributes(array_filter([
    'class'             => 'gcb-layout gcb-layout-' . $id,
    'style'             => '--gcb-layout-cols:' . $cols . ';--gcb-layout-gap:' . $gap . 'px',
    'data-gcb-triggers' => $triggers,
]));
?>
<div <?php echo $wrap; ?>>
	<Repeater
		allowedBlocks='["gcb/layout-box"]'
		addButtonLabel="Add box"
		min="1"
		max="48"
		template='[["gcb/layout-box"],["gcb/layout-box"],["gcb/layout-box"]]'
		editLayout="grid"
	/>
	<?php  ?>
	<?php if ($css !== '') : ?><style><?php echo $css; ?></style><?php endif; ?>
</div>
