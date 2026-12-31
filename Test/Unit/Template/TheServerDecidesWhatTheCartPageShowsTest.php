<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Template;

use BlueFairy\FreeGift\ViewModel\Cart\GiftPopup;
use BlueFairy\FreeGift\ViewModel\Cart\ProgressBar;
use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Template;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * The HTML of the gift button and of the progress bar, before any script runs.
 *
 * @coversNothing
 */
#[CoversNothing]
class TheServerDecidesWhatTheCartPageShowsTest extends TestCase
{
    private const VIEW = __DIR__ . '/../../../view/frontend/';

    private const BARS = [
        4 => [
            'rule_id' => 4,
            'percentage' => 40,
            'is_met' => false,
            'message' => 'Spend "$10" more',
            'message_met' => 'Got it',
            'state' => 'below',
            'label' => 'Free gift from "$50"',
        ],
        9 => [
            'rule_id' => 9,
            'percentage' => 140,
            'is_met' => true,
            'message' => 'Spend $0 more',
            'message_met' => 'You got it',
            'state' => 'added',
            'label' => 'Free gift from $20',
        ],
    ];

    public function testOnlyARuleWithSomethingToChooseHasAButton(): void
    {
        $html = $this->render('cart/gift-popup.phtml', $this->popup([12 => true, 13 => false, 14 => true]));

        preg_match_all('/data-rule-id="(\d+)"/', $html, $rules);
        self::assertSame(['12', '14'], $rules[1]);
        self::assertSame(2, substr_count($html, 'data-freegift-trigger'));
        self::assertStringContainsString('data-cart-url="https://store.invalid/checkout/cart/"', $html);
    }

    public function testOnlyThePopupOfABogoRuleSaysHowManyGiftsAreLeft(): void
    {
        $html = $this->render('cart/gift-popup.phtml', $this->popup([12 => true, 14 => true], [12 => 3]));
        $popups = explode('x-data="freeGiftChooser"', $html);
        self::assertCount(3, $popups, 'control: two popups');
        [, $bogo, $other] = $popups;

        self::assertStringContainsString('data-gifts-left="3"', $bogo);
        self::assertStringContainsString(':aria-describedby="giftsLeftId"', $bogo);
        self::assertSame(1, preg_match('/<p :id="giftsLeftId"[^>]*>/', $bogo, $line));
        self::assertStringContainsString('x-text="giftsLeftText"', $line[0]);
        self::assertStringContainsString('aria-live="polite"', $line[0], 'a new number is read out');
        self::assertStringNotContainsString('gifts-left', $other);
        self::assertStringNotContainsString('giftsLeft', $other);
    }

    /**
     * "Add to Cart" and "Size" say nothing about the gift, so a screen reader gets its name with them.
     */
    public function testEachGiftIsAGroupWithItsName(): void
    {
        $html = $this->render('cart/gift-popup.phtml', $this->popup([12 => true]));

        self::assertMatchesRegularExpression(
            '/<div class="freegift-popup-item [^>]*role="group"\s+:aria-labelledby="gift\.nameId"/',
            $html
        );
        self::assertMatchesRegularExpression('/<p :id="gift\.nameId"[^>]*x-text="gift\.name"><\/p>/', $html);
    }

    /**
     * A Windows contrast theme takes backgrounds and shadows away. It draws outlines and borders, also transparent ones.
     */
    public function testThePopupAndTheBarHaveEdgesInAContrastTheme(): void
    {
        $popup = self::classesIn($this->render('cart/gift-popup.phtml', $this->popup([12 => true])));
        $bar = self::classesIn($this->render('cart/progress-bar.phtml', $this->bars([4 => self::BARS[4]])));
        $having = static fn (array $all, string $class): array => array_values(
            array_filter($all, static fn (string $classes): bool => str_contains($classes, $class))
        );

        $edges = [
            'the popup' => [$having($popup, 'shadow-2xl'), 1, 'outline outline-1 outline-transparent'],
            'the track' => [$having($bar, 'bg-gray-200'), 2, 'outline outline-1 outline-transparent'],
            'the fill' => [$having($bar, 'transition-all'), 2, 'border-y-4 border-transparent'],
        ];
        foreach ($edges as $part => [$found, $count, $edge]) {
            self::assertCount($count, $found, $part);
            self::assertCount($count, $having($found, $edge), $part);
        }
    }

