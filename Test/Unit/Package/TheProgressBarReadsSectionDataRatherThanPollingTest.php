<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Package;

use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\TestCase;

/**
 * Held so a reader cannot reintroduce the poll.
 *
 * The bar comes with the HTML of the cart, and changes with Magento's customer section, which Hyvä hands out on its
 * `private-content-loaded` event. It sends no request of its own: Hyvä builds the component again after a cart change,
 * so a request in init() would be sent each time.
 *
 * The other way it can break in silence is a section name that is not the one in the base package's di.xml.
 */
class TheProgressBarReadsSectionDataRatherThanPollingTest extends TestCase
{
    private const SECTION_NAME = 'bluefairy_freegift_bars';

    private static function packageRoot(): string
    {
        return dirname(__DIR__, 3);
    }

    private static function template(): string
    {
        $folder = self::packageRoot() . '/view/frontend/templates/cart/';
        self::assertFileExists($folder . 'progress-bar.phtml', 'the progress-bar template is missing');

        // The bar's component is one of those in components.phtml.
        $components = (string) file_get_contents($folder . 'components.phtml');
        $start = strpos($components, "Alpine.data('freeGiftProgressBar'");
        self::assertNotFalse($start, 'the progress bar component is missing');
        $end = strpos($components, '</script>', $start);
        self::assertNotFalse($end);

        return file_get_contents($folder . 'progress-bar.phtml') . substr($components, $start, $end - $start);
    }

