<?php

/**
 * @package        plg_content_qldiv
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Content\Qldiv\Tests\Unit\Helper;

use Hoochicken\Plugin\Content\Qldiv\Helper\DivParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(DivParser::class)]
final class DivParserTest extends TestCase
{
    private DivParser $parser;

    protected function setUp(): void
    {
        $this->parser = new DivParser();
    }

    public function testHasTags(): void
    {
        $this->assertTrue(DivParser::hasTags('a {qldiv} b'));
        $this->assertTrue(DivParser::hasTags('a {/qldiv} b'));
        $this->assertFalse(DivParser::hasTags('a qldiv b {qlboot}'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function replacements(): iterable
    {
        yield 'plain' => ['{qldiv}Text{/qldiv}', '<div>Text</div>'];
        yield 'class' => ['{qldiv class="grey"}Text{/qldiv}', '<div class="grey">Text</div>'];
        yield 'several attributes' => [
            '{qldiv id="weather" class="grey" style="background:red;font-size:10px;"}x{/qldiv}',
            '<div id="weather" class="grey" style="background:red;font-size:10px;">x</div>',
        ];
        yield 'legacy comma form' => [
            '{qldiv id=weather,class=grey,style=background:red;font-size:10px;}x{/qldiv}',
            '<div id="weather" class="grey" style="background:red;font-size:10px;">x</div>',
        ];
        yield 'single quotes' => ["{qldiv class='a b'}x{/qldiv}", '<div class="a b">x</div>'];
        yield 'quotes encoded by the editor' => ['{qldiv class=&quot;a b&quot;}x{/qldiv}', '<div class="a b">x</div>'];
        yield 'nested' => [
            '{qldiv class="outer"}a{qldiv class="inner"}b{/qldiv}c{/qldiv}',
            '<div class="outer">a<div class="inner">b</div>c</div>',
        ];
        yield 'surrounding text untouched' => ['A {qldiv}B{/qldiv} C', 'A <div>B</div> C'];
        yield 'other tags untouched' => ['{qldivx}{qlboot}{qldiv}x{/qldiv}', '{qldivx}{qlboot}<div>x</div>'];
    }

    #[DataProvider('replacements')]
    public function testReplace(string $text, string $expected): void
    {
        $this->assertSame($expected, $this->parser->replace($text));
    }

    /** @return iterable<string, array{string, string}> */
    public static function paragraphs(): iterable
    {
        yield 'tags alone in paragraphs' => [
            "<p>{qldiv class=\"box\"}</p>\n<p>Text</p>\n<p>{/qldiv}</p>",
            "<div class=\"box\">\n<p>Text</p>\n</div>",
        ];
        yield 'whitespace and nbsp in the paragraph' => ['<p> {qldiv}&nbsp;</p><p>x</p><p>&nbsp;{/qldiv} </p>', '<div><p>x</p></div>'];
        yield 'start tag at the beginning of a paragraph' => ['<p>{qldiv}Text</p>', '<div><p>Text</p></div>'];
        yield 'paragraph attributes are kept' => ['<p style="text-align: center;">{qldiv}Text{/qldiv}</p>', '<div><p style="text-align: center;">Text</p></div>'];
        yield 'end tag at the end of a paragraph' => ['<p>{qldiv}</p><p>Text{/qldiv}</p>', '<div><p>Text</p></div>'];
        yield 'start tag at the end of a paragraph' => ['<p>Intro{qldiv}</p><p>x</p><p>{/qldiv}</p>', '<p>Intro</p><div><p>x</p></div>'];
        yield 'end tag at the beginning of a paragraph' => ['<p>{qldiv}</p><p>x</p><p>{/qldiv}Outro</p>', '<div><p>x</p></div><p>Outro</p>'];
        yield 'one paragraph with both tags' => ['<p>{qldiv class="a"}Text{/qldiv}</p>', '<div class="a"><p>Text</p></div>'];
    }

    #[DataProvider('paragraphs')]
    public function testParagraphsAroundTagsAreResolved(string $text, string $expected): void
    {
        $this->assertSame($expected, $this->parser->replace($text));
    }

    public function testMissingEndTagsAreAdded(): void
    {
        // article 13 of the Carolushaus site uses {qldiv} as end tag by mistake
        $this->assertSame(
            '<div class="handwritten bigger"><p>Text</p><div></div></div>',
            $this->parser->replace('<p>{qldiv class="handwritten bigger"}</p><p>Text</p><p>{qldiv}</p>')
        );
    }

    public function testSurplusEndTagsAreRemoved(): void
    {
        $this->assertSame('a<div>b</div>c', $this->parser->replace('{/qldiv}a{qldiv}b{/qldiv}c{/qldiv}'));
        $this->assertSame('', $this->parser->replace('<p>{/qldiv}</p>'));
    }

    public function testValuesAreEscaped(): void
    {
        $this->assertSame(
            '<div title="a &lt;b&gt; &amp; &quot;c&quot;" class="x&amp;quot; onclick=&amp;quot;alert(1)">y</div>',
            $this->parser->replace('{qldiv title=\'a <b> & "c"\' class=&quot;x&amp;quot; onclick=&amp;quot;alert(1)&quot;}y{/qldiv}')
        );
    }

    public function testEventHandlersAndUnknownAttributesAreDropped(): void
    {
        $this->assertSame(
            '<div class="a" data-id="5" aria-label="Box">x</div>',
            $this->parser->replace('{qldiv class="a" onclick="alert(1)" ONMOUSEOVER=alert(2) href="x" data-id="5" aria-label="Box"}x{/qldiv}')
        );
    }

    public function testBooleanAttribute(): void
    {
        $this->assertSame('<div hidden class="a">x</div>', $this->parser->replace('{qldiv hidden class="a"}x{/qldiv}'));
    }

    public function testAttributeNamesAreLowerCasedAndLastOneWins(): void
    {
        $this->assertSame(['class' => 'b'], $this->parser->parseAttributes('CLASS="a" class="b"'));
    }

    public function testEmptyValue(): void
    {
        $this->assertSame('<div class="">x</div>', $this->parser->replace('{qldiv class=""}x{/qldiv}'));
    }

    public function testStripRemovesTagsAndKeepsParagraphsBalanced(): void
    {
        $this->assertSame(
            '<p>Intro</p><p>Text</p> more',
            $this->parser->strip('<p>Intro{qldiv class="a"}</p><p>{qldiv}</p><p>Text</p>{/qldiv}<p>{/qldiv}</p> more')
        );
    }

    public function testTextWithoutTagsIsReturnedUnchanged(): void
    {
        $this->assertSame('<p>plain</p>', $this->parser->replace('<p>plain</p>'));
        $this->assertSame('<p>plain</p>', $this->parser->strip('<p>plain</p>'));
    }

    public function testIsAllowed(): void
    {
        $this->assertTrue(DivParser::isAllowed('class'));
        $this->assertTrue(DivParser::isAllowed('data-foo-bar'));
        $this->assertTrue(DivParser::isAllowed('aria-hidden'));
        $this->assertFalse(DivParser::isAllowed('onclick'));
        $this->assertFalse(DivParser::isAllowed('data-'));
        $this->assertFalse(DivParser::isAllowed('src'));
    }
}
