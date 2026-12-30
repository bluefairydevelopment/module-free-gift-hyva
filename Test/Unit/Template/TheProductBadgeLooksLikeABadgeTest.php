<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Template;

use BlueFairy\FreeGift\Model\GiftRule;
use BlueFairy\FreeGift\ViewModel\Product\GiftLabel;
use Magento\Catalog\Block\Product\View;
use Magento\Catalog\Model\Product;
use Magento\Framework\Escaper;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * The box around a text badge is drawn, and there is none around an image.
 *
 * @coversNothing
 */
#[CoversNothing]
class TheProductBadgeLooksLikeABadgeTest extends TestCase
{
    private const TEMPLATE = __DIR__ . '/../../../view/frontend/templates/product/gift-label.phtml';

    public function testOnlyATextBadgeHasABox(): void
    {
        preg_match_all(
            '/<div class="([^"]*)"\s+data-rule-id="(\d+)">\s*(\S+)/',
            $this->render([3 => null, 4 => 'gift.png', 5 => '']),
            $boxes
        );

        self::assertSame(['3', '4', '5'], $boxes[2]);
        self::assertSame(['badge-3', 'badge-4', 'badge-5'], $boxes[3]);
        foreach (['border', 'border-green-200', 'bg-green-50', 'text-green-700', 'font-semibold'] as $class) {
            $has = array_map(
                static fn (string $classes): bool => in_array($class, explode(' ', $classes), true),
                $boxes[1]
            );
            self::assertSame([true, false, true], $has, $class);
        }
    }

    /**
     * @param array<int, string|null> $images Badge Image Path by rule id
     */
    private function render(array $images): string
    {
        $rules = [];
        foreach ($images as $ruleId => $image) {
            $rule = $this->createStub(GiftRule::class);
            $rule->method('getRuleId')->willReturn($ruleId);
            $rule->method('getLabelImage')->willReturn($image);
            $rules[] = $rule;
        }
        $viewModel = $this->createStub(GiftLabel::class);
        $viewModel->method('isEnabled')->willReturn(true);
        $viewModel->method('getRulesForProduct')->willReturn($rules);
        $viewModel->method('renderBadge')->willReturnCallback(
            static fn (GiftRule $rule): string => 'badge-' . $rule->getRuleId()
        );
        $product = $this->createStub(Product::class);
        $product->method('getSku')->willReturn('mug');
        $block = $this->createStub(View::class);
        $block->method('getData')->willReturn($viewModel);
        $block->method('getProduct')->willReturn($product);
        $escaper = $this->createStub(Escaper::class);
        $escaper->method('escapeHtmlAttr')->willReturnCallback(
            static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES)
        );

        ob_start();
        include self::TEMPLATE;

        return (string) ob_get_clean();
    }
}
