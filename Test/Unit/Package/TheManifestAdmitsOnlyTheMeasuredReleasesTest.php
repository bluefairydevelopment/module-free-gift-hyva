<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Package;

use Composer\Semver\Semver;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * What Composer admits, what was measured and what the README says are the same thing.
 *
 * PHP 8.4 is measured on m248/m248c, 8.5 on m249/m249c and 8.3 on m283 (Open Source 2.4.8-p5 under
 * PHP 8.3, the only rig install that can measure 8.3). The package once declared `~8.4.0 || ~8.5.0`
 * while requiring `magento/framework ~103.0.8`, which admits Magento 2.4.8, and 2.4.8 supports PHP
 * 8.3: a package that excludes a PHP version its Magento release supports cannot be listed on the
 * Adobe Marketplace. Read with Composer's own parser, as `composer require` judges it.
 */
#[CoversNothing]
class TheManifestAdmitsOnlyTheMeasuredReleasesTest extends TestCase
{
    private const PHP_MEASURED = ['8.3.35', '8.4.26', '8.5.11'];
    private const PHP_NOT = ['8.2.29', '8.6.0'];
    private const FRAMEWORK_MEASURED = ['103.0.8-p5', '103.0.9'];
    private const FRAMEWORK_NOT = ['103.0.7', '103.1.0', '104.0.0'];

    /**
     * @return array<string, string>
     */
    private static function composerRequire(): array
    {
        $json = json_decode((string) file_get_contents(dirname(__DIR__, 3) . '/composer.json'), true);
        self::assertIsArray($json);
        self::assertIsArray($json['require'] ?? null);

        return $json['require'];
    }

    public function testThePhpConstraintAdmitsEveryMeasuredLineAndNoOther(): void
    {
        $constraint = (string) (self::composerRequire()['php'] ?? '');
        foreach (self::PHP_MEASURED as $php) {
            self::assertTrue(Semver::satisfies($php, $constraint), "php \"{$constraint}\" refuses {$php}");
        }
        foreach (self::PHP_NOT as $php) {
            self::assertFalse(Semver::satisfies($php, $constraint), "php \"{$constraint}\" admits {$php}");
        }
    }

    public function testTheFrameworkConstraintAdmitsTheMeasuredReleasesAndRefusesTheOthers(): void
    {
        $constraint = (string) (self::composerRequire()['magento/framework'] ?? '');
        foreach (self::FRAMEWORK_MEASURED as $v) {
            self::assertTrue(Semver::satisfies($v, $constraint), "magento/framework \"{$constraint}\" refuses {$v}");
        }
        foreach (self::FRAMEWORK_NOT as $v) {
            self::assertFalse(Semver::satisfies($v, $constraint), "magento/framework \"{$constraint}\" admits {$v}");
        }
    }

    public function testTheReadmeSaysWhatTheManifestAdmits(): void
    {
        $readme = (string) file_get_contents(dirname(__DIR__, 3) . '/README.md');
        self::assertStringContainsString('| PHP | 8.3, 8.4 or 8.5', $readme);
        self::assertStringNotContainsString('not 8.3', $readme);
    }
}
