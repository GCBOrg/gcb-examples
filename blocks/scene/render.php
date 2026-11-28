<?php


if (!defined('ABSPATH')) {
    exit;
}

$height = isset($attributes['height']) && is_numeric($attributes['height']) ? max(30, min(100, (int) $attributes['height'])) : 100;
$hold   = isset($attributes['hold']) && is_numeric($attributes['hold']) ? max(0, min(6, (float) $attributes['hold'])) : 2;
$face   = isset($attributes['face']) && is_string($attributes['face']) && preg_match('/^(#[0-9a-fA-F]{3,8}|(?:linear|radial)-gradient\([^;{}<>]+\))$/', trim($attributes['face'])) ? trim($attributes['face']) : '#000000';
$num    = static fn($v, float $lo, float $hi) => is_numeric($v) ? max($lo, min($hi, (float) $v)) : null;

/* CSS a key may carry: declarations only, a property and its value, nothing that could end the rule or fetch anything */
$css_of = static function ($text): string {
    $out = '';
    foreach (explode(';', is_string($text) ? $text : '') as $said) {
        $colon = strpos($said, ':');
        $prop  = $colon ? trim(substr($said, 0, $colon)) : '';
        $value = $colon ? trim(substr($said, $colon + 1)) : '';
        if ($prop !== '' && $value !== '' && preg_match('/^[a-z-]+$/i', $prop) && !preg_match('/url\(|expression|[<>{}@\\\\]/i', $value)) {
            $out .= $prop . ':' . $value . ';';
        }
    }
    return $out;
};
/* a layer's keys made sound, in order of time */
$keys_of = static function ($row) use ($num, $css_of): array {
    $out = [];
    foreach (is_array($row['keys'] ?? null) ? array_slice($row['keys'], 0, 24) : [] as $k) {
        $k = is_object($k) ? (array) $k : $k;
        if (!is_array($k) || !is_numeric($k['at'] ?? null)) {
            continue;
        }
        $key = ['at' => max(0, min(100, (float) $k['at']))];
        foreach (['across' => [-300, 400], 'down' => [-100, 300], 'width' => [5, 400]] as $what => [$lo, $hi]) {
            if (($v = $num($k[$what] ?? null, $lo, $hi)) !== null) {
                $key[$what] = $v;
            }
        }
        if (($css = $css_of($k['css'] ?? '')) !== '') {
            $key['css'] = $css;
        }
        /* a key that plays by itself when the scroll passes it: its seconds (scene-keys.js) */
        if (($plays = $num($k['plays'] ?? null, 0, 10)) !== null && $plays > 0) {
            $key['plays'] = $plays;
        }
        $out[] = $key;
    }
    usort($out, static fn($a, $b) => $a['at'] <=> $b['at']);
    return $out;
};
/* how a layer stands as written: its first key's place and CSS (each of across, down, width from the first key that says it) */
$first = static function (array $keys, bool $fills): string {
    /* a key that plays by itself has not played yet */
    $keys  = array_values(array_filter($keys, static fn($k) => empty($k['plays'])));
    $style = '';
    if (!$fills) {
        foreach (['across' => 'left', 'down' => 'top', 'width' => 'width'] as $what => $prop) {
            foreach ($keys as $k) {
                if (isset($k[$what])) {
                    $style .= $prop . ':' . $k[$what] . '%;';
                    break;
                }
            }
        }
    }
    $css = $keys[0]['css'] ?? '';
    /* a layer is centred by its translate: a key's own is added to that (scene-keys.js's centred) */
    if (!$fills) {
        $css = (string) preg_replace_callback('/(^|;)translate:([^;]*)/', static function ($m) {
            $parts = preg_split('/\s+(?![^(]*\))/', trim($m[2])) ?: [];
            $x     = $parts[0] ?? 'none';
            return $m[1] . 'translate:' . ($x === 'none' || $x === '' ? '-50% -50%' : 'calc(-50% + ' . $x . ') calc(-50% + ' . ($parts[1] ?? '0px') . ')');
        }, $css);
    }
    return $style . $css;
};