    public function testNothingIsPrintedWithoutAGiftToChoose(): void
    {
        self::assertSame('', trim($this->render('cart/gift-popup.phtml', $this->popup([12 => false]))));
        self::assertSame('', trim($this->render('cart/gift-popup.phtml', $this->popup([]))));
    }

    public function testTheBarsAreInTheHtmlAndInTheDataOfTheComponent(): void
    {
        $before = time();
        $html = $this->render('cart/progress-bar.phtml', $this->bars(self::BARS));

        self::assertSame(1, preg_match('/data-bars="([^"]*)"/', $html, $data));
        self::assertSame(array_values(self::BARS), json_decode(html_entity_decode($data[1], ENT_QUOTES), true));
        self::assertSame(1, preg_match('/data-rendered-at="(\d+)"/', $html, $renderedAt));
        self::assertGreaterThanOrEqual($before, (int) $renderedAt[1]);
        self::assertLessThanOrEqual(time(), (int) $renderedAt[1]);

        [$drawn] = explode('<template', explode('data-freegift-rendered', $html)[1]);
        self::assertStringContainsString('Spend &quot;$10&quot; more', $drawn);
        self::assertStringContainsString('You got it', $drawn);
        self::assertStringNotContainsString('Spend $0 more', $drawn);
        self::assertStringContainsString('width: 40%;', $drawn);
        self::assertStringContainsString('width: 100%;', $drawn);
        self::assertStringContainsString('aria-label="Free gift from &quot;$50&quot;"', $drawn);
        self::assertStringContainsString('aria-label="Free gift from $20"', $drawn);
        self::assertStringContainsString(':aria-label="bar.label"', $html);
    }

    /**
     * Green says that there is a gift. A cart that reached the threshold can be without one.
     */
    public function testTheBarIsGreenOnlyWithAGift(): void
    {
        $green = [];
        foreach (['below', 'added', 'choose', 'choose_more', 'needs_product', 'unavailable'] as $state) {
            $bar = ['is_met' => $state !== 'below', 'state' => $state] + self::BARS[4];
            [$drawn] = explode('<template', $this->render('cart/progress-bar.phtml', $this->bars([4 => $bar])));
            $green[$state] = [
                substr_count($drawn, 'bg-green-50 border-green-200'),
                substr_count($drawn, 'text-green-700'),
                substr_count($drawn, 'bg-green-600'),
            ];
        }

        $none = [0, 0, 0];
        $all = [1, 1, 1];
        self::assertSame(
            [
                'below' => $none,
                'added' => $all,
                'choose' => $all,
                'choose_more' => $all,
                'needs_product' => $none,
                'unavailable' => $none,
            ],
            $green
        );
    }

    /**
     * The width of both copies is animated, and not for a shopper whose system asks for less motion.
     */
    public function testTheWidthDoesNotMoveForAShopperWhoAsksForLessMotion(): void
    {
        $animated = array_filter(
            self::classesIn($this->render('cart/progress-bar.phtml', $this->bars([4 => self::BARS[4]]))),
            static fn (string $classes): bool => str_contains($classes, 'transition-all')
        );

        self::assertCount(2, $animated, 'the copy of the server, and the template of the component');
        foreach ($animated as $classes) {
            self::assertStringContainsString('motion-reduce:transition-none', $classes);
        }
        foreach (['module.css', 'tailwind.config.js'] as $config) {
            self::assertStringContainsString(
                'motion-reduce:transition-none',
                (string) file_get_contents(self::VIEW . 'tailwind/' . $config),
                $config
            );
        }
    }

