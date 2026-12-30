<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Package;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * A theme on Tailwind 4 reads module.css, a theme on Tailwind 3 reads tailwind.config.js. Without the second file the
 * progress bar has no height and no colour there (M2MAP-1261). Both name the same templates and the same classes.
 */
#[CoversNothing]
class BothTailwindVersionsKnowTheSameClassesTest extends TestCase
{
    public function testTheTemplatesAreTheSame(): void
    {
        $templates = self::listIn(self::config(), 'content');

        self::assertNotSame([], $templates);
        self::assertSame(self::quoted('/@source\s+"([^"]+)";/', self::css()), $templates);
    }

    public function testTheClassesAreTheSame(): void
    {
        $classes = self::listIn(self::config(), 'safelist');

        self::assertContains('bg-blue-600', $classes);
        self::assertSame(self::quoted('/@source\s+inline\("([^"]+)"\);/', self::css()), $classes);
    }

    public function testAClassInACommentIsNotInTheList(): void
    {
        $config = self::withoutComments("safelist: [\n    'p-1',\n    // 'p-2',\n    /* 'p-3', */\n    'p-4'\n]");

        self::assertSame(['p-1', 'p-4'], self::listIn($config, 'safelist'));
    }

    private static function config(): string
    {
        return self::withoutComments(self::read('tailwind.config.js'));
    }

    private static function css(): string
    {
        return self::withoutComments(self::read('module.css'));
    }

    private static function read(string $name): string
    {
        $file = dirname(__DIR__, 3) . '/view/frontend/tailwind/' . $name;
        self::assertFileExists($file);

        return (string) file_get_contents($file);
    }

    /** A comment starts where a space or a new line follows: the paths have slashes and asterisks too. */
    private static function withoutComments(string $text): string
    {
        return (string) preg_replace(['!/\*\*?\s[\s\S]*?\*/!', '!^\s*//.*$!m'], '', $text);
    }

    /**
     * @return list<string>
     */
    private static function listIn(string $config, string $name): array
    {
        preg_match('/\b' . $name . ':\s*\[([^\]]*)\]/', $config, $list);

        return self::quoted("/'([^']+)'/", $list[1] ?? '');
    }

    /**
     * @return list<string>
     */
    private static function quoted(string $pattern, string $text): array
    {
        preg_match_all($pattern, $text, $found);

        return $found[1];
    }
}
