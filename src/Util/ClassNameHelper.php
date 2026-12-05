<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Util;

final class ClassNameHelper
{
    public static function short(string $class): string
    {
        $position = strrpos($class, '\\');

        return $position === false ? $class : substr($class, $position + 1);
    }
}
