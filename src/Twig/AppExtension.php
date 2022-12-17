<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function getFunctions()
    {
        return [
            new TwigFunction('asset_exists', [$this, 'asset_exists']),
        ];
    }

    public function asset_exists(string $path)
    {
        return is_file($path);
    }
}