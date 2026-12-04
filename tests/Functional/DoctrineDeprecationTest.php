<?php

declare(strict_types=1);

namespace Eekes\SuluTranslationsBundle\Tests\Functional;

use Doctrine\Deprecations\Deprecation;
use Doctrine\ORM\Mapping\ClassMetadataFactory;
use Eekes\SuluTranslationsBundle\Domain\Model\CatalogueState;
use Eekes\SuluTranslationsBundle\Domain\Model\Translation;
use Eekes\SuluTranslationsBundle\Domain\Model\TranslationKey;
use Eekes\SuluTranslationsBundle\Domain\Model\TranslationVersion;

/**
 * Doctrine reports its deprecations through `doctrine/deprecations`, which stays silent unless
 * something switches it on. DoctrineBundle does in a consumer's debug mode, so a deprecation
 * that never reaches PHPUnit's gate still lands in every log line of a consuming project.
 *
 * ORM 3.8 deprecates "ASC"/"DESC" strings as an order direction, in the mapping and in the
 * query builder alike, in favour of the `SortDirection` enum. The lowest ORM this bundle
 * allows predates that enum, so the bundle must pass whichever form the installed ORM takes.
 */
class DoctrineDeprecationTest extends TranslationsTestCase
{
    private const SORT_DIRECTION_DEPRECATION = 'https://github.com/doctrine/orm/issues/11313';

    protected function setUp(): void
    {
        parent::setUp();

        Deprecation::enableTrackingDeprecations();
    }

    protected function tearDown(): void
    {
        Deprecation::disable();

        parent::tearDown();
    }

    public function testTheMappingUsesNoDeprecatedOrderDirection(): void
    {
        // A factory without a cache reads the mapping again instead of reusing the warmed one.
        $factory = new ClassMetadataFactory();
        $factory->setEntityManager(self::getEntityManager());

        $before = $this->sortDirectionDeprecations();

        foreach ([Translation::class, TranslationKey::class, TranslationVersion::class, CatalogueState::class] as $class) {
            $factory->getMetadataFor($class);
        }

        self::assertSame($before, $this->sortDirectionDeprecations());
    }

    public function testTheRepositoriesUseNoDeprecatedOrderDirection(): void
    {
        $translation = self::givenTranslation('homepage.title', 'en', 'Hello');

        $before = $this->sortDirectionDeprecations();

        $versions = self::getVersionRepository();
        $versions->findByTranslation($translation);
        $versions->prune($translation, 10);

        $translations = self::getTranslationRepository();
        $translations->findForSearchAndReplace('en', 'Hello');
        $translations->findLocales();

        $keys = self::getKeyRepository();
        $keys->findForPlaceholderSync();
        $keys->findDomains();
        $keys->findUnused([], new \DateTimeImmutable());
        $keys->findOrphanedBefore(new \DateTimeImmutable());

        self::assertSame($before, $this->sortDirectionDeprecations());
    }

    private function sortDirectionDeprecations(): int
    {
        return Deprecation::getTriggeredDeprecations()[self::SORT_DIRECTION_DEPRECATION] ?? 0;
    }
}
