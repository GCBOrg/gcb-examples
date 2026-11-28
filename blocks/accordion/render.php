<?php


if (!defined('ABSPATH')) {
    exit;
}

$single = !array_key_exists('single', $attributes) || !empty($attributes['single']);
$first  = !empty($attributes['firstOpen']);
$wrap   = get_block_wrapper_attributes([
    'class'              => 'gcb-accordion',
    'data-gcb-accordion' => '',
    'data-single'        => $single ? '1' : '0',
    'data-first-open'    => $first ? '1' : '0',
]);
?>
<div <?php echo $wrap; ?>>
	<Repeater
		allowedBlocks='["gcb/accordion-item"]'
		addButtonLabel="Add row"
		min="1"
		max="40"
		template='[["gcb/accordion-item",{"title":"First question"}],["gcb/accordion-item",{"title":"Second question"}],["gcb/accordion-item",{"title":"Third question"}]]'
		editLayout="accordion"
	/>
</div>
