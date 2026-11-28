<?php

/**
 * @package        plg_content_qldiv
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Plugin\Content\Qldiv\Extension;

use Hoochicken\Plugin\Content\Qldiv\Helper\DivParser;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Content plugin "qldiv": {qldiv class="grey"}text{/qldiv} becomes <div class="grey">text</div>.
 */
final class Qldiv extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare' => 'onContentPrepare',
        ];
    }

    public function onContentPrepare(ContentPrepareEvent $event): void
    {
        $item = $event->getItem();
        if (!isset($item->text) || !\is_string($item->text) || !DivParser::hasTags($item->text)) {
            return;
        }

        $parser = new DivParser();

        // the search index gets the text without tags and without the extra markup
        $item->text = 'com_finder.indexer' === $event->getContext()
            ? $parser->strip($item->text)
            : $parser->replace($item->text);
    }
}
