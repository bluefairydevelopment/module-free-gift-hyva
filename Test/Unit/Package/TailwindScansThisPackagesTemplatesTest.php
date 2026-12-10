<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Package;

use PHPUnit\Framework\TestCase;

/**
 * Hyvä's Tailwind build scans the THEME. A module's utility classes reach the
 * compiled stylesheet only if the module's own `view/frontend/tailwind/module.css`
 * declares an `@source` glob over its templates.
 *
 * module-jira-hyva shipped that file with **no `@source` at all** - 1,466 bytes of
 * comment, including a comment explaining that the file is what brings the classes
 * in. `npx hyva-sources` emitted an `@import` for it, exactly as the comment said,
 * and the `@import` imported a comment.
 *
 * Checked against the SERVED stylesheet: 39 of 110 distinct
 * class tokens across the two templates had no rule. After adding one line: 0 of
 * 110, with the same sweep still returning 39 against the stylesheet without the line. In
 * the browser the required asterisks were black rather than red, the Submit Ticket
 * button had no padding, and the field spacing was gone - with no console error and
 * no 404, on a page every other gate passed.
 *
 * Estate denominator at the time: 7 Hyvä companions ship a
 * `view/frontend/tailwind/module.css`; 6 declared an `@source`, this one among them -
 * and NOTHING pinned it.
 *
 * Nothing else in this package's gates can see this. phpcs and phpstan do not read
 * CSS; phpunit was green across it; the storefront returns 200 with the right
 * markup either way. So the check has to exist, and it has to be able to fail -
 * every assertion below is written against a specimen this test plants itself.
 */
class TailwindScansThisPackagesTemplatesTest extends TestCase
{
    private const SOURCE_FILE = '/view/frontend/tailwind/module.css';

    private static function packageRoot(): string
    {
        return dirname(__DIR__, 3);
    }

    private static function moduleCss(): string
    {
        $path = self::packageRoot() . self::SOURCE_FILE;
        self::assertFileExists($path, 'the Tailwind registration file is missing entirely');
        $css = file_get_contents($path);
        self::assertIsString($css, 'the Tailwind registration file is unreadable');

        return $css;
    }

    /**
     * Strip block comments. The defect was a file whose ONLY mention of `@source`
     * was inside a comment describing what `@source` does, so a plain substring
     * search over the raw file would have passed on the broken state.
     */
    private static function directives(string $css): string
    {
        // The opener must be `/**`, a doc comment. The obvious `!/\*.*?\*/!s` EATS
        // THE GLOB: `../templates/**/*.phtml` contains `/*` ... `*/`, so a general
        // block-comment strip rewrites it to `../templates*.phtml` and the test
        // then reports the package's own templates as uncovered. It did exactly
        // that on the first run - a red from the instrument, dressed as a red from
        // the subject. testTheStripperDoesNotEatAGlobstarPath is the control.
        // porting to a package whose comment opens with `/*` not `/**`: strip
        // either opener, but only when it is followed by whitespace - `/**/` inside a
        // globstar path is followed by `/`, and survives.
        return (string) preg_replace('!/\*\*?(?=\s)[\s\S]*?\*/!', '', $css);
    }

    /**
     * Every .phtml under view/frontend/templates, at ANY depth - the
     * denominator the one-level search space below is held to.
     */
    private static function everyShippedTemplateCount(): int
    {
        $count = 0;
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(
                self::packageRoot() . '/view/frontend/templates',
                \FilesystemIterator::SKIP_DOTS
            )
        );
        foreach ($files as $file) {
            if ($file->isFile() && $file->getExtension() === 'phtml') {
                $count++;
            }
        }

