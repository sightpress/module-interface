<?php

declare(strict_types=1);

namespace SightPress\Module\Tests\Unit\Cache;

use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use SightPress\Module\Cache\CacheTags;
use SightPress\Module\Exception\InvalidValueException;
use SightPress\Module\Internal\Guard;

#[CoversClass(CacheTags::class)]
#[UsesClass(Guard::class)]
final class CacheTagsTest extends TestCase
{
    public function testAHandlerAddsToTheTagsCoreKeepsForTheRequest(): void
    {
        $tags = new CacheTags();
        $request = new ServerRequest('GET', '/events')->withAttribute(CacheTags::ATTRIBUTE, $tags);

        CacheTags::of($request)->add(CacheTags::module('acme.events'), CacheTags::page(12))->add('acme_event:42', 'page:12');

        self::assertSame(['module:acme.events', 'page:12', 'acme_event:42'], $tags->all());
        self::assertTrue($tags->has('acme_event:42'));
        self::assertFalse($tags->has('page:13'));
    }

    public function testOutsideARequestCoreAnswersTheTagsGoNowhere(): void
    {
        $request = new ServerRequest('GET', '/events');

        CacheTags::of($request)->add('page:1');

        self::assertSame([], CacheTags::of($request)->all());
    }

    public function testCoreKinds(): void
    {
        self::assertSame('page:0', CacheTags::page(0));
        self::assertSame('menu:main', CacheTags::menu('main'));
        self::assertSame('module:acme.events', CacheTags::module('acme.events'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badTags(): iterable
    {
        yield 'no kind' => ['12'];
        yield 'empty id' => ['page:'];
        yield 'upper-case kind' => ['Page:12'];
        yield 'space' => ['menu:main menu'];
        yield 'two colons' => ['a:b:c'];
        yield 'too long' => ['acme:' . str_repeat('x', 116)];
    }

    #[DataProvider('badTags')]
    public function testRefusesATagThatIsNotKindAndId(string $tag): void
    {
        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('Cache tag is not valid');

        new CacheTags()->add($tag);
    }

    public function testRefusesANegativePageId(): void
    {
        $this->expectException(InvalidValueException::class);

        CacheTags::page(-1);
    }

    public function testRefusesABadMenuOrModule(): void
    {
        $this->expectException(InvalidValueException::class);

        CacheTags::menu('main menu');
    }

    public function testTheLongestTagIsAllowed(): void
    {
        self::assertSame(120, strlen(CacheTags::checked('acme:' . str_repeat('x', 115))));
    }
}
