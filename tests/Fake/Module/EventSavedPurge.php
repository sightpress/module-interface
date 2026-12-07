<?php

declare(strict_types=1);

namespace SightPress\Module\Tests\Fake\Module;

use SightPress\Module\Cache\PageCachePurger;
use SightPress\Module\Cache\ReadCache;

/**
 * What the fake events module does after an event is saved (0.7): the read cache entry is dropped, and so are the
 * pages that showed the event, and the lists of events.
 */
final readonly class EventSavedPurge
{
    public function __construct(private PageCachePurger $purger, private ReadCache $cache)
    {
    }

    public function __invoke(EventPublished $event): void
    {
        $this->cache->delete('acme.events', 'calendar');
        $this->purger->purgeTags('acme_event:' . $event->eventId, 'acme_event:list');
    }
}
