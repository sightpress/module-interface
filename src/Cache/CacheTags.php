<?php

declare(strict_types=1);

namespace SightPress\Module\Cache;

use Psr\Http\Message\ServerRequestInterface;
use SightPress\Module\Internal\Guard;

/**
 * The cache tags of one response (since 0.7): what it shows, so core can drop it from the page cache the moment one of
 * those things changes. Core keeps one per request; a handler adds to it with {@see of()}:
 *
 *     CacheTags::of($request)->add(CacheTags::module('acme.events'), CacheTags::page(12), 'acme_event:42');
 *
 * A tag is a kind and an id joined by a colon, for example `page:12`, `menu:main` or `module:acme.events`. Core's
 * own kinds are `page`, `menu`, `media`, `settings`, `profile`, `theme` and `module`; a module may add its own kinds
 * (`acme_event:42`) and purge them through {@see PageCachePurger}. Core tags every response of a module route with
 * `module:<id>` already, so turning a module off or purging its tag drops everything it rendered.
 *
 * Tags only matter for a route that opted in with `cacheable: true` ({@see \SightPress\Module\Routing\Route}); on
 * any other route, and when the page cache is off, they are collected and ignored.
 */
final class CacheTags
{
    /** The request attribute core puts the response's tags in. */
    public const string ATTRIBUTE = self::class;

    /** A tag: a lower-case kind, a colon and an id of letters, digits, `.`, `_` or `-`; at most 120 characters. */
    public const string TAG = '/^(?=.{3,120}$)[a-z][a-z0-9_]*:[A-Za-z0-9._-]+$/';

    /** @var array<string, true> */
    private array $tags = [];

    /**
     * The tags of the response to `$request`. Outside a request core answers (a test, a command), a new empty set
     * that nobody reads, so a handler never has to check.
     */
    public static function of(ServerRequestInterface $request): self
    {
        $tags = $request->getAttribute(self::ATTRIBUTE);

        return $tags instanceof self ? $tags : new self();
    }

    /**
     * @throws \SightPress\Module\Exception\InvalidValueException for a tag that isn't `kind:id`
     */
    public function add(string ...$tags): self
    {
        foreach ($tags as $tag) {
            $this->tags[self::checked($tag)] = true;
        }

        return $this;
    }

    public function has(string $tag): bool
    {
        return isset($this->tags[$tag]);
    }

    /**
     * @return list<string> in the order they were first added
     */
    public function all(): array
    {
        return array_keys($this->tags);
    }

    /**
     * `page:<id>`: a page the response shows (its content, title, address or place in a list).
     */
    public static function page(int $id): string
    {
        return 'page:' . Guard::notNegative($id, 'Page id');
    }

    /**
     * `menu:<name>`: a menu the response shows, for example `menu:main`.
     */
    public static function menu(string $name): string
    {
        return self::checked('menu:' . $name);
    }

    /**
     * `module:<id>`: everything a module rendered, for example `module:acme.events`.
     */
    public static function module(string $moduleId): string
    {
        return self::checked('module:' . $moduleId);
    }

    /**
     * @throws \SightPress\Module\Exception\InvalidValueException
     */
    public static function checked(string $tag): string
    {
        return Guard::matches($tag, self::TAG, 'Cache tag', 'use a kind and an id joined by a colon, for example "page:12" or "acme_event:42"');
    }
}
