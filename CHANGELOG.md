# Changelog

## 2.0.0 – 2026-11-28

Joomla 6 only, PHP 8.3+.

- Rewritten as a Joomla 6 plugin: `services/provider.php`, namespace `Hoochicken\Plugin\Content\Qldiv`,
  subscriber for `onContentPrepare` (`ContentPrepareEvent`); `qldiv.php` and `index.html` removed.
- Language files renamed to `plg_content_qldiv.ini` / `.sys.ini` (no tag prefix), descriptions rewritten.
- Paragraphs around tags are resolved without leaving broken markup (`<p>{qldiv}Text</p>` →
  `<div><p>Text</p>`; before, the `</p>` stayed inside the div).
- Attributes are parsed and escaped instead of copied raw into the HTML; only `id`, `class`, `style`,
  `title`, `role`, `lang`, `dir`, `hidden`, `tabindex`, `data-*`, `aria-*` are kept (no event handlers).
  The comma form `{qldiv id=a,class=b}` from the old README now really works.
- Unbalanced tags are repaired (surplus `{/qldiv}` removed, missing `</div>` added at the end).
- Smart Search indexer: tags are removed (before, they stayed in the index).
- Update server URL points to branch `main`; target platform `6\..*`.
- Unit tests (PHPUnit 11), php-cs-fixer and rector config.

## 1.10.0

- `JPlugin` → `CMSPlugin`, installable on Joomla 6 (legacy plugin structure).
