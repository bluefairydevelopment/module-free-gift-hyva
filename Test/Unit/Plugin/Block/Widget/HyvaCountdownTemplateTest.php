<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Plugin\Block\Widget;

use BlueFairy\FreeGift\Block\Widget\Countdown;
use BlueFairy\FreeGiftHyva\Plugin\Block\Widget\HyvaCountdownTemplate;
use Hyva\Theme\Service\CurrentTheme;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Module\Dir;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A countdown that a merchant places as a widget has no template of its own, and got the Luma one on Hyvä (M2MAP-1256).
 *
 * @covers \BlueFairy\FreeGiftHyva\Plugin\Block\Widget\HyvaCountdownTemplate
 */
class HyvaCountdownTemplateTest extends TestCase
{
    private const LUMA = 'BlueFairy_FreeGift::widget/countdown.phtml';
    private const HYVA = 'BlueFairy_FreeGiftHyva::widget/countdown.phtml';
    private const SHOP = '/shop';
    /** Where Magento keeps the minified copies of templates: Minify Html at Yes, outside developer mode (M2MAP-1261). */
    private const COPIES = self::SHOP . '/var/view_preprocessed/pub/static';
    private const MODULE = '/vendor/bluefairy/module-free-gift';
    private const APP_CODE = '/app/code/BlueFairy/FreeGift';
    private const FILE = '/view/frontend/templates/widget/countdown.phtml';
    private const COPY_IN_THEME = '/app/design/frontend/Shop/hyva/BlueFairy_FreeGift/templates/widget/countdown.phtml';

    /**
     * @dataProvider templates
     */
    #[DataProvider('templates')]
    public function testTheTemplateOfTheCountdown(bool $hyva, ?string $template, string $file, ?string $expected): void
    {
        self::assertSame($expected, $this->template($hyva, $template, self::SHOP . self::MODULE, $file));
    }

    /**
     * @return array<string, array{bool, string|null, string, string|null}>
     */
    public static function templates(): array
    {
        $own = self::SHOP . self::MODULE . self::FILE;

        return [
            'the default, in a Hyvä theme' => [true, self::LUMA, $own, self::HYVA],
            'the default, in a Luma theme' => [false, self::LUMA, $own, self::LUMA],
            'set in layout or in the widget' => [true, 'Shop_Offers::timer.phtml', $own, 'Shop_Offers::timer.phtml'],
            'set to the Hyvä one' => [true, self::HYVA, $own, self::HYVA],
            'none' => [true, null, $own, null],
        ];
    }

    /**
     * The file Magento finds for the default template, in a Hyvä theme.
     *
     * @dataProvider files
     */
    #[DataProvider('files')]
    public function testTheDefaultGivesWayOnlyWhenItIsTheModulesOwnFile(string $module, string $file, string $expected): void
    {
        self::assertSame($expected, $this->template(true, self::LUMA, $module, $file));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function files(): array
    {
        $vendor = self::SHOP . self::MODULE;
        $code   = self::SHOP . self::APP_CODE;
        $linked = '/work/free-gift/FreeGift';

        return [
            'in app/code' => [$code, $code . self::FILE, self::HYVA],
            'in a folder outside the shop' => [$linked, $linked . self::FILE, self::HYVA],
            'a copy in the theme' => [$vendor, self::SHOP . self::COPY_IN_THEME, self::LUMA],
            'another module whose folder starts with the same name' => [$vendor, $vendor . '-x' . self::FILE, self::LUMA],
            'minified, in vendor' => [$vendor, self::COPIES . self::MODULE . self::FILE, self::HYVA],
            'minified, in app/code' => [$code, self::COPIES . self::APP_CODE . self::FILE, self::HYVA],
            'minified, a copy in the theme' => [$vendor, self::COPIES . self::COPY_IN_THEME, self::LUMA],
            'minified, a copy in a theme from Composer' => [
                $vendor,
                self::COPIES . '/vendor/shop/theme/BlueFairy_FreeGift/templates/widget/countdown.phtml',
                self::LUMA,
            ],
            'minified, another module whose folder starts with the same name' => [
                $vendor,
                self::COPIES . self::MODULE . '-x' . self::FILE,
                self::LUMA,
            ],
        ];
    }

    private function template(bool $hyva, ?string $template, string $moduleDir, string $file): ?string
    {
        $theme = $this->createMock(CurrentTheme::class);
        $theme->method('isHyva')->willReturn($hyva);
        $dir = $this->createMock(Dir::class);
        $dir->method('getDir')->with('BlueFairy_FreeGift')->willReturn($moduleDir);
        $block = $this->createMock(Countdown::class);
        $block->method('getTemplateFile')->with(self::LUMA)->willReturn($file);

        // Magento's own list of folders, so that the place of the minified copies is Magento's word and not ours.
        $plugin = new HyvaCountdownTemplate($theme, $dir, new DirectoryList(self::SHOP));

        return $plugin->afterGetTemplate($block, $template);
    }

    public function testThePluginIsDeclaredForTheStorefrontInThePlaceOfTheDataArgument(): void
    {
        $config = simplexml_load_file(dirname(__DIR__, 5) . '/etc/frontend/di.xml');
        self::assertNotFalse($config);

        $type = '//type[@name="' . Countdown::class . '"]';
        $plugins = $config->xpath($type . '/plugin') ?: [];
        self::assertSame([HyvaCountdownTemplate::class], array_map(static fn ($p): string => (string) $p['type'], $plugins));
        self::assertSame([], $config->xpath($type . '/arguments') ?: []);
    }
}
