<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Package;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * PORTED from module-free-gift, where these assertions ran from the base package's
 * suite because both packages were in one tree. This package left that repository on
 * 2026-11-27 and they came with it.
 *
 * They are in two kinds, and the distinction is the point.
 *
 * THIS PACKAGE'S OWN FILES. The popup template's limit handling, and the claims its
 * FEATURES.md and README make about what the templates do. Nothing outside this
 * repository is needed to check them, and nothing outside it should be: a package that
 * cannot verify its own documentation is a package whose documentation drifts.
 *
 * THE CONTRACT WITH THE CORE. The popup consumes a payload the core's ViewModel and
 * controller produce, for example `offered` and `added`. In the monorepo, one test read
 * both sides out of one tree. Split, each side proves its own half: the core asserts the
 * payload it PRODUCES (TheLimitFlagsComeFromTheViewModelPayload, TheAddEndpointAnswers-
 * WithTheCount, both still in module-free-gift), and this asserts the keys it CONSUMES.
 * That is stronger than the monorepo arrangement, not weaker - each repository is
 * answerable for the side of the contract it ships, and a change to either side fails in
 * the repository that made it.
 *
 * NO DEV DEPENDENCY WAS ADDED. bluefairy/module-free-gift is a hard `require` of this
 * package, so wherever this package is installed the core is in the Magento root's
 * vendor/. Putting it in require-dev would break `composer install` in this public
 * repository for anyone without Private Packagist credentials, since the core is not on
 * public Packagist.
 */
#[CoversNothing]
class TheTemplatesMatchTheCoreContractAndTheirOwnDocsTest extends TestCase
{
    /** The payload keys the core produces and this package's popup must read. */
    private const CONTRACT_KEYS = [
        'offered', 'added', 'error', 'message', 'combinations', 'image_url', 'in_stock', 'gifts_left',
    ];

    /** The fields of a bar that the core produces and this package's progress bar must read. */
    private const BAR_KEYS = ['rule_id', 'percentage', 'is_met', 'message', 'message_met', 'state', 'label'];

    private static function read(string $relative): string
    {
        $path = dirname(__DIR__, 3) . '/' . $relative;
        self::assertFileExists($path, $relative . ' is not in this package');

        return (string) file_get_contents($path);
    }

    /** The popup's HTML, and the template that holds its component. */
    private static function popup(): string
    {
        return self::read('view/frontend/templates/cart/gift-popup.phtml')
            . self::read('view/frontend/templates/cart/components.phtml');
    }

    // ------------------------------------------------- this package's own files

    public function testTheButtonIsThereOnlyForARuleWithSomethingToChoose(): void
    {
        $t = self::popup();

        self::assertStringContainsString('$viewModel->getRulesWithOffer()', $t);
        self::assertStringContainsString("=> \$rule['offered']", $t);
        // The page loads again after an add, so the server decides about the button each time.
        self::assertStringNotContainsString('gifts_taken', $t);
    }

    public function testTheDocsMakeNoClaimTheTemplatesDoNotSupport(): void
    {
        $features = self::read('FEATURES.md');
        foreach (['smooth animations', 'responsive grid', 'Mobile responsive', 'Responsive modal'] as $claim) {
            self::assertStringNotContainsString($claim, $features, 'FEATURES.md claims ' . $claim);
        }

        // The templates really carry no breakpoint class, grid or modal transition the
        // claims would rest on.
        $checked = 0;
        foreach (['cart/progress-bar.phtml', 'widget/countdown.phtml', 'cart/gift-popup.phtml'] as $template) {
            $text = self::read('view/frontend/templates/' . $template);
            self::assertSame(0, preg_match('/\b(?:sm|md|lg|xl):[a-z]/', $text), $template . ' has breakpoint classes');
            $checked++;
        }
        self::assertSame(3, $checked, 'expected all three templates the claims are about');

        self::assertSame(
            0,
            preg_match('/\bgrid-cols-|\bgrid\b(?= )/', self::read('view/frontend/templates/cart/gift-popup.phtml'))
        );

        $readme = self::read('README.md');
        self::assertStringNotContainsString('tailwind.config.js', $readme);
        self::assertStringNotContainsString('app/design/frontend/Hyva/default', $readme);

        $composer = json_decode(self::read('composer.json'), true, 512, JSON_THROW_ON_ERROR);
        $constraint = $composer['require']['hyva-themes/magento2-theme-module'];
        self::assertStringContainsString('hyva-themes/magento2-theme-module ' . $constraint, $readme);
    }

    public function testTheDocsSayWhatThePopupAndTheBarDo(): void
    {
        $readme = self::read('README.md');
        $features = self::read('FEATURES.md');

        foreach ([$readme, $features] as $text) {
            // What the versions before did.
            foreach (['until every option is chosen', 'until all options', '0.8 s', 'fetchGifts', 'mage-cache-storage',
                'refreshes automatically', 'straight after the last allowed add'] as $old) {
                self::assertStringNotContainsString($old, $text);
            }
        }
        self::assertStringContainsString('loads the cart page', $readme);
        self::assertStringContainsString('loads the cart page', $features);
        self::assertStringContainsString("loadCartPage(this.cartUrl)", self::popup());
        self::assertStringContainsString('focus is kept inside the open dialog', $readme);
    }

