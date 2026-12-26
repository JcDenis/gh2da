<?php

namespace Dotclear\Plugin\Fake;

use Dotclear\Database\MetaRecord as Record;
use Dotclear\Test\Schema;

// Compatible with the new parameters: nothing to report
class SignatureOk extends Schema
{
    public static function typed(Record $rs, mixed $absolute = false): string
    {
        return '';
    }

    public static function added(string $a, #[\SensitiveParameter] ?array $b = ['x' => [1, 2]], ...$more): void
    {
    }

    public function required(string $a, int $b = 0): void
    {
    }

    public function renamed(string $new): void
    {
    }
}

class SignatureUntyped extends Schema
{
    public static function typed(Record $rs, $absolute = false): string
    {
        return '';
    }

    public static function added(...$args): void
    {
    }
}

// Not compatible, or in doubt: reported
class SignatureKo extends Schema
{
    public static function typed(Record $rs, bool $absolute = false): string
    {
        return '';
    }

    public static function added(string $a): void
    {
    }

    public function required(string $a): void
    {
    }

    public function renamed(string $old): void
    {
    }
}

class SignatureOther extends Schema
{
    public static function typed(Schema $rs, bool|int $absolute): string
    {
        return '';
    }

    public static function added(string $a, ?array $b = null, int $c): void
    {
    }
}