    /**
     * The base package's frontend di.xml, wherever this package is installed from.
     *
     * Checked in BOTH layouts rather than skipping when one is absent: a skip here would
     * quietly stop testing the one thing this file exists for the moment the packaging
     * changed.
     */
    private static function baseDiXmlPath(): string
    {
        $candidates = [
            dirname(self::packageRoot()) . '/FreeGift/etc/frontend/di.xml',
            self::packageRoot() . '/vendor/bluefairy/module-free-gift/etc/frontend/di.xml',
            dirname(self::packageRoot(), 3) . '/bluefairy/module-free-gift/etc/frontend/di.xml',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        self::fail(
            'the base package could not be located, so the section name could not be '
            . 'cross-checked. Looked in: ' . implode(', ', $candidates)
        );
    }

    // ------------------------------------------------------------------
    // The poll must not come back
    // ------------------------------------------------------------------

    public function testInitDoesNotFetchBecauseInitRunsAgainAfterACartChange(): void
    {
        $markup = self::withoutComments(self::template());

        self::assertDoesNotMatchRegularExpression(
            '/init:\s*function\s*\([^)]*\)\s*\{[^}]*fetch\s*\(/',
            $markup,
            'init() fetches again. Hyva re-creates this component every time it replaces the '
            . 'cart DOM, so anything fetched from init() is fetched again after each cart change.'
        );
    }

    /** CONTROL: the predicate above must match a fetch in init() when one is really there. */
    public function testTheInitFetchScanCanFindAFetchInInit(): void
    {
        $specimen = 'return { init: function () { this.fetchBars(); fetch(url); }, };';
        self::assertMatchesRegularExpression(
            '/init:\s*function\s*\([^)]*\)\s*\{[^}]*fetch\s*\(/',
            self::withoutComments($specimen),
            'CONTROL: the scan cannot see a fetch that is really inside init()'
        );
    }

    public function testNothingPollsOnATimer(): void
    {
        $markup = self::withoutComments(self::template());

        foreach (['setInterval', 'setTimeout'] as $timer) {
            self::assertStringNotContainsString(
                $timer,
                $markup,
                "the bar uses {$timer} again. The fix replaced a timer with an event; a timer "
                . 'reintroduces the cost this ticket measured.'
            );
        }
    }

    /**
     * The component must listen for the section payload, or it renders nothing at all — the
     * failure mode of removing the fetch without wiring the replacement.
     */
    public function testTheBarListensForTheSectionPayload(): void
    {
        $markup = self::template();

        self::assertStringContainsString(
            '@private-content-loaded.window',
            $markup,
            'nothing listens for Hyva section data, so the bar has no source of truth at all'
        );
        self::assertStringContainsString('onPrivateContent', $markup);
    }

    // ------------------------------------------------------------------
    // The name must match the base package's registration
    // ------------------------------------------------------------------

    public function testTheSectionNameMatchesTheBasePackagesRegistration(): void
    {
        $dom = new DOMDocument();
        self::assertTrue($dom->load(self::baseDiXmlPath()), 'the base di.xml is not parseable XML');
        $xpath = new DOMXPath($dom);

        $items = $xpath->query(
            '//type[@name="Magento\Customer\CustomerData\SectionPoolInterface"]'
            . '/arguments/argument[@name="sectionSourceMap"]/item'
        );
        self::assertNotNull($items);
        self::assertGreaterThan(
            0,
            $items->length,
            'CONTROL: the base package registers no customer sections at all, so this '
            . 'comparison had nothing to compare against'
        );

        $registered = [];
        foreach ($items as $item) {
            $registered[] = $item->getAttribute('name');
        }

        self::assertContains(
            self::SECTION_NAME,
            $registered,
            'this template reads "' . self::SECTION_NAME . '" out of the section payload, but the '
            . 'base package registers none by that name. The bar would be permanently empty and '
            . 'nothing would log an error. Registered: ' . implode(', ', $registered)
        );

        self::assertStringContainsString(
            "'" . self::SECTION_NAME . "'",
            self::template(),
            'the template no longer names the section it reads'
        );
    }

    /**
     * What the browser stored can be older than the page: it brought the amount from before the last change back. And
     * after Hyvä has put a new cart in the page it is empty, so the bar was gone until the next section data came.
     */
    public function testTheBarTakesItsFirstDataFromThePageAndNotFromStorageOrARequest(): void
    {
        $markup = self::withoutComments(self::template());

        foreach (['localStorage', 'mage-cache-storage', 'fetch(', 'barstate'] as $other) {
            self::assertStringNotContainsString($other, $markup);
        }
        self::assertStringContainsString('data.bars', self::bodyOf($markup, 'init'));
        self::assertStringContainsString('this.renderedAt', self::bodyOf($markup, 'onPrivateContent'));
    }

    /**
     * An EMPTY bars list is a real answer: no rule applies any more, and the bar goes. An ABSENT list is none.
     */
    public function testAnEmptyBarListIsTreatedAsAnAnswerRatherThanAsAMissingPayload(): void
    {
        $body = self::bodyOf(self::withoutComments(self::template()), 'onPrivateContent');
        self::assertNotSame('', $body, 'no onPrivateContent() handler found');

        self::assertMatchesRegularExpression(
            '/Array\.isArray\(\s*section\.bars\s*\)/',
            $body,
            'the handler does not distinguish an empty bars array from an absent section. An '
            . 'empty list is a valid answer.'
        );
    }

    // ------------------------------------------------------------------
    // helpers
    // ------------------------------------------------------------------

    /**
     * The body of a `name: function (...) { ... }` member, brace-balanced.
     *
     * @param string $source
     * @param string $name
     * @return string
     */
    private static function bodyOf(string $source, string $name): string
    {
        $pattern = '/' . preg_quote($name, '/') . ':\s*function\s*\([^)]*\)\s*\{/';
        if (!preg_match($pattern, $source, $m, PREG_OFFSET_CAPTURE)) {
            return '';
        }
        $i = $m[0][1] + strlen($m[0][0]);
        $depth = 1;
        $start = $i;
        $len = strlen($source);
        while ($i < $len && $depth > 0) {
            if ($source[$i] === '{') {
                $depth++;
            } elseif ($source[$i] === '}') {
                $depth--;
            }
            $i++;
        }

        return substr($source, $start, $i - $start - 1);
    }

    /**
     * Markup with line and block comment bodies removed.
     *
     * @param string $markup
     * @return string
     */
    private static function withoutComments(string $markup): string
    {
        $markup = (string) preg_replace('#/\*.*?\*/#s', '', $markup);
        $markup = (string) preg_replace('/^\s*\/\/.*$/m', '', $markup);

        return (string) preg_replace('/<!--.*?-->/s', '', $markup);
    }
}