    /**
     * A merchant copies these commands. In production mode Magento does not make a deleted static file again, and
     * setup:upgrade deletes them all: the store has no styles until the deployment is done, so shoppers see the
     * maintenance page. The last two are the check at the end and the start of an update.
     */
    public function testNoCommandOfTheDocsLeavesALiveStoreWithoutStyles(): void
    {
        $delete = '/\brm\s+-/';
        self::assertMatchesRegularExpression($delete, 'php bin/magento cache:flush && rm -rf pub/static/frontend/*');
        $readme = self::read('README.md');
        self::assertDoesNotMatchRegularExpression($delete, $readme);
        self::assertDoesNotMatchRegularExpression($delete, self::read('FEATURES.md'));

        preg_match_all('/^```bash\n(.*?)^```/ms', $readme, $blocks);
        preg_match_all(
            '/^php .*?bin\/magento ((?:maintenance|module|setup|hyva|cache):\S+)/m',
            implode('', $blocks[1]),
            $commands
        );
        self::assertSame([
            'maintenance:enable',
            'module:enable',
            'setup:upgrade',
            'setup:di:compile',
            'hyva:config:generate',
            'setup:static-content:deploy',
            'cache:flush',
            'maintenance:disable',
            'module:status',
            'maintenance:enable',
        ], $commands[1]);
    }

    // ------------------------------------------------- the contract with the core

    public function testThePopupConsumesExactlyThePayloadKeysTheCoreProduces(): void
    {
        $popup = self::popup();

        foreach (self::CONTRACT_KEYS as $key) {
            self::assertStringContainsString(
                $key,
                $popup,
                "the popup does not read '{$key}', which the core's GiftPopup view model and "
                . 'GiftAdd controller both put in their payload. The core asserts it SENDS these; '
                . 'this asserts this package READS them.'
            );
        }
    }

    public function testTheCoreStillSendsThePayloadThisPackageReads(): void
    {
        $core = self::coreRoot();

        self::assertSends(['offered', 'gifts_left'], $core . '/ViewModel/Cart/GiftPopup.php');
        self::assertSends(['added', 'message', 'error', 'gifts_left'], $core . '/Controller/Cart/GiftAdd.php');
        self::assertStringContainsString(
            "getParam('cart_page')",
            (string) file_get_contents($core . '/Controller/Cart/GiftAdd.php')
        );
        self::assertStringContainsString(
            "'combinations'",
            (string) file_get_contents($core . '/Controller/Cart/GiftPopup.php')
        );
    }

    /**
     * Magento says nothing about a reference to a block that is not on the page, so the lines would do nothing.
     */
    public function testEachBlockTheLayoutChangesIsOnThatPageOfTheCore(): void
    {
        $files = glob(dirname(__DIR__, 3) . '/view/frontend/layout/hyva_*.xml') ?: [];
        self::assertCount(2, $files);

        foreach ($files as $file) {
            $page = substr(basename($file), strlen('hyva_'));
            $changed = self::blockNames($file, 'referenceBlock');
            self::assertNotSame([], $changed, $page);
            self::assertSame(
                [],
                array_values(array_diff(
                    $changed,
                    self::blockNames(self::coreRoot() . '/view/frontend/layout/' . $page, 'block')
                )),
                $page . ' of the core has no such block'
            );
        }
    }

    /**
     * @return string[]
     */
    private static function blockNames(string $file, string $element): array
    {
        $layout = simplexml_load_file($file);
        self::assertNotFalse($layout, $file);

        return array_map('strval', $layout->xpath('//' . $element . '/@name') ?: []);
    }

    public function testTheBarReadsWhatTheCoreSends(): void
    {
        $bar = self::read('view/frontend/templates/cart/progress-bar.phtml')
            . self::read('view/frontend/templates/cart/components.phtml');
        foreach (self::BAR_KEYS as $key) {
            self::assertMatchesRegularExpression('/bar(\.|\[\')' . $key . '\b/', $bar, 'the bar does not read ' . $key);
        }

        self::assertSends(self::BAR_KEYS, self::coreRoot() . '/Model/Bar/ProgressBarProvider.php');
    }

    /**
     * The file writes each of these keys into an array, in the list of the array or one at a time.
     *
     * @param string[] $keys
     */
    private static function assertSends(array $keys, string $file): void
    {
        $code = (string) file_get_contents($file);
        foreach ($keys as $key) {
            self::assertMatchesRegularExpression(
                "/'" . $key . "'(?: =>|\\] = )/",
                $code,
                basename($file) . ' sends ' . $key
            );
        }
    }

    /**
     * The installed core's package root.
     *
     * NOT A SKIP when it is missing. A skipped check whose reason never expires is how a
     * suite goes quiet: this package hard-requires the core, so its absence means the
     * installation is broken and that is worth failing over. In the monorepo the
     * equivalent read a sibling directory out of one tree; here it reads the installed
     * copy, at the version this package's constraint admits, which is the copy a merchant
     * actually runs.
     */
    private static function coreRoot(): string
    {
        $magento = getenv('MAGENTO_ROOT') ?: '';
        self::assertNotSame(
            '',
            $magento,
            'MAGENTO_ROOT is not set, so the installed core cannot be found. Run: '
            . 'MAGENTO_ROOT=/path/to/magento /path/to/magento/vendor/bin/phpunit -c phpunit.xml.dist'
        );

        $root = $magento . '/vendor/bluefairy/module-free-gift';
        self::assertDirectoryExists(
            $root,
            'bluefairy/module-free-gift is not installed at ' . $root . '. This package declares it '
            . 'as a hard require (^1.2.6), so it should be there. It is deliberately NOT a '
            . 'require-dev of this repository: the core is not on public Packagist, so that would '
            . 'break composer install here for anyone without Private Packagist credentials.'
        );

        return $root;
    }
}
