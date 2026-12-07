<?php

declare(strict_types=1);

namespace SightPress\Module\Cache;

/**
 * Drops pages from the site's page cache (since 0.7). In the site's container as `PageCachePurger::class`; it only
 * ever touches the site it belongs to. Core purges on its own when pages, menus, settings, the theme, modules,
 * languages, redirects or media change, so a module only calls it for its own content:
 *
 *     $purger->purgeTags(CacheTags::module('acme.events'));   // every page the module rendered
 *     $purger->purgeTags('acme_event:42');                     // only the pages that showed event 42
 *
 * Purges happen before the call returns, on every app server that shares the cache store, and dispatch
 * {@see \SightPress\Module\Event\PageCachePurged}. Purging is cheap and safe to repeat; nothing is purged when the
 * page cache is off.
 *
 * Implemented by core only, so methods can be added in a minor release.
 */
interface PageCachePurger
{
    /**
     * Drops every cached response that has at least one of the tags ({@see CacheTags}).
     *
     * @throws \SightPress\Module\Exception\InvalidValueException for a tag that isn't `kind:id`
     */
    public function purgeTags(string ...$tags): void;

    /**
     * Drops the whole site's page cache, for a change that can show anywhere.
     */
    public function purgeSite(): void;
}
