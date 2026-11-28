# plg_content_qldiv

Joomla 6 content plugin that wraps text in a `<div>` container – handy for a coloured box, a special font
or a CSS class around several paragraphs, without switching the editor to HTML.

## Usage

```
{qldiv class="grey"}
Some text, as many paragraphs as you like.
{/qldiv}
```

becomes

```html
<div class="grey">
<p>Some text, as many paragraphs as you like.</p>
</div>
```

Put start and end tag into a paragraph of their own: the editor wraps them in `<p>…</p>`, and the plugin
removes that paragraph, so no `<div>` ends up inside a `<p>`. Tags at the beginning or end of a paragraph
work as well (`<p>{qldiv}Text</p>` → `<div><p>Text</p>`).

### Attributes

```
{qldiv id="weather" class="grey" style="background:red;font-size:10px;"}Text{/qldiv}
```

- Allowed: `id`, `class`, `style`, `title`, `role`, `lang`, `dir`, `hidden`, `tabindex`, `data-*`, `aria-*`.
  Other attributes (e.g. `onclick`) are dropped.
- Quoting: `"value"`, `'value'`, `&quot;value&quot;` (as some editors save it) or unquoted `name=value`.
  Unquoted values end at a space or a comma, so the old form `{qldiv id=weather,class=grey}` still works.
- Values are HTML-escaped.

### Nesting and mistakes

Containers can be nested: `{qldiv class="outer"}…{qldiv class="inner"}…{/qldiv}…{/qldiv}`.
A `{/qldiv}` without a start tag is removed, missing end tags are added at the end of the text, so a typo
cannot break the page layout. In the search index (Smart Search) the tags are removed.

## Development

```sh
composer install
vendor/bin/phpunit
vendor/bin/php-cs-fixer fix --dry-run --diff
```

The tests need a Joomla 6 installation (`JOOMLA_ROOT`, default: four folders up). See `CHANGELOG.md`.

## What about a coffee ..

I love coding. My extensions are for free. Wanna say thanks? You're welcome!
<https://www.buymeacoffee.com/mareikeRiegel>
