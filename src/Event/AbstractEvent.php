<?php

declare(strict_types=1);

namespace Arp\EventDispatcher\Event;

abstract class AbstractEvent implements ParametersAwareInterface
{
    use ParametersAwareTrait;

    /**
     * @param ParametersInterface|iterable<array-key, mixed> $params
     */
    public function __construct(iterable $params = [])
    {
        if (!$params instanceof ParametersInterface) {
            $params = new Parameters(is_array($params) ? $params : iterator_to_array($params));
        }

        $this->setParameters($params);
    }
}
