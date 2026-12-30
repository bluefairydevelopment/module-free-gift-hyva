<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Template;

use BlueFairy\FreeGift\Block\Widget\Countdown;
use BlueFairy\FreeGift\ViewModel\Cart\GiftPopup;
use Hyva\Theme\ViewModel\HyvaCsp;
use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Template;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Hyvä gives $hyvaCsp to the templates of a Hyvä theme only. A merchant can name one of these templates in a widget
 * on a page that a Luma theme shows too, and an error in a template stops the whole page (M2MAP-1273).
 *
 * @coversNothing
 */
#[CoversNothing]
class NoTemplateStopsAPageOfALumaThemeTest extends TestCase
{
    private const TEMPLATES = __DIR__ . '/../../../view/frontend/templates/';
    private const COUNTDOWN_COMPONENT = 'BlueFairy_FreeGiftHyva::widget/countdown-component.phtml';

    /** The templates that use $hyvaCsp, and how many scripts each registers with it. */
    private const SCRIPTS = [
        'cart/components.phtml' => 2,
        'widget/countdown-component.phtml' => 1,
        'widget/countdown.phtml' => 0,
    ];

    public function testEveryTemplateThatUsesTheHyvaVariableIsTestedHere(): void
    {
        $using = [];
        foreach (StrictCspTemplateTest::templates() as $name => [$path]) {
            if (str_contains((string) file_get_contents($path), '$hyvaCsp')) {
                $using[] = $name;
            }
        }

        self::assertSame(array_keys(self::SCRIPTS), $using);
    }

    /**
     * @dataProvider templateNames
     */
    #[DataProvider('templateNames')]
    public function testInALumaThemeNothingIsShownAndThereIsNoError(string $template): void
    {
        self::assertSame('', trim($this->render($template, null)));
    }

    /**
     * @dataProvider templates
     */
    #[DataProvider('templates')]
    public function testInAHyvaThemeEachScriptIsRegisteredRightAfterItsEnd(string $template, int $scripts): void
    {
        $isRightAfterAScript = [];
        $hyvaCsp = $this->createMock(HyvaCsp::class);
        $hyvaCsp->method('registerInlineScript')->willReturnCallback(
            static function () use (&$isRightAfterAScript): void {
                $isRightAfterAScript[] = str_ends_with(rtrim((string) ob_get_contents()), '</script>');
            }
        );

        $html = $this->render($template, $hyvaCsp);

        self::assertNotSame('', trim($html));
        self::assertSame($scripts, substr_count($html, '<script>'));
        self::assertSame(array_fill(0, $scripts, true), $isRightAfterAScript);
    }

    /**
     * A countdown outside the cart page brings its script along.
     */
    public function testInAHyvaThemeACountdownWidgetHasItsScript(): void
    {
        $html = $this->render('widget/countdown.phtml', $this->createStub(HyvaCsp::class));

        self::assertStringContainsString('x-data="freeGiftCountdown"', $html);
        self::assertStringContainsString('[' . self::COUNTDOWN_COMPONENT . ']', $html);
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function templates(): array
    {
        $rows = [];
        foreach (self::SCRIPTS as $template => $scripts) {
            $rows[$template] = [$template, $scripts];
        }

        return $rows;
    }

    /**
     * @return array<string, array{string}>
     */
    public static function templateNames(): array
    {
        return array_map(static fn (array $row): array => [$row[0]], self::templates());
    }

    /**
     * The HTML of a template. Another template that it shows is its name in square brackets.
     *
     * Without $csp the template has no variable $hyvaCsp at all, as in a theme that is not a Hyvä one.
     */
    private function render(string $template, ?HyvaCsp $csp): string
    {
        $block = $template === 'widget/countdown.phtml' ? $this->countdown() : $this->cartBlock();
        $block->method('getTemplateFile')->willReturnArgument(0);
        $block->method('fetchView')->willReturnCallback(static fn (string $file): string => '[' . $file . ']');
        $escaper = $this->createStub(Escaper::class);
        $escape = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES);
        $escaper->method('escapeHtml')->willReturnCallback($escape);
        $escaper->method('escapeHtmlAttr')->willReturnCallback($escape);
        if ($csp !== null) {
            $hyvaCsp = $csp;
        }

        ob_start();
        try {
            include self::TEMPLATES . $template;
        } finally {
            $html = (string) ob_get_clean();
        }

        return $html;
    }

    /**
     * A widget with a countdown that runs.
     */
    private function countdown(): Countdown
    {
        $block = $this->createStub(Countdown::class);
        $block->method('isEnabled')->willReturn(true);
        $block->method('getEndTimestamp')->willReturn(1893456000);
        $block->method('getLabel')->willReturn('Offer ends:');
        $block->method('getWordsJson')->willReturn('{}');
        $block->method('getData')->willReturn(null);

        return $block;
    }

    /**
     * A block with the view model of the cart page, and Free Gift switched on.
     */
    private function cartBlock(): Template
    {
        $viewModel = $this->createStub(GiftPopup::class);
        $viewModel->method('isEnabled')->willReturn(true);
        $block = $this->createStub(Template::class);
        $block->method('getData')->willReturn($viewModel);

        return $block;
    }
}
