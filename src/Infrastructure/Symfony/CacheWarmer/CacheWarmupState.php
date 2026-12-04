<?php

declare(strict_types=1);

namespace Eekes\SuluTranslationsBundle\Infrastructure\Symfony\CacheWarmer;

use Symfony\Contracts\Service\ResetInterface;

/**
 * Whether the container's cache warmers are running right now.
 *
 * Symfony has no signal for it, so two warmers of our own set and clear it: one that runs
 * before every other warmer and one that runs after. The translator reads it to stay away from
 * the database while the cache warms - see `CacheWarmupBoundary`.
 *
 * @internal
 */
final class CacheWarmupState implements ResetInterface
{
    private bool $warming = false;

    public function begin(): void
    {
        $this->warming = true;
    }

    public function end(): void
    {
        $this->warming = false;
    }

    public function isWarming(): bool
    {
        return $this->warming;
    }

    /**
     * A warmer that throws never reaches the closing boundary. A long-running process that
     * survives it must not stay "warming" for the rest of its life.
     */
    public function reset(): void
    {
        $this->warming = false;
    }
}
