<?php

declare(strict_types=1);

namespace SightPress\Module\Cache;

/**
 * A read-through cache for a module's settings and lookups (since 0.7): the answer to a question that is asked on
 * many requests and changes rarely, kept per site and per module so it is read from the database once. In the site's
 * container as `ReadCache::class`:
 *
 *     $next = $cache->get('acme.events', 'next_event', fn (): ?array => $this->events->next(), ['acme_event:list']);
 *
 * Each entry belongs to its module: the same key in two modules is two entries, and the module's tag
 * (`module:<id>`) is always added, so turning the module off, or purging its tag through {@see PageCachePurger},
 * drops its entries with its pages. Any other tag given with the entry drops it too when it is purged. Values must
 * be serialisable (scalars, arrays, plain objects); never cache personal data or anything that depends on who asks.
 *
 * Implemented by core only, so methods can be added in a minor release.
 */
interface ReadCache
{
    /**
     * The cached value, or `$compute()`'s result, which is kept for next time.
     *
     * @template T
     *
     * @param string       $module  the module the entry belongs to, for example `acme.events`
     * @param string       $key     letters, digits, `.`, `_` and `-`, for example `next_event`
     * @param callable(): T $compute reads the value when it isn't cached
     * @param list<string> $tags    more {@see CacheTags} that drop the entry when purged
     * @param int|null     $ttl     seconds to keep it at most; null keeps it until a purge
     *
     * @return T
     *
     * @throws \SightPress\Module\Exception\InvalidValueException for a bad module id, key, tag or ttl
     */
    public function get(string $module, string $key, callable $compute, array $tags = [], ?int $ttl = null): mixed;

    /**
     * Drops entries of the module, for example after the module saved what they were read from.
     */
    public function delete(string $module, string ...$keys): void;

    /**
     * Drops every entry of the module.
     */
    public function clear(string $module): void;
}
