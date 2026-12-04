<?php

declare(strict_types=1);

namespace Eekes\SuluTranslationsBundle\Infrastructure\Symfony\CacheWarmer;

use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;

/**
 * Opens or closes the cache warmup window, registered twice: once with the highest warmer
 * priority there is and once with the lowest.
 *
 * Other warmers call `trans()` - Sulu's form metadata warmer does, while it parses the form
 * XML. Enriching those calls from the database would load Doctrine metadata before Doctrine's
 * own metadata warmer runs, which DoctrineBundle 3 refuses, and would bake database values into
 * cached files that are meant to hold only what ships with the code.
 *
 * Neither instance is optional: the kernel runs only the non-optional warmers when it boots
 * with a fresh container, and `cache:warmup --no-optional-warmers` does the same.
 *
 * @internal
 */
final class CacheWarmupBoundary implements CacheWarmerInterface
{
    public function __construct(
        private readonly CacheWarmupState $state,
        private readonly bool $opens,
    ) {
    }

    public function isOptional(): bool
    {
        return false;
    }

    /**
     * @return string[]
     */
    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        if ($this->opens) {
            $this->state->begin();
        } else {
            $this->state->end();
        }

        return [];
    }
}
