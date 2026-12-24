<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher\Fixtures;

use Arp\EventDispatcher\Listener\ListenerProvider;

final class ExactListenerProvider extends ListenerProvider
{
    protected function resolveEventNames(object $event): array
    {
        return [$this->eventNameResolver->resolveEventName($event)];
    }
}
