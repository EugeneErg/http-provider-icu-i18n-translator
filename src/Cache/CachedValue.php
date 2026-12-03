<?php

declare(strict_types=1);

namespace EugeneErg\HttpProviderIcuI18nTranslator\Cache;

use Closure;
use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException;

/**
 * A value asked of a service once per object, and once per TTL when a PSR-16 cache is given: the language
 * list of a provider, shared by the processes of a web server.
 *
 * @template T of object
 */
final class CachedValue
{
    /**
     * @var T|null
     */
    private object|null $value = null;

    /**
     * @param class-string<T> $class what the cache must hold; anything else is asked again
     * @param int<1, max> $ttl seconds
     */
    public function __construct(
        private readonly string $class,
        private readonly string $key,
        private readonly CacheInterface|null $cache = null,
        private readonly int $ttl = 86_400,
    ) {
    }

    /**
     * @param Closure(): T $fetch
     *
     * @return T
     *
     * @throws InvalidArgumentException
     */
    public function get(Closure $fetch): object
    {
        if ($this->value !== null) {
            return $this->value;
        }

        $cached = $this->cache?->get($this->key);

        if (!$cached instanceof $this->class) {
            $cached = $fetch();
            $this->cache?->set($this->key, $cached, $this->ttl);
        }

        return $this->value = $cached;
    }
}
