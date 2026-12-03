<?php

declare(strict_types=1);

namespace Tests;

use ArrayObject;
use EugeneErg\HttpProviderIcuI18nTranslator\Batch\Chunks;
use EugeneErg\HttpProviderIcuI18nTranslator\Cache\CachedValue;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Tests\Support\ArrayCache;

use function str_repeat;
use function strlen;

/**
 * @internal
 */
final class ChunksAndCacheTest extends TestCase
{
    #[Test]
    public function itemsAreSplitByCountAndSizeKeepingTheirKeys(): void
    {
        $chunks = (new Chunks(maxItems: 2, maxSize: 10))->split([3 => 'aa', 5 => 'bb', 7 => 'cc', 9 => str_repeat('x', 12), 11 => 'dd'], strlen(...));

        $this->assertSame([[3 => 'aa', 5 => 'bb'], [7 => 'cc'], [9 => str_repeat('x', 12)], [11 => 'dd']], $chunks);
        $this->assertSame([], (new Chunks(1, 1))->split([], strlen(...)));
    }

    #[Test]
    public function aValueIsAskedOncePerObjectAndPerTtl(): void
    {
        $cache = new ArrayCache();
        $asked = 0;
        $fetch = static function () use (&$asked): ArrayObject {
            ++$asked;

            return new ArrayObject(['de']);
        };

        $first = new CachedValue(ArrayObject::class, 'languages', $cache, 3600);
        $this->assertSame($first->get($fetch), $first->get($fetch));
        (new CachedValue(ArrayObject::class, 'languages', $cache, 3600))->get($fetch);

        $this->assertSame(1, $asked);
        $this->assertSame(3600, $cache->ttls['languages']);
    }

    #[Test]
    public function somethingElseInTheCacheIsAskedAgain(): void
    {
        $cache = new ArrayCache();
        $cache->values['languages'] = new stdClass();

        $value = (new CachedValue(ArrayObject::class, 'languages', $cache))->get(static fn (): ArrayObject => new ArrayObject([]));

        $this->assertSame($value, $cache->values['languages']);
        $this->assertSame(86_400, $cache->ttls['languages']);
    }

    #[Test]
    public function withoutACacheTheObjectKeepsTheValue(): void
    {
        $value = new CachedValue(stdClass::class, 'x');
        $first = $value->get(static fn (): stdClass => new stdClass());

        $this->assertSame($first, $value->get(static fn (): stdClass => new stdClass()));
    }
}