        return $count;
    }

    public function testTheRegistrationFileDeclaresAtLeastOneSourceDirective(): void
    {
        $directives = self::directives(self::moduleCss());

        self::assertMatchesRegularExpression(
            '/@source\b/',
            $directives,
            'view/frontend/tailwind/module.css declares no @source outside its comments, so '
            . 'Hyvä imports the file and scans none of this package\'s templates'
        );
    }

    public function testTheSourceGlobReachesEveryTemplateThisPackageShips(): void
    {
        $directives = self::directives(self::moduleCss());

        preg_match_all('/@source\s+"([^"]+)"/', $directives, $m);
        $globs = $m[1];
        self::assertNotEmpty($globs, 'no quoted @source glob to check');

        $templates = glob(self::packageRoot() . '/view/frontend/templates/*/*.phtml') ?: [];
        // A floor, not an exact count: the point is that an empty search space
        // cannot pass. Four templates ship in this package (cart/ x2, product/,
        // widget/ - measured 2026-12-10); the floor is that count, so
        // losing one from the search space is red, not a smaller pass.
        self::assertGreaterThanOrEqual(
            4,
            count($templates),
            'fewer templates found than this package ships - the search space is wrong'
        );

        // That search space is one directory deep, because PHP's glob()
        // reads `**` as `*`; Tailwind's `**` reaches any depth. A template shipped
        // deeper would be scanned by Tailwind and never examined here, so "every
        // template is covered" would be a claim about a subset. If this goes red,
        // widen the search - do not loosen the assertion.
        self::assertSame(
            self::everyShippedTemplateCount(),
            count($templates),
            'a .phtml ships outside the one-level search space this test examines, so the '
            . 'coverage loop below no longer reaches every template - widen the search '
            . '(PHP glob() has no globstar)'
        );

        $base = self::packageRoot() . '/view/frontend/tailwind/';
        foreach ($templates as $template) {
            $covered = false;
            foreach ($globs as $glob) {
                foreach (glob($base . $glob) ?: [] as $hit) {
                    if (realpath($hit) === realpath($template)) {
                        $covered = true;
                        break 2;
                    }
                }
            }
            self::assertTrue(
                $covered,
                sprintf(
                    '%s is not reached by any @source glob (%s), so every utility used only there '
                    . 'is absent from the compiled stylesheet',
                    basename($template),
                    implode(', ', $globs)
                )
            );
        }
    }

    /**
     * The control. A glob is a claim about a search space, and a claim about a
     * search space is worth nothing until it has been seen to exclude something.
     */
    public function testTheGlobCheckRejectsATemplateOutsideIt(): void
    {
        $directives = self::directives(self::moduleCss());
        preg_match_all('/@source\s+"([^"]+)"/', $directives, $m);
        $base = self::packageRoot() . '/view/frontend/tailwind/';

        $planted = self::packageRoot() . '/view/frontend/templates/../layout';
        $outside = realpath($planted . '/hyva_checkout_cart_index.xml');
        self::assertIsString($outside, 'the specimen this control needs does not exist');

        $reached = false;
        foreach ($m[1] as $glob) {
            foreach (glob($base . $glob) ?: [] as $hit) {
                if (realpath($hit) === $outside) {
                    $reached = true;
                }
            }
        }

        self::assertFalse(
            $reached,
            'the @source glob matches a layout XML file, so it is broader than intended and '
            . 'this test cannot distinguish a covered template from an uncovered one'
        );
    }

    /**
     * The comment-stripping control: prove the stripper removes a planted
     * `@source` inside a comment, so the first test above cannot pass on prose.
     */
    public function testACommentedOutSourceDoesNotCountAsADeclaration(): void
    {
        // The stripper claims two openers, `/*` and `/**`. The original
        // test's specimen was `/**`; this port's is `/*`. Prove both.
        self::assertDoesNotMatchRegularExpression(
            '/@source\b/',
            self::directives("/**\n * See the @source directive.\n */\n"),
            'the comment stripper leaves @source mentions inside a /** comment'
        );

        // And the shape that costs a real directive, not prose: one `@source` line
        // wrapped in a plain `/* */`. A `/**`-only stripper leaves it in place, and
        // with a one-level glob the coverage test then passes too - measured on
        // module-jira-hyva's original test, 5 of 5 green with its only directive
        // commented out this way.
        self::assertDoesNotMatchRegularExpression(
            '/@source\b/',
            self::directives('/* @source "../templates/*/*.phtml"; */' . "\n"),
            'a @source line commented out with /* */ still counts as a declaration'
        );

        $specimen = "/*\n * See the @source directive.\n */\n";
        self::assertDoesNotMatchRegularExpression(
            '/@source\b/',
            self::directives($specimen),
            'the comment stripper leaves @source mentions inside comments, which is exactly how '
            . 'the original defect read as fixed'
        );

        $specimen .= '@source "../templates/**/*.phtml";' . "\n";
        self::assertMatchesRegularExpression(
            '/@source\b/',
            self::directives($specimen),
            'the comment stripper removed a real directive'
        );
    }

    /**
     * The control for the control. A globstar path contains `/*` and `*​/`, so a
     * naive block-comment strip silently truncates it - and the truncated glob
     * still matches SOMETHING, which is why the damage reads as a finding about
     * the package rather than about the stripper.
     */
    public function testTheStripperDoesNotEatAGlobstarPath(): void
    {
        $specimen = '@source "../templates/**/*.phtml";';

        self::assertStringContainsString(
            '../templates/**/*.phtml',
            self::directives($specimen),
            'the comment stripper mangled a globstar path'
        );

        // And the naive form, kept here so the difference is demonstrated rather
        // than asserted: this is what the first version of this test did.
        self::assertSame(
            '@source "../templates*.phtml";',
            (string) preg_replace('!/\*.*?\*/!s', '', $specimen),
            'the naive stripper no longer truncates the glob, so this control has '
            . 'stopped demonstrating anything and should be re-aimed or removed'
        );
    }
}
