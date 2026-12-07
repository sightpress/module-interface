<?php

declare(strict_types=1);

namespace SightPress\Module\Tests\Fake;

use SightPress\Module\Cache\CacheTags;
use SightPress\Module\Cache\ReadCache;
use SightPress\Module\Exception\InvalidValueException;
use SightPress\Module\Internal\Guard;

/**
 * An in-memory {@see ReadCache} with core's rules: entries per module, the module's tag always added, values kept as
 * serialised copies (so a module can't depend on getting the same object back), tags purged like core does.
 */
final class FakeReadCache implements ReadCache
{
    /** @var array<string, array{value: string, tags: list<string>}> */
    private array $entries = [];

    public int $computed = 0;

    public function get(string $module, string $key, callable $compute, array $tags = [], ?int $ttl = null): mixed
    {
        $id = $this->id($module, $key);
        if ($ttl !== null && $ttl < 1) {
            throw new InvalidValueException(sprintf('Time to keep "%s" must be at least one second (%d).', $key, $ttl));
        }
        if (isset($this->entries[$id])) {
            return unserialize($this->entries[$id]['value']);
        }
        $checked = [CacheTags::module($module)];
        foreach (Guard::listOfStrings($tags, 'Tags of "' . $key . '"') as $tag) {
            $checked[] = CacheTags::checked($tag);
        }
        ++$this->computed;
        $value = $compute();
        $this->entries[$id] = ['value' => serialize($value), 'tags' => $checked];

        return $value;
    }

    public function delete(string $module, string ...$keys): void
    {
        foreach ($keys as $key) {
            unset($this->entries[$this->id($module, $key)]);
        }
    }

    public function clear(string $module): void
    {
        $this->purge(CacheTags::module($module));
    }

    /**
     * What core does when a tag is purged through the page cache purger.
     */
    public function purge(string $tag): void
    {
        $this->entries = array_filter($this->entries, static fn (array $entry): bool => !in_array($tag, $entry['tags'], true));
    }

    private function id(string $module, string $key): string
    {
        CacheTags::module($module);
        Guard::matches($key, '/^[A-Za-z0-9._-]{1,100}$/', 'Read cache key', 'use letters, digits, ".", "_" and "-"');

        return $module . "\0" . $key;
    }
}
