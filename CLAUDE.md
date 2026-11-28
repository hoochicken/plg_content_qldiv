# plg_content_qldiv – notes for Claude

Content plugin: `{qldiv class="grey"}…{/qldiv}` → `<div class="grey">…</div>`. User documentation:
`README.md`, history: `CHANGELOG.md`.

## Structure

- Joomla 6 plugin: `services/provider.php` (no database), namespace `Hoochicken\Plugin\Content\Qldiv`.
- `src/Extension/Qldiv.php`: subscriber for `onContentPrepare`; ignores items without `text` or tags;
  `com_finder.indexer` gets `strip()`, everything else `replace()`.
- `src/Helper/DivParser.php`: pure PHP, all the logic.
  - one regex for start and end tag with an optional `<p …>` directly before and `</p>` directly after
    (named groups `open`, `end`, `attributes`, `close`); a paragraph around the tag is closed before /
    reopened after the div, so no div lands inside a `<p>`.
  - depth counter: surplus end tags dropped, missing `</div>` appended.
  - attributes: `"…"`, `'…'`, `&quot;…&quot;`, `&#39;…&#39;` or unquoted (ends at space/comma, legacy
    `{qldiv id=a,class=b}`); names lower-cased, allow-list `ALLOWED_ATTRIBUTES` + `data-*`/`aria-*`;
    values entity-decoded then `htmlspecialchars`.
- Language files without tag prefix, en-GB and de-DE with the same keys; no media, no options,
  no language strings used in code.

## Tests

```sh
docker.exe exec -e XDEBUG_MODE=off -w /var/www/html/plugins/content/qldiv webserver vendor/bin/phpunit
docker.exe exec -e XDEBUG_MODE=off -w /var/www/html/plugins/content/qldiv webserver vendor/bin/php-cs-fixer fix --dry-run --diff
```

- `Helper/DivParserTest`: replacements, paragraphs, balancing, escaping, attribute allow-list, strip.
- `Extension/QldivTest`: event handling, indexer context, items without text.
- `Package/PackageTest`: manifest ↔ files, version = `_jupdate` (Joomla `6\..*`), language keys, legacy files
  gone, PHP lint.

## Release

Version in `qldiv.xml` and `_jupdate/plg_content_qldiv.xml` (skill `joomla-version`), entry in
`CHANGELOG.md`, tag `vX.Y.Z` (the download URL points to the tag zip).
After changing the namespace on a site: delete `administrator/cache/autoload_psr4.php`.