    /**
     * The component draws the same again. With other classes the page would move at that moment.
     */
    public function testTheServerDrawsABarAsTheComponentDoes(): void
    {
        $html = $this->render('cart/progress-bar.phtml', $this->bars([4 => self::BARS[4]]));
        [$drawn, $template] = explode('<template x-for="bar in bars"', $html);
        [, $drawn] = explode('data-freegift-rendered', $drawn);

        $classes = self::classesIn($template);
        self::assertCount(4, $classes);
        self::assertSame([
            $classes[0] . ' bg-gray-50 border-gray-200',
            $classes[1] . ' text-gray-800',
            $classes[2],
            $classes[3] . ' bg-blue-600',
        ], self::classesIn($drawn));
        self::assertSame(1, substr_count($drawn, 'role="progressbar"'));
    }

    public function testWithoutARuleThereIsNoBarButTheComponentWaitsForOne(): void
    {
        $html = $this->render('cart/progress-bar.phtml', $this->bars([]));

        self::assertStringContainsString('data-bars="[]"', $html);
        self::assertStringContainsString('@private-content-loaded.window="onPrivateContent"', $html);
        self::assertStringNotContainsString('data-freegift-rendered', $html);
    }

    /**
     * Both are of one shopper.
     */
    public function testNeitherBlockMayBeCached(): void
    {
        $layout = simplexml_load_file(self::VIEW . 'layout/hyva_checkout_cart_index.xml');
        self::assertNotFalse($layout);

        foreach (['bluefairy.freegift.hyva.progressbar', 'bluefairy.freegift.hyva.giftpopup'] as $name) {
            $blocks = $layout->xpath('//block[@name="' . $name . '"]') ?: [];
            self::assertCount(1, $blocks, $name);
            self::assertSame('false', (string) $blocks[0]['cacheable'], $name);
        }
    }

    /**
     * @param array<int, bool> $offered by rule id
     * @param array<int, int> $giftsLeft by rule id, for the BOGO rules among them
     */
    private function popup(array $offered, array $giftsLeft = []): GiftPopup
    {
        $rules = [];
        foreach ($offered as $ruleId => $isOffered) {
            $rules[] = [
                'rule_id' => $ruleId,
                'popup_header' => '',
                'popup_add_button_label' => '',
                'gift_qty' => 1,
                'gifts_taken' => 0,
                'limit_reached' => false,
                'offered' => $isOffered,
            ] + (isset($giftsLeft[$ruleId]) ? ['gifts_left' => $giftsLeft[$ruleId]] : []);
        }
        $viewModel = $this->createMock(GiftPopup::class);
        $viewModel->method('isEnabled')->willReturn(true);
        $viewModel->method('getRulesWithOffer')->willReturn($rules);
        $viewModel->method('getGiftPopupUrl')->willReturn('https://store.invalid/popup');
        $viewModel->method('getGiftAddUrl')->willReturn('https://store.invalid/add');
        $viewModel->method('getCartUrl')->willReturn('https://store.invalid/checkout/cart/');
        $viewModel->method('getFormKey')->willReturn('fk123');

        return $viewModel;
    }

    /**
     * @param array<int, array<string, mixed>> $bars
     */
    private function bars(array $bars): ProgressBar
    {
        $viewModel = $this->createMock(ProgressBar::class);
        $viewModel->method('isEnabled')->willReturn(true);
        $viewModel->method('getBarData')->willReturn($bars);

        return $viewModel;
    }

    /**
     * @return string[]
     */
    private static function classesIn(string $html): array
    {
        preg_match_all('/\sclass="([^"]*)"/', $html, $found);

        return $found[1];
    }

    private function render(string $template, GiftPopup|ProgressBar $viewModel): string
    {
        $block = $this->createMock(Template::class);
        $block->method('getData')->willReturnMap([['view_model', null, $viewModel]]);
        $escaper = $this->createMock(Escaper::class);
        $escape = static fn ($text): string => htmlspecialchars((string) $text, ENT_QUOTES);
        $escaper->method('escapeHtml')->willReturnCallback($escape);
        $escaper->method('escapeHtmlAttr')->willReturnCallback($escape);

        ob_start();
        include self::VIEW . 'templates/' . $template;

        return (string) ob_get_clean();
    }
}
