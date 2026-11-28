<?php

/**
 * @package        plg_content_qldiv
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Content\Qldiv\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Turns {qldiv attributes} … {/qldiv} into <div attributes> … </div>. Pure PHP, no Joomla.
 *
 * - paragraphs the editor wraps around a tag are resolved, so no <div> ends up inside a <p>:
 *   <p>{qldiv}</p> → <div>, <p>{qldiv}Text</p> → <div><p>Text</p>, <p>Text{/qldiv}</p> → <p>Text</p></div>
 * - attributes: name="value", name='value', name=&quot;value&quot; or name=value (unquoted values end at
 *   a space or a comma, so the old form {qldiv id=a,class=b} still works); values are escaped
 * - only harmless attributes are kept (ALLOWED_ATTRIBUTES, data-*, aria-*), event handlers are dropped
 * - unbalanced tags are repaired: a surplus {/qldiv} is removed, missing </div> are added at the end
 */
final class DivParser
{
    public const TAG_NAME = 'qldiv';

    public const ALLOWED_ATTRIBUTES = ['id', 'class', 'style', 'title', 'role', 'lang', 'dir', 'hidden', 'tabindex'];

    private const SPACE = '(?:\s|&nbsp;|&#160;)*';

    /** group 1 name, groups 2-6 the value in its different quotings */
    private const ATTRIBUTE = '([a-zA-Z][\w:.-]*)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|&quot;(.*?)&quot;|&#0?39;(.*?)&#0?39;|([^\s,"\'<>]+)))?';

    public static function hasTags(string $text): bool
    {
        return str_contains($text, '{' . self::TAG_NAME) || str_contains($text, '{/' . self::TAG_NAME);
    }

    /**
     * Regex for a start or end tag, with an optional <p> directly before and </p> directly after it.
     * Named groups: open (the <p …> tag), end ("/" for an end tag), attributes, close.
     */
    public static function tagPattern(): string
    {
        return '~(?:(?<open><p\b[^>]*>)' . self::SPACE . ')?'
            . '\{(?<end>/)?' . self::TAG_NAME . '(?<attributes>\s[^{}]*)?\}'
            . '(?<close>' . self::SPACE . '</p>)?~';
    }

    public function replace(string $text): string
    {
        return $this->process($text, true);
    }

    /**
     * Removes the tags, keeps the text (e.g. for the search index).
     */
    public function strip(string $text): string
    {
        return $this->process($text, false);
    }

    /**
     * @return array<string, string|null> attribute name => value (null for a boolean attribute)
     */
    public function parseAttributes(string $str): array
    {
        preg_match_all('~' . self::ATTRIBUTE . '~s', $str, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        $attributes = [];
        foreach ($matches as $match) {
            $name = strtolower($match[1]);
            if (!self::isAllowed($name)) {
                continue;
            }
            $value = $match[2] ?? $match[3] ?? $match[4] ?? $match[5] ?? $match[6];
            $attributes[$name] = null === $value ? null : html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return $attributes;
    }

    public function renderAttributes(string $str): string
    {
        $html = '';
        foreach ($this->parseAttributes($str) as $name => $value) {
            $html .= null === $value
                ? ' ' . $name
                : ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '"';
        }

        return $html;
    }

    public static function isAllowed(string $name): bool
    {
        return \in_array($name, self::ALLOWED_ATTRIBUTES, true) || 1 === preg_match('~^(data|aria)-[a-z0-9_.:-]+$~', $name);
    }

    private function process(string $text, bool $withDivs): string
    {
        if (!self::hasTags($text)) {
            return $text;
        }

        $depth = 0;
        $text = (string) preg_replace_callback(
            self::tagPattern(),
            function (array $match) use (&$depth, $withDivs): string {
                $open = $match['open'] ?? '';
                $close = ($match['close'] ?? '') !== '';
                $isEnd = ($match['end'] ?? '') !== '';

                $div = '';
                if (!$isEnd) {
                    $depth++;
                    $div = '<div' . $this->renderAttributes($match['attributes'] ?? '') . '>';
                } elseif ($depth > 0) {
                    $depth--;
                    $div = '</div>';
                }

                // a paragraph around the tag: close the one before, reopen the one after the div
                return ($close && '' === $open ? '</p>' : '')
                    . ($withDivs ? $div : '')
                    . ('' !== $open && !$close ? $open : '');
            },
            $text
        );

        return $withDivs ? $text . str_repeat('</div>', $depth) : $text;
    }
}
