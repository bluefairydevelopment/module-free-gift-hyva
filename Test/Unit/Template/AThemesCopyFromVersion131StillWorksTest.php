<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Template;

use BlueFairy\FreeGift\ViewModel\Cart\GiftPopup;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A theme can have its own copy of the HTML of version 1.3.1, with the names of that version (M2MAP-1283).
 *
 * Test/_files/1.3.1 has the files of that version as they were released. Test/Js runs the components with the names of
 * this HTML, and the browser walkthrough of the core module puts the files into a theme.
 *
 * @coversNothing
 */
#[CoversNothing]
class AThemesCopyFromVersion131StillWorksTest extends TestCase
{
    private const TEMPLATES = __DIR__ . '/../../../view/frontend/templates/';
    private const COPIES = __DIR__ . '/../../_files/1.3.1/';

    /**
     * @return array<string, array{string, string, string}> the file, its Git hash in v1.3.1, its component
     */
    public static function copies(): array
    {
        return [
            'popup' => ['cart/gift-popup.phtml', 'e69b470948f247776248aa68c57272f92a92eb08', 'freeGiftPopup'],
            'bar' => ['cart/progress-bar.phtml', 'ae7e135a1fb292253e353c13c47fb5ceea6f8af3', 'freeGiftProgressBar'],
            'countdown' => ['widget/countdown.phtml', 'a969b5fb381bfb4093cb00e774aad50aba996ba9', 'freeGiftCountdown'],
        ];
    }

    /**
     * After a cart change only the scripts of the cart page are there.
     *
     * @dataProvider copies
     */
    #[DataProvider('copies')]
    public function testTheCartPageHasTheComponentThatTheCopyNames(string $file, string $hash, string $component): void
    {
        $copy = (string) file_get_contents(self::COPIES . $file);
        self::assertSame($hash, sha1('blob ' . strlen($copy) . "\0" . $copy), 'the file is not the one of 1.3.1');
        self::assertSame([$component], StrictCspTemplateTest::xDataNames($copy));

        self::assertContains($component, StrictCspTemplateTest::registeredComponents(
            file_get_contents(self::TEMPLATES . 'cart/components.phtml')
            . file_get_contents(self::TEMPLATES . 'widget/countdown-component.phtml')
        ));
    }

    /**
     * The copy of the popup asks the core for things that this version does not use any more.
     */
    public function testTheCoreStillHasWhatTheCopyOfThePopupAsksFor(): void
    {
        $copy = (string) file_get_contents(self::COPIES . 'cart/gift-popup.phtml');
        preg_match_all('/\$viewModel->(\w+)\(/', $copy, $methods);
        preg_match_all("/\\\$rule\['(\w+)'\]/", $copy, $keys);
        self::assertContains('getEligibleRules', $methods[1]);
        self::assertContains('limit_reached', $keys[1]);

        foreach (array_unique($methods[1]) as $method) {
            self::assertTrue(method_exists(GiftPopup::class, $method), $method);
        }
        $viewModel = (string) file_get_contents((string) (new \ReflectionClass(GiftPopup::class))->getFileName());
        foreach (array_unique($keys[1]) as $key) {
            self::assertStringContainsString("'" . $key . "'", $viewModel);
        }
    }
}
