<?php

declare(strict_types=1);

namespace SightPress\Module\Tests\Fake\Module;

use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SightPress\Module\Cache\CacheTags;
use SightPress\Module\Cache\ReadCache;

/**
 * The calendar of the fake events module (0.7): a public page that opts into the page cache. It reads its events
 * through the read cache and tags the page with each event it shows, so saving one event drops only the pages that
 * showed it.
 */
final readonly class EventCalendarHandler implements RequestHandlerInterface
{
    /**
     * @param \Closure(): list<array{id: int, title: string}> $events reads the upcoming events from the database
     */
    public function __construct(private ReadCache $cache, private \Closure $events)
    {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $events = $this->cache->get('acme.events', 'calendar', $this->events, ['acme_event:list'], 3600);
        $tags = CacheTags::of($request)->add('acme_event:list');
        $items = '';
        foreach ($events as $event) {
            $tags->add('acme_event:' . $event['id']);
            $items .= '<li>' . htmlspecialchars($event['title']) . '</li>';
        }

        return new Response(200, ['Content-Type' => 'text/html; charset=utf-8'], '<h1>Calendar</h1><ul>' . $items . '</ul>');
    }
}
