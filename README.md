# Example blocks for Gutenberg Control Blocks

Finished WordPress blocks built with [Gutenberg Control Blocks](https://gutenbergcontrolblocks.com) (GCB), to read, copy and change. Each one is a folder of plain files. There's no React, no build step, and nothing to register.

## How a GCB block is built

A block is a folder in your theme's `blocks/` folder with three files:

| File | What it is |
|---|---|
| `block.json` | WordPress's standard block metadata. Leave out `attributes` and `render`: GCB supplies both. |
| `block.fields.json` | The fields your client can change. Each has a type, a label and the attribute it saves to. |
| `render.php` | The template. It reads `$attributes`, and marks anything edited on the page with `data-gcb-field`. |

A `style.css` and a `view.js` are optional.

The editor draws the block from the same `render.php` your visitors get, so what your client edits is 1:1 with the page.

### You don't register the block

This is the part people get wrong, so plainly:

- **Do not** call `register_block_type()`.
- **Do not** add anything to `functions.php`.
- **Do not** add a `render` key to `block.json`.

GCB looks in the active theme's `blocks/` folder each time WordPress loads and registers every folder that has a `block.json` and a `block.fields.json`. The folder name is the block's name: `blocks/callout/` is `gcb/callout`. Add a folder and the block exists. Delete it and it's gone.

## The smallest example: a callout

[`blocks/callout/`](blocks/callout) is a note, tip or warning box. It's the best one to read first.

`block.fields.json`:

```json
{
  "controls": [
    { "id": "c_heading", "type": "text", "label": "Heading", "attributeKey": "heading", "default": "Good to know",
      "validation": { "required": true, "maxLength": 60 } },
    { "id": "c_text", "type": "textarea", "label": "Text", "attributeKey": "text",
      "default": "Say the one thing your reader shouldn't miss.", "validation": { "maxLength": 240 } },
    { "id": "c_tone", "type": "select", "label": "Tone", "attributeKey": "tone", "default": "note",
      "options": [
        { "value": "note", "label": "Note" },
        { "value": "tip", "label": "Tip" },
        { "value": "warning", "label": "Warning" }
      ] }
  ]
}
```

`render.php`:

```php
<?php
$tones = array( 'note', 'tip', 'warning' );
$tone  = in_array( $attributes['tone'] ?? '', $tones, true ) ? $attributes['tone'] : 'note';
?>
<aside <?php echo get_block_wrapper_attributes( array( 'class' => 'callout callout--' . $tone ) ); ?>>
	<p class="callout__heading" data-gcb-field="heading" data-gcb-field-type="text"><?php echo esc_html( $attributes['heading'] ?? '' ); ?></p>
	<p class="callout__text" data-gcb-field="text" data-gcb-field-type="textarea"><?php echo esc_html( $attributes['text'] ?? '' ); ?></p>
</aside>
```

Your client clicks the heading on the page and types. Tone has no `data-gcb-field` marker, so it shows in the sidebar. An empty heading is refused when they save.

The full walkthrough: [Build a custom Gutenberg block in three files](https://gutenbergcontrolblocks.com/guides/custom-gutenberg-block-tutorial/).

## The blocks

| Block | Folders | What it shows |
|---|---|---|
| [Callout](https://gutenbergcontrolblocks.com/examples/callout/) | `callout` | The three files, typing on the page, a required field |
| [Hero](https://gutenbergcontrolblocks.com/examples/hero/) | `hero` | Text, a link and an image with a focal point |
| [Team](https://gutenbergcontrolblocks.com/examples/team/) | `team`, `team-member` | A parent block with a limited list of child blocks |
| [Store locator](https://gutenbergcontrolblocks.com/examples/store-locator/) | `store-locator` | A repeater field and a small front-end script |
| [Testimonial](https://gutenbergcontrolblocks.com/examples/testimonial/) | `testimonial` | A quote typed on the page and an optional image |
| [Call to action](https://gutenbergcontrolblocks.com/examples/call-to-action/) | `call-to-action` | Two link fields and a tone picked from a toggle group |
| [Pricing table](https://gutenbergcontrolblocks.com/examples/pricing-table/) | `pricing-table`, `pricing-plan` | Child blocks limited to four, a toggle and a field shown by a condition |
| [FAQ](https://gutenbergcontrolblocks.com/examples/faq/) | `faq` | A repeater field in native `<details>`, with FAQPage structured data |
| [Logo strip](https://gutenbergcontrolblocks.com/examples/logo-strip/) | `logo-strip` | A repeater of images that are never cropped, each with a scale |
| [Post grid](https://gutenbergcontrolblocks.com/examples/post-grid/) | `post-grid` | A query in the template, set by number, taxonomy and range fields |
| [Carousel](https://gutenbergcontrolblocks.com/examples/carousel/) | `carousel`, `slide` | Slides your client fills with any blocks |
| [Tabs](https://gutenbergcontrolblocks.com/examples/tabs/) | `tabs`, `tab` | Panels of any blocks behind a tab strip |
| [Accordion](https://gutenbergcontrolblocks.com/examples/accordion/) | `accordion`, `accordion-item` | Rows that open and close |
| [Layout grid](https://gutenbergcontrolblocks.com/examples/layout/) | `layout`, `layout-box` | Boxes arranged on a grid by hand |
| [Scroll timeline](https://gutenbergcontrolblocks.com/examples/timeline/) | `scene` | A stage held while the page scrolls |
| [Path](https://gutenbergcontrolblocks.com/examples/path/) | `path`, `layout-box` | A line that draws as you scroll |
| [Layers card](https://gutenbergcontrolblocks.com/examples/layers/) | `tilt`, `layout-box` | A card that tilts under the pointer |

## Use one

1. Install and activate Gutenberg Control Blocks 1.3.1 or later. It's a paid plugin: [gutenbergcontrolblocks.com](https://gutenbergcontrolblocks.com).
2. Copy the folders you want from `blocks/` into your theme's `blocks/` folder (`wp-content/themes/<your-theme>/blocks/`). A parent and its child go together.
3. Reload the block editor. The block is in the inserter.

That's all of it. There is no registration step.

## Headless

If your front end is React, Vue, Svelte or another framework, keep `block.json` and `block.fields.json` in the theme, leave `render.php` out, and write the template as a component in your front end with the same `data-gcb-field` markers. The block editor asks your front end to draw the block. See [headless](https://gutenbergcontrolblocks.com/features/headless/).

## Docs

- [The docs as markdown](https://github.com/GCBOrg/gcb-docs)
- [How to build a block](https://gutenbergcontrolblocks.com/guides/how-to-build-a-block/)
- [Field reference](https://gutenbergcontrolblocks.com/docs/fields/): all 42 field types
- [`llms.txt`](https://gutenbergcontrolblocks.com/llms.txt) and [`llms-full.txt`](https://gutenbergcontrolblocks.com/llms-full.txt) for AI coding agents

## Licence

GPL-2.0-or-later, the same as WordPress. Change anything; they're your blocks.
