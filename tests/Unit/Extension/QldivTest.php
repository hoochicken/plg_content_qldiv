<?php

/**
 * @package        plg_content_qldiv
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Content\Qldiv\Tests\Unit\Extension;

use Hoochicken\Plugin\Content\Qldiv\Extension\Qldiv;
use Hoochicken\Plugin\Content\Qldiv\Helper\DivParser;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Qldiv::class)]
#[UsesClass(DivParser::class)]
final class QldivTest extends TestCase
{
    private function prepare(object $item, string $context = 'com_content.article'): object
    {
        $plugin = new Qldiv(['name' => 'qldiv', 'type' => 'content', 'params' => new Registry()]);
        $plugin->onContentPrepare(
            new ContentPrepareEvent('onContentPrepare', ['context' => $context, 'subject' => $item, 'params' => new Registry(), 'page' => 0])
        );

        return $item;
    }

    public function testSubscribesToContentPrepare(): void
    {
        $this->assertSame(['onContentPrepare' => 'onContentPrepare'], Qldiv::getSubscribedEvents());
    }

    public function testReplacesTags(): void
    {
        $item = $this->prepare((object) ['text' => '<p>{qldiv class="grey"}</p><p>Text</p><p>{/qldiv}</p>']);

        $this->assertSame('<div class="grey"><p>Text</p></div>', $item->text);
    }

    public function testIndexerGetsTagsRemoved(): void
    {
        $item = $this->prepare((object) ['text' => '<p>{qldiv class="grey"}</p><p>Text</p><p>{/qldiv}</p>'], 'com_finder.indexer');

        $this->assertSame('<p>Text</p>', $item->text);
    }

    public function testItemWithoutTextOrTagsIsIgnored(): void
    {
        $this->assertSame('<p>plain</p>', $this->prepare((object) ['text' => '<p>plain</p>'])->text);
        $this->assertObjectNotHasProperty('text', $this->prepare((object) ['title' => 'x']));
    }
}
