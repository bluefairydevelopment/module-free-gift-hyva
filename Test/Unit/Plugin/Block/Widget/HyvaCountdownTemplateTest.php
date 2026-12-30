<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Plugin\Block\Widget;

use BlueFairy\FreeGift\Block\Widget\Countdown;
use BlueFairy\FreeGiftHyva\Plugin\Block\Widget\HyvaCountdownTemplate;
use Hyva\Theme\Service\CurrentTheme;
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
    private const MODULE = '/shop/vendor/bluefairy/module-free-gift';
    private const FILE = '/view/frontend/templates/widget/countdown.phtml';

    /**
     * @dataProvider templates
     */
    #[DataProvider('templates')]
    public function testTheTemplateOfTheCountdown(bool $hyva, ?string $template, string $file, ?string $expected): void
    {
        $theme = $this->createMock(CurrentTheme::class);
        $theme->method('isHyva')->willReturn($hyva);
        $dir = $this->createMock(Dir::class);
        $dir->method('getDir')->with('BlueFairy_FreeGift')->willReturn(self::MODULE);
        $block = $this->createMock(Countdown::class);
        $block->method('getTemplateFile')->with(self::LUMA)->willReturn($file);

        self::assertSame($expected, (new HyvaCountdownTemplate($theme, $dir))->afterGetTemplate($block, $template));
    }

    /**
     * @return array<string, array{bool, string|null, string, string|null}>
     */
    public static function templates(): array
    {
        $own = self::MODULE . self::FILE;

        return [
            'the default, in a Hyvä theme' => [true, self::LUMA, $own, self::HYVA],
            'the default, in a Luma theme' => [false, self::LUMA, $own, self::LUMA],
            'set in layout or in the widget' => [true, 'Shop_Offers::timer.phtml', $own, 'Shop_Offers::timer.phtml'],
            'set to the Hyvä one' => [true, self::HYVA, $own, self::HYVA],
            'none' => [true, null, $own, null],
            'a copy of the default in the theme' => [
                true,
                self::LUMA,
                '/shop/app/design/frontend/Shop/hyva/BlueFairy_FreeGift/templates/widget/countdown.phtml',
                self::LUMA,
            ],
            'a module whose folder starts with the same name' => [true, self::LUMA, self::MODULE . '-x' . self::FILE, self::LUMA],
        ];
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
