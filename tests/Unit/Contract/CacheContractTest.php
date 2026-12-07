<?php

declare(strict_types=1);

namespace SightPress\Module\Tests\Unit\Contract;

use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use SightPress\Module\Cache\CacheTags;
use SightPress\Module\Exception\InvalidValueException;
use SightPress\Module\Tests\Fake\FakePageCachePurger;
use SightPress\Module\Tests\Fake\FakeReadCache;
use SightPress\Module\Tests\Fake\Module\EventCalendarHandler;
use SightPress\Module\Tests\Fake\Module\EventPublished;
use SightPress\Module\Tests\Fake\Module\EventSavedPurge;

/**
 * Contract test for the 0.7 cache additions: the fake events module's calendar, written only against this package,
 * reads through the read cache, tags its page with what it shows, and purges both when an event is saved.
 */
#[CoversNothing]
final class CacheContractTest extends TestCase
{
    public function testACacheablePageTagsWhatItShowsAndReadsThroughTheCache(): void
    {
        $cache = new FakeReadCache();
        $handler = new EventCalendarHandler($cache, static fn (): array => [['id' => 4, 'title' => 'Concert'], ['id' => 9, 'title' => 'Talk']]);
        $tags = new CacheTags();

        $first = $handler->handle(new ServerRequest('GET', '/events/calendar')->withAttribute(CacheTags::ATTRIBUTE, $tags));
        $second = $handler->handle(new ServerRequest('GET', '/events/calendar'));

        self::assertSame('<h1>Calendar</h1><ul><li>Concert</li><li>Talk</li></ul>', (string) $first->getBody());
        self::assertSame((string) $first->getBody(), (string) $second->getBody());
        self::assertSame(['acme_event:list', 'acme_event:4', 'acme_event:9'], $tags->all());
        self::assertSame(1, $cache->computed, 'the second request reads the cached events');
    }

    public function testSavingAnEventPurgesItsPagesAndTheCachedList(): void
    {
        $cache = new FakeReadCache();
        $purger = new FakePageCachePurger();
        $cache->get('acme.events', 'calendar', static fn (): array => []);

        new EventSavedPurge($purger, $cache)(new EventPublished('4'));
        $cache->get('acme.events', 'calendar', static fn (): array => []);

        self::assertSame(['acme_event:4', 'acme_event:list'], $purger->tags);
        self::assertSame(0, $purger->sites);
        self::assertSame(2, $cache->computed);
    }

    public function testEntriesBelongToTheirModuleAndGoWithItsTag(): void
    {
        $cache = new FakeReadCache();
        $cache->get('acme.events', 'next', static fn (): string => 'Concert', ['page:12']);
        $cache->get('acme.tickets', 'next', static fn (): string => 'Ticket');

        self::assertSame('Concert', $cache->get('acme.events', 'next', static fn (): string => 'other'));
        self::assertSame('Ticket', $cache->get('acme.tickets', 'next', static fn (): string => 'other'));
        $cache->purge('page:12');
        self::assertSame('again', $cache->get('acme.events', 'next', static fn (): string => 'again'));
        $cache->clear('acme.tickets');
        self::assertSame('again', $cache->get('acme.tickets', 'next', static fn (): string => 'again'));
        self::assertSame(4, $cache->computed);
    }

    public function testTheCacheRefusesWhatCoreRefuses(): void
    {
        $cache = new FakeReadCache();
        $refused = 0;
        foreach ([
            static fn (): mixed => $cache->get('acme.events', 'a key', static fn (): int => 1),
            static fn (): mixed => $cache->get('Acme Events', 'next', static fn (): int => 1),
            static fn (): mixed => $cache->get('acme.events', 'next', static fn (): int => 1, ['page 12']),
            static fn (): mixed => $cache->get('acme.events', 'next', static fn (): int => 1, [], 0),
            static function (): void {
                new FakePageCachePurger()->purgeTags('everything');
            },
        ] as $call) {
            try {
                $call();
            } catch (InvalidValueException) {
                ++$refused;
            }
        }

        self::assertSame(5, $refused);
    }
}
