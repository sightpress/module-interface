<?php

declare(strict_types=1);

namespace SightPress\Module\Event;

use SightPress\Module\Cache\CacheTags;
use SightPress\Module\Exception\InvalidValueException;
use SightPress\Module\Internal\Guard;

/**
 * Pages were dropped from the site's page cache (since 0.7): by tag, or the whole site. A module that keeps copies of
 * pages elsewhere (a CDN, a search provider) can follow. Part of the stable event list (1.0 API).
 */
final readonly class PageCachePurged
{
    /** @var list<string> */
    public array $tags;

    /**
     * @param list<string> $tags      the tags purged ({@see CacheTags}); empty when the whole site was
     * @param bool         $wholeSite the whole site's page cache was dropped
     * @param int|null     $actorId   the admin who cleared it from *Settings → Performance*; null for an automatic
     *                                purge or the command line
     */
    public function __construct(
        array $tags,
        public bool $wholeSite,
        public ?int $actorId = null,
    ) {
        $checked = [];
        foreach (Guard::listOfStrings($tags, 'Purged tags') as $tag) {
            $checked[] = CacheTags::checked($tag);
        }
        if ($wholeSite === ($checked !== [])) {
            throw new InvalidValueException('A page cache purge names its tags or the whole site, not both or neither.');
        }
        $this->tags = $checked;
    }

    public function has(string $tag): bool
    {
        return $this->wholeSite || in_array($tag, $this->tags, true);
    }
}
