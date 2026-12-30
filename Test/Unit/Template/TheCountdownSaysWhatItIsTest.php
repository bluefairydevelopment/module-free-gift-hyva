<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Template;

use BlueFairy\FreeGift\Block\Widget\Countdown;
use Hyva\Theme\ViewModel\HyvaCsp;
use Magento\Framework\Escaper;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * The HTML of the countdown, before any script runs.
 *
 * @coversNothing
 */
#[CoversNothing]
class TheCountdownSaysWhatItIsTest extends TestCase
{
    private const WORDS = '{"days":"%1 \"days\"","ended":"It\'s over"}';

    public function testTheTimeHasANameAndTheEndHasAnEmptyPlaceOfItsOwn(): void
    {
        $html = $this->render(1893456000, 'Buy & save');

        self::assertStringContainsString('data-end-timestamp="1893456000"', $html);
        self::assertStringContainsString('Buy &amp; save', $html);
        self::assertSame(1, preg_match('/data-words="([^"]*)"/', $html, $words));
        self::assertSame(self::WORDS, html_entity_decode($words[1], ENT_QUOTES));
        self::assertMatchesRegularExpression(
            '/<div x-show="isRunning"\s+x-text="timeLeft"\s+role="timer"\s+aria-label="Buy &amp; save"[^>]*>&nbsp;<\/div>/',
            $html
        );
        self::assertMatchesRegularExpression('/<div x-text="endedText"\s+role="status"[^>]*><\/div>/', $html);
        self::assertSame(1, substr_count($html, 'role="status"'));
        self::assertStringNotContainsString('aria-live', $html, 'the time is not read out at each change');
    }

    /**
     * The other test has one with a heading: that is its name, so that two countdowns on a page can be told apart.
     */
    public function testACountdownWithoutAHeadingHasANameToo(): void
    {
        self::assertStringContainsString('aria-label="Free gift countdown"', $this->render(1893456000));
    }

    public function testNothingIsPrintedWithoutAnEndOrWithFreeGiftOff(): void
    {
        self::assertSame('', trim($this->render(null)));
        self::assertSame('', trim($this->render(1893456000, '', false)));
    }

    private function render(?int $end, string $label = '', bool $enabled = true): string
    {
        $block = $this->createStub(Countdown::class);
        $block->method('isEnabled')->willReturn($enabled);
        $block->method('getEndTimestamp')->willReturn($end);
        $block->method('getLabel')->willReturn($label);
        $block->method('getWordsJson')->willReturn(self::WORDS);
        // As on the cart page, which has the component already.
        $block->method('getData')->willReturn(true);
        $escaper = $this->createStub(Escaper::class);
        $escape = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES);
        $escaper->method('escapeHtml')->willReturnCallback($escape);
        $escaper->method('escapeHtmlAttr')->willReturnCallback($escape);

        $hyvaCsp = $this->createStub(HyvaCsp::class);

        ob_start();
        include __DIR__ . '/../../../view/frontend/templates/widget/countdown.phtml';

        return (string) ob_get_clean();
    }
}
