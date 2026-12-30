<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Plugin\CustomerData;

use BlueFairy\FreeGiftHyva\Plugin\CustomerData\GiftLabelInMinicart;
use Hyva\Theme\Service\CurrentTheme;
use Magento\Checkout\CustomerData\ItemPoolInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Hyvä's minicart shows the message of a line as an error, and its options as plain details.
 *
 * @covers \BlueFairy\FreeGiftHyva\Plugin\CustomerData\GiftLabelInMinicart
 */
class GiftLabelInMinicartTest extends TestCase
{
    private const LABEL = ['bluefairy_freegift_label' => 'Free'];
    private const SIZE = ['label' => 'Size', 'value' => 'M'];
    private const DETAIL = ['label' => 'Free', 'value' => ''];

    /**
     * @dataProvider lines
     */
    #[DataProvider('lines')]
    public function testTheTextIsADetailInAHyvaTheme(bool $hyva, mixed $line, mixed $expected): void
    {
        $theme = $this->createMock(CurrentTheme::class);
        $theme->method('isHyva')->willReturn($hyva);

        self::assertEquals(
            $expected,
            (new GiftLabelInMinicart($theme))->afterGetItemData($this->createMock(ItemPoolInterface::class), $line)
        );
    }

    /**
     * @return array<string, array{bool, mixed, mixed}>
     */
    public static function lines(): array
    {
        $gift = self::LABEL + ['message' => 'Free', 'options' => [self::SIZE]];

        return [
            'a gift with a size' => [true, $gift, self::LABEL + ['message' => '', 'options' => [self::SIZE, self::DETAIL]]],
            'a message of Magento stays one' => [
                true,
                ['message' => 'Low stock. Free'] + $gift,
                self::LABEL + ['message' => 'Low stock.', 'options' => [self::SIZE, self::DETAIL]],
            ],
            'no options' => [true, self::LABEL, self::LABEL + ['message' => '', 'options' => [self::DETAIL]]],
            'in a Luma theme' => [false, $gift, $gift],
            'a paid line' => [true, ['message' => 'Low stock.'], ['message' => 'Low stock.']],
            'nothing, from another plugin' => [true, null, null],
        ];
    }
}
