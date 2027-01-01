<?php

declare(strict_types=1);

namespace ByTIC\NotifierBuilder\Utility;

/**
 * Class PathsHelpers.
 */
class PathsHelpers
{
    public static function config($path = null): string
    {
        return static::basePath().'/config'.$path;
    }

    public static function basePath(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function migrations($path = null): string
    {
        return static::basePath().'/migrations'.$path;
    }

    public static function assets($path = null): string
    {
        return static::resources().'/assets'.$path;
    }

    public static function resources($path = null): string
    {
        return static::basePath().'/resources'.$path;
    }

    public static function lang($path = null): string
    {
        return static::resources().'/lang'.$path;
    }

    public static function bundle($path = null): string
    {
        return static::basePath().'/src/Bundle'.$path;
    }
}
