<?php

declare(strict_types=1);

namespace Eekes\SuluTranslationsBundle\Infrastructure\Doctrine;

use Doctrine\ORM\QueryBuilder;

/**
 * The order direction for `QueryBuilder::orderBy()` in the form the installed ORM takes.
 *
 * ORM 3.8 deprecates the "ASC"/"DESC" strings in favour of the `SortDirection` enum; older
 * versions concatenate the argument into DQL and break on an enum. The enum is passed only
 * when the installed query builder declares it.
 *
 * @internal
 */
final class SortOrder
{
    private static ?bool $enumSupported = null;

    /**
     * @return \SortDirection|'ASC'
     */
    public static function ascending(): mixed
    {
        return self::enumSupported() ? \SortDirection::Ascending : 'ASC';
    }

    /**
     * @return \SortDirection|'DESC'
     */
    public static function descending(): mixed
    {
        return self::enumSupported() ? \SortDirection::Descending : 'DESC';
    }

    private static function enumSupported(): bool
    {
        if (null === self::$enumSupported) {
            $type = (new \ReflectionParameter([QueryBuilder::class, 'orderBy'], 'order'))->getType();

            self::$enumSupported = \enum_exists(\SortDirection::class)
                && null !== $type
                && \str_contains((string) $type, 'SortDirection');
        }

        return self::$enumSupported;
    }
}
