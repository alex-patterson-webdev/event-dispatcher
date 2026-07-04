<?php

declare(strict_types=1);

namespace Arp\EventDispatcher\Event;

/**
 * @extends \IteratorAggregate<string, mixed>
 * @extends \ArrayAccess<array-key, mixed>
 */
interface ParametersInterface extends \IteratorAggregate, \Countable, \ArrayAccess
{
    public function hasParam(string $name): bool;

    public function getParam(string $name, mixed $default = null): mixed;

    /**
     * @return array<string, mixed>
     */
    public function getParams(): array;

    /**
     * @param array<string, mixed> $params
     */
    public function setParams(array $params): void;

    public function setParam(string $name, mixed $value): void;

    /**
     * @param list<string> $params
     */
    public function removeParams(array $params = []): void;

    public function removeParam(string $name): bool;

    public function count(): int;

    public function isEmpty(): bool;

    /**
     * @return list<string>
     */
    public function getKeys(): array;

    /**
     * @return list<mixed>
     */
    public function getValues(): array;
}
