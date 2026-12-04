<?php

declare(strict_types=1);

namespace Eekes\SuluTranslationsBundle\Tests\Functional;

use Eekes\SuluTranslationsBundle\Tests\Application\Kernel;
use PHPUnit\Framework\TestCase;
use Sulu\Component\HttpKernel\SuluKernel;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerAggregate;

/**
 * A deploy warms the cache of a production kernel before anything serves a request. Sulu's
 * form metadata warmer calls `trans()` while it parses the form XML, and enriching that call
 * from the database loads our Doctrine metadata before Doctrine's own warmer has run.
 * DoctrineBundle 3 then refuses to warm its metadata cache and the deploy fails.
 *
 * The kernel gets a cache directory of its own, so nothing a previous test or run warmed can
 * hide the failure. It is the admin context, where Sulu's form metadata warmer lives; the test
 * application's website context is not a full Sulu website (it has no Sulu security), so it
 * cannot boot on its own.
 */
class CacheWarmupTest extends TestCase
{
    private ?Kernel $kernel = null;

    protected function tearDown(): void
    {
        if (null !== $this->kernel) {
            $cacheDir = $this->kernel->getCacheDir();
            $this->kernel->shutdown();
            (new Filesystem())->remove($cacheDir);
            $this->kernel = null;
        }

        parent::tearDown();
    }

    public function testAProductionCacheWarmupSucceeds(): void
    {
        $this->kernel = new Kernel('test', false, SuluKernel::CONTEXT_ADMIN);
        $this->kernel->setCacheSuffix('_warmup_' . \getmypid());
        (new Filesystem())->remove($this->kernel->getCacheDir());

        // Booting a fresh kernel runs the non-optional warmers; `cache:warmup` then runs all of
        // them, the optional ones included.
        $this->kernel->boot();

        /** @var CacheWarmerAggregate $warmer */
        $warmer = $this->kernel->getContainer()->get('cache_warmer');
        $warmer->enableOptionalWarmers();
        $warmer->warmUp($this->kernel->getCacheDir(), $this->kernel->getBuildDir());

        $this->addToAssertionCount(1);
    }
}
