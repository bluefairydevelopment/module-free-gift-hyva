<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Template;

use BlueFairy\FreeGift\ViewModel\Cart\GiftPopup;
use Hyva\Theme\ViewModel\HyvaCsp;
use Magento\Framework\View\Element\Template;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * After a cart change Hyvä replaces #maincontent, and under a strict Content Security Policy it drops the scripts in
 * the new content. So the cart page registers the components in before.body.end, whether or not a rule is met
 * (M2MAP-1255).
 *
 * @coversNothing
 */
#[CoversNothing]
class TheComponentsAreOutsideWhatHyvaReplacesTest extends TestCase
{
    private const VIEW = __DIR__ . '/../../../view/frontend/';
    private const COUNTDOWN_COMPONENT = 'BlueFairy_FreeGiftHyva::widget/countdown-component.phtml';

    public function testTheCartPageHasTheComponentsInBeforeBodyEnd(): void
    {
        $layout = simplexml_load_file(self::VIEW . 'layout/hyva_checkout_cart_index.xml');
        self::assertNotFalse($layout);

        $blocks = $layout->xpath('//block[@template="BlueFairy_FreeGiftHyva::cart/components.phtml"]') ?: [];
        self::assertCount(1, $blocks);
        self::assertSame('before.body.end', (string) $blocks[0]->xpath('..')[0]['name']);

        // The cart's own countdown does not bring its script a second time.
        $countdown = $layout->xpath('//block[@name="bluefairy.freegift.hyva.countdown"]')[0];
        self::assertSame(['true'], array_map('strval', $countdown->xpath('arguments/argument[@name="component_on_page"]')));
    }

    public function testEachComponentIsRegisteredWhenFreeGiftIsOnAndNoRuleIsAskedFor(): void
    {
        $viewModel = $this->createMock(GiftPopup::class);
        $viewModel->method('isEnabled')->willReturn(true);
        $viewModel->expects(self::never())->method('getEligibleRules');
        $viewModel->expects(self::never())->method('getRulesWithOffer');

        $html = $this->render('cart/components.phtml', $viewModel);

        self::assertSame(
            ['freeGiftChooser', 'freeGiftPopup', 'freeGiftProgressBar', 'freeGiftTimeLeft', 'freeGiftCountdown'],
            StrictCspTemplateTest::registeredComponents($html . $this->render('widget/countdown-component.phtml'))
        );
        self::assertStringContainsString('[' . self::COUNTDOWN_COMPONENT . ']', $html);
        // A screen reader reads out a change only in an element that stays on the page.
        self::assertMatchesRegularExpression('/<div id="freegift-announcements"[^>]* role="status"[^>]*><\/div>/', $html);
    }

    public function testNothingIsPrintedWhenFreeGiftIsOff(): void
    {
        $viewModel = $this->createMock(GiftPopup::class);
        $viewModel->method('isEnabled')->willReturn(false);

        self::assertSame('', trim($this->render('cart/components.phtml', $viewModel)));
        self::assertSame('', trim($this->render('cart/components.phtml')));
    }

    /**
     * The HTML of a template. Another template that it shows is its name in square brackets.
     *
     * @param string $template
     * @param GiftPopup|null $viewModel
     * @return string
     */
    private function render(string $template, ?GiftPopup $viewModel = null): string
    {
        $block = $this->createMock(Template::class);
        $block->method('getData')->willReturnMap([['view_model', null, $viewModel]]);
        $block->method('getTemplateFile')->willReturnArgument(0);
        $block->method('fetchView')->willReturnCallback(static fn (string $file): string => '[' . $file . ']');
        $hyvaCsp = $this->createMock(HyvaCsp::class);

        ob_start();
        include self::VIEW . 'templates/' . $template;

        return (string) ob_get_clean();
    }
}
