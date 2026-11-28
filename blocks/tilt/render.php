<?php


if (!defined('ABSPATH')) {
    exit;
}


$shape  = in_array($attributes['shape'] ?? '', ['fill', '16/9', '4/3', '1/1', '4/5', '9/14'], true) ? $attributes['shape'] : '4/5';
$fill   = $shape === 'fill';
$width  = isset($attributes['width']) && is_numeric($attributes['width']) ? max(200, min(720, (int) $attributes['width'])) : 380;
$lean   = isset($attributes['lean']) && is_numeric($attributes['lean']) ? max(2, min(30, (int) $attributes['lean'])) : 14;
/* the shape as one number (width over height): the card is held to the screen's height by its width */
[$sw, $sh] = array_map('floatval', explode('/', $fill ? '1/1' : $shape));
$wide   = round($sw / $sh, 4);

/* a row's place, as declarations: its middle, its width, how far forward it lies and how far it stands off */
$num   = static fn($v, float $d, float $lo, float $hi): float => is_numeric($v) ? max($lo, min($hi, (float) $v)) : $d;
$place = static fn(array $row, int $z): string => 'left:' . $num($row['across'] ?? null, 50, 0, 100) . '%;top:' . $num($row['down'] ?? null, 50, 0, 100) . '%;width:' . $num($row['width'] ?? null, 60, 5, 100)
    . '%;z-index:' . $z . ';--gcb-depth:' . $num($row['depth'] ?? null, 3, 0, 10);

$rows = $attributes['stack'] ?? [];
$rows = is_array($rows) ? array_slice(array_values($rows), 0, 16) : [];
$pics = '';
$kids = []; // which block inside => its place
foreach ($rows as $k => $row) {
    $row = is_object($row) ? json_decode((string) wp_json_encode($row), true) : $row;
    if (!is_array($row)) {
        continue;
    }
    if (($row['kind'] ?? '') === 'block') {
        if (isset($row['block']) && is_numeric($row['block']) && (int) $row['block'] >= 0 && (int) $row['block'] < 32) {
            $kids[(int) $row['block']] = $place($row, $k + 1);
        }
        continue;
    }
    $image = is_array($row['image'] ?? null) ? $row['image'] : [];
    $url   = isset($image['url']) && is_string($image['url']) ? $image['url'] : '';
    if ($url !== '') {
        $pics .= '<img class="gcb-tilt__layer" src="' . esc_url($url) . '" alt="' . esc_attr(is_string($image['alt'] ?? null) ? $image['alt'] : '') . '" style="' . esc_attr($place($row, $k + 1)) . '" decoding="async">';
    }
}

/* each block's place: a rule for the n-th block inside, on the page and (two wrappers down) in the editor. Named by
   what it says, so two cards never share a name unless they are the same. */
ksort($kids);
$name  = 'gcb-tilt-' . substr(md5((string) wp_json_encode([$kids, $shape])), 0, 10);
$inner = '.' . $name . ' .gcb-tilt__inner > ';
$deep  = $inner . '.block-editor-inner-blocks > .block-editor-block-list__layout > ';
$css   = $inner . '*,' . $deep . '*{z-index:' . (count($rows) + 1) . '}';
foreach ($kids as $n => $rule) {
    $css .= $inner . ':nth-child(' . ($n + 1) . '),' . $deep . ':nth-child(' . ($n + 1) . '){' . $rule . '}';
}
$id = wp_unique_id('gcb-tilt-');

$wrap = get_block_wrapper_attributes([
    'class'             => 'gcb-tilt ' . $name . ($fill ? ' is-fill' : ''),
    'id'                => $id,
    'style'             => $fill ? '' : '--gcb-tilt-width:' . $width . 'px;--gcb-tilt-shape:' . $shape . ';--gcb-tilt-wide:' . $wide,
    'data-gcb-triggers' => 'tilt #' . $id . ' ' . $lean . 'deg',
]);
?>
<div <?php echo $wrap; ?>>
	<style><?php echo $css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selectors and numbers made here ?></style>
	<?php echo $pics; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above, each part escaped ?>
	<div class="gcb-tilt__inner">
		<InnerBlocks template='[["core/heading",{"level":3,"textAlign":"center","placeholder":"A name"}]]' />
	</div>
</div>
