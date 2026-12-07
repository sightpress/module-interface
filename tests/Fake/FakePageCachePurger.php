<?php

declare(strict_types=1);

namespace SightPress\Module\Tests\Fake;

use SightPress\Module\Cache\CacheTags;
use SightPress\Module\Cache\PageCachePurger;

/**
 * Records what a module purged, the way core's purger validates it.
 */
final class FakePageCachePurger implements PageCachePurger
{
    /** @var list<string> */
    public array $tags = [];

    public int $sites = 0;

    public function purgeTags(string ...$tags): void
    {
        foreach ($tags as $tag) {
            $this->tags[] = CacheTags::checked($tag);
        }
    }

    public function purgeSite(): void
    {
        ++$this->sites;
    }
}
