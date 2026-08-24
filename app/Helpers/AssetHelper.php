<?php

namespace App\Helpers;

use Illuminate\Support\Str;

class AssetHelper
{
    public static function url(string $path, string $folder = 'public'): string
    {
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return asset('storage/' . $path);
    }

    public static function cover(string $path): string
    {
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (empty($path)) {
            return asset('/storage/images/default-book.png');
        }

        return asset('/storage/' . $path);
    }

    public static function ebook(string $path): string
    {
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (empty($path)) {
            return null;
        }

        return asset('/storage/' . $path);
    }

    public static function image(?string $path, string $default = 'images/default.png'): string
    {
        if (empty($path)) {
            return asset('/storage/'.$default);
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return asset('storage/' . $path);
    }
}