$rows = $attributes['layers'] ?? [];
$rows = is_array($rows) ? array_slice(array_values($rows), 0, 16) : [];
$pics = '';
$kids = []; // which block inside => [ how far forward, how it stands as written, its keys ]
foreach ($rows as $k => $row) {
    $row = is_object($row) ? json_decode((string) wp_json_encode($row), true) : $row;
    if (!is_array($row)) {
        continue;
    }
    $keys = $keys_of($row);
    if (($row['kind'] ?? '') === 'block') {
        if (isset($row['block']) && is_numeric($row['block']) && (int) $row['block'] >= 0 && (int) $row['block'] < 32) {
            $kids[(int) $row['block']] = [$k + 1, $first($keys, false), $keys];
        }
        continue;
    }
    $image = is_array($row['image'] ?? null) ? $row['image'] : [];
    $url   = isset($image['url']) && is_string($image['url']) ? $image['url'] : '';
    if ($url === '') {
        continue;
    }
    $fills = !empty($row['fill']);
    $pics .= '<img class="gcb-scene__layer' . ($fills ? ' is-fill' : '') . '" src="' . esc_url($url) . '" alt="' . esc_attr(is_string($image['alt'] ?? null) ? $image['alt'] : '') . '" style="' . esc_attr('z-index:' . ($k + 1) . ';' . $first($keys, $fills)) . '" data-keys="' . esc_attr((string) wp_json_encode($keys)) . '" decoding="async">';
}


$stage = $keys_of(['keys' => is_array($attributes['stage'] ?? null) ? $attributes['stage'] : []]);
$stage = array_values(array_filter(array_map(static fn($k) => isset($k['css']) ? ['at' => $k['at'], 'css' => $k['css']] + (isset($k['plays']) ? ['plays' => $k['plays']] : []) : null, $stage)));

ksort($kids);
$name  = 'gcb-scene-' . substr(md5((string) wp_json_encode([$kids, count($rows)])), 0, 10);
$inner = '.' . $name . ' > .gcb-scene__stage > .gcb-scene__inner > ';
$deep  = $inner . '.block-editor-inner-blocks > .block-editor-block-list__layout > ';
$css   = $inner . '*,' . $deep . '*{z-index:' . (count($rows) + 1) . '}';
$told  = [];
foreach ($kids as $n => [$z, $style, $keys]) {
    $css       .= $inner . ':nth-child(' . ($n + 1) . '),' . $deep . ':nth-child(' . ($n + 1) . '){z-index:' . $z . ';' . $style . '}';
    $told[$n]   = $keys;
}

$wrap = get_block_wrapper_attributes([
    'class'          => 'gcb-scene ' . $name . ($hold > 0 ? ' is-held' : ''),
    'style'          => '--gcb-scene-height:' . $height . 'svh;--gcb-scene-hold:' . round($hold * 100) . 'svh',
    'data-gcb-scene' => '',
]);
?>
<div <?php echo $wrap; ?>>
	<div class="gcb-scene__stage" style="<?php echo esc_attr('background:' . $face . ';' . $first($stage, true)); ?>"<?php echo $stage ? ' data-keys="' . esc_attr((string) wp_json_encode($stage)) . '"' : ''; ?>>
		<style><?php echo $css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selectors and numbers made here; CSS a key carries is declarations only ($css_of) ?></style>
		<?php echo $pics; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above, each part escaped ?>
		<div class="gcb-scene__inner" data-keys="<?php echo esc_attr((string) wp_json_encode((object) $told)); ?>">
			<InnerBlocks template='[["core/heading",{"level":2,"textAlign":"center","placeholder":"Words on the stage"}]]' />
		</div>
	</div>
</div>
