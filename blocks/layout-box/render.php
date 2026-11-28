<?php
/**
 * Box — one box of a Layout (blocks/layout): any blocks inside. Where it sits and how big it is are the Layout's
 * (its layout field places its children by order).
 *
 * @var array  $attributes
 * @var string $content
 */

if (!defined('ABSPATH')) {
    exit;
}

$inset = isset($attributes['inset']) && is_numeric($attributes['inset']) ? max(0, min(64, (int) $attributes['inset'])) : 0;

$valign = in_array($attributes['valign'] ?? '', ['top', 'middle', 'bottom'], true) ? $attributes['valign'] : '';
$align  = in_array($attributes['align'] ?? '', ['left', 'center', 'right'], true) ? $attributes['align'] : '';
/* its name for the Layout's triggers (`#photos`) */
$name   = isset($attributes['name']) && is_string($attributes['name']) ? sanitize_html_class(trim($attributes['name'])) : '';
$name   = preg_match('/^[A-Za-z]/', $name) ? $name : '';


$bg       = $attributes['bg'] ?? null;
$bg       = is_object($bg) ? json_decode((string) wp_json_encode($bg), true) : $bg;
$paint    = \GCBLite\Contract\Fields::background_style($bg);
/* the scrim: layers, each a colour or a gradient at a strength (a repeater field: rows of { fill, strength }); the
   first lies on the background, each next one on top */
$scrims   = '';
$rows     = $attributes['scrims'] ?? [];
foreach (is_array($rows) ? $rows : (is_object($rows) ? (array) $rows : []) as $row) {
    $row  = is_object($row) ? (array) $row : $row;
    $want = is_array($row) && isset($row['fill']) && is_string($row['fill']) ? trim($row['fill']) : '';
    $much = is_array($row) && isset($row['strength']) && is_numeric($row['strength']) ? max(0, min(100, (float) $row['strength'])) : 40;
    /* a fill as CSS: a gradient or a colour as it is, a palette name as the theme's colour; anything else none */
    $fill = '';
    if ($want !== '' && !preg_match('/[;{}<>]|url\s*\(|expression/i', $want)) {
        if (preg_match('/^(repeating-)?(linear|radial|conic)-gradient\(.+\)$/is', $want) || preg_match('/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\([^()]+\)|var\(--[\w-]+\)|transparent|currentColor)$/i', $want)) {
            $fill = $want;
        } elseif (preg_match('/^[a-z0-9][a-z0-9-]*$/i', $want)) {
            $fill = 'var(--wp--preset--color--' . $want . ')';
        }
    }
    if ($fill !== '' && $much > 0) {
        $scrims .= '<span class="gcb-layout__bg-scrim" style="' . esc_attr('position:absolute;inset:0;background:' . $fill . ';opacity:' . round($much / 100, 2)) . '"></span>';
    }
}
/* the film, when the background is a video: its player, under the scrim (its poster is the layer's own paint) */
$film     = function_exists('gcb_media_bg_video') ? gcb_media_bg_video($bg, 'bg') : '';
$layer    = '';

if ($paint !== '' || $film !== '' || $scrims !== '') {
    $rule  = '';
    $named = '';
    /* its mask is one list of shapes (`bgMasks`): none is no mask, one stays, more change shape on a loop */
    $frames = \GCBLite\Contract\MaskShape::frames($attributes['bgMasks'] ?? null);
    if ($frames) {
        $speed  = isset($attributes['bgMaskSpeed']) && is_numeric($attributes['bgMaskSpeed']) ? (float) $attributes['bgMaskSpeed'] : 3.0;
        $change = ($attributes['bgMaskChange'] ?? '') === 'cut' ? 'cut' : 'pop';
        $named  = \GCBLite\Contract\MaskShape::name(implode('', $frames) . $speed . $change) . '-bg';
        $rule   = '<style>.' . $named . '{' . \GCBLite\Contract\MaskShape::declarations($frames[0]) . '}' . \GCBLite\Contract\MaskShape::cycle_rule('.' . $named, $frames, $speed, $change) . '</style>';
    }
    $layer = $rule . '<span class="gcb-layout__bg' . ($named !== '' ? ' is-masked ' . esc_attr($named) : '') . '" aria-hidden="true" style="' . esc_attr('position:absolute;inset:0;' . $paint) . '">'
        . $film
        . $scrims
        . '</span>';
}
$floor  = isset($attributes['minHeight']) && is_numeric($attributes['minHeight']) ? max(0, min(100, (int) $attributes['minHeight'])) : 0;
$style  = implode(';', array_filter([$inset > 0 ? 'padding:' . $inset . 'px' : '', $floor > 0 ? 'min-height:' . $floor . 'svh' : '']));
$wrap   = get_block_wrapper_attributes(array_filter([
    'id'              => $name,
    'class'       => 'gcb-layout__box',
    'style'       => $style,
    'data-valign' => $valign,
    'data-align'  => $align,
]));
?>
<div <?php echo $wrap; ?>>
	<?php echo $layer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made ?>
	<InnerBlocks template='[["core/paragraph",{"placeholder":"Anything goes in a box: words, a picture, a block of yours."}]]' />
</div>
