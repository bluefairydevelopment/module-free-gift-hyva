<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Test\Unit\Package;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * A TAG IS GATED ON THE TEST SERVER, AND THIS REPOSITORY CANNOT FORGET TO ASK.
 *
 * Before this, the repository had no tracked hook at all, while clones were configured with
 * `core.hooksPath .githooks`. Git does not complain about a hooks path with no pre-push in it: it
 * runs nothing. So every push, tags included, went through ungated, in a state that looked wired.
 *
 * This test holds the facts that decide whether the gate exists: the hook is tracked and
 * executable; a clone that points core.hooksPath anywhere finds a pre-push there; a tag push runs
 * no heavy tool on the machine that types it and is refused without a recorded verdict naming the
 * tree and both edition pairs; and neither the hook nor its shell test reaches a merchant.
 * scripts/tests/test-pre-push-verdict.sh drives the hook itself, case by case.
 */
class TheReleaseGateIsArmedTest extends TestCase
{
    /** Test/Unit/Package -> the repository root, three levels up. */
    private static function root(): string
    {
        return dirname(__DIR__, 3);
    }

    /**
     * @return array{0: int, 1: string}
     */
    private static function git(string $args): array
    {
        $out = [];
        $status = 0;
        // This test's subject IS the git repository, and Magento\Framework\Shell needs an object
        // graph a unit run has not booted. The command is a constant plus one escapeshellarg'd
        // path, and Test/ is export-ignored, so this never leaves the development tree.
        // phpcs:ignore Magento2.Security.InsecureFunction
        exec('cd ' . escapeshellarg(self::root()) . ' && git ' . $args . ' 2>&1', $out, $status);

        return [$status, implode("\n", $out)];
    }

    private static function hook(): string
    {
        $path = self::root() . '/.githooks/pre-push';
        self::assertFileExists($path, '.githooks/pre-push does not exist');

        return (string) file_get_contents($path);
    }

    public function testTheHookIsTrackedAndExecutable(): void
    {
        [$status, $tracked] = self::git('ls-files -- .githooks/pre-push');
        self::assertSame(0, $status, 'git ls-files failed: ' . $tracked);
        self::assertSame(
            '.githooks/pre-push',
            trim($tracked),
            '.githooks/pre-push is not tracked. An untracked hook is absent in every fresh clone.'
        );
        self::assertTrue(is_executable(self::root() . '/.githooks/pre-push'), 'the hook is not executable');
    }

    /**
     * A hooks path with no pre-push in it runs nothing, silently. That was this repository's state.
     */
    public function testAConfiguredHooksPathHasAPrePushInIt(): void
    {
        [$status, $path] = self::git('config core.hooksPath');
        $path = trim($path);
        self::assertSame(0, $status, "This clone has no core.hooksPath. Fix, once:\n\n    git config core.hooksPath .githooks\n");
        self::assertSame('.githooks', $path, "core.hooksPath is \"{$path}\", not .githooks");
        $hook = self::root() . '/' . $path . '/pre-push';
        self::assertFileExists(
            $hook,
            "core.hooksPath is {$path} but there is no pre-push in it, so git runs no hook at all"
        );
        self::assertTrue(is_executable($hook), "{$hook} is not executable, so git skips it");
    }

    public function testATagPushRunsNoHeavyToolHereAndIsRefusedWithoutAVerdict(): void
    {
        $code = self::executableLines(self::hook());
        self::assertStringContainsString('refs/tags/', $code, 'the hook does not distinguish a tag push');

        foreach (['phpunit', 'phpcs', 'phpstan'] as $tool) {
            self::assertDoesNotMatchRegularExpression(
                '/vendor\/bin\/' . $tool . '/',
                $code,
                "the hook still runs {$tool} on this machine; suites belong on the test server"
            );
        }
        self::assertDoesNotMatchRegularExpression('/^\s*gate\(\)/m', $code, 'the hook defines gate(), a local runner');
        self::assertStringNotContainsString('MAGENTO_ROOT', $code, 'the hook reads MAGENTO_ROOT in executable code');

        self::assertStringContainsString('RIG_VERDICT', $code, 'the hook does not read a recorded verdict');
        foreach (['249 248', '249c 248c'] as $pair) {
            // The pair is matched as a pattern (a GREEN line may carry rig's allow-listed counts).
            self::assertStringContainsString(
                'VERDICT GREEN \\(installs ' . $pair,
                $code,
                "the hook does not require a GREEN verdict for the {$pair} pair"
            );
        }
        self::assertMatchesRegularExpression(
            '/\^\{tree\}/',
            $code,
            'the hook matches the verdict on something other than the tree; a squash merge keeps the tree'
        );
        self::assertStringContainsString('Tag push refused', $code, 'the hook does not refuse a tag without a verdict');
    }

    /** The stripper above, shown able to tell a comment from code. */
    public function testACommentNamingAToolDoesNotCountAsRunningIt(): void
    {
        $comment = "#!/usr/bin/env bash\n# runs \$root/vendor/bin/phpunit with MAGENTO_ROOT\nexit 0\n";
        self::assertStringNotContainsString('phpunit', self::executableLines($comment));
        self::assertStringContainsString(
            'vendor/bin/phpunit',
            self::executableLines("\$root/vendor/bin/phpunit -c phpunit.xml.dist\n"),
            'CONTROL: a real invocation was not seen'
        );
    }

    public function testNoManifestConstraintIsAWildcard(): void
    {
        $manifest = json_decode((string) file_get_contents(self::root() . '/composer.json'), true);
        self::assertIsArray($manifest);
        $examined = 0;
        foreach ($manifest['require'] ?? [] as $name => $constraint) {
            $examined++;
            self::assertNotSame('*', trim((string) $constraint), "{$name} is '*'");
            self::assertNotSame('', trim((string) $constraint), "{$name} has no constraint");
        }
        self::assertGreaterThanOrEqual(4, $examined, 'too few constraints examined to mean anything');
    }

    /**
     * The published archive is `git archive` of this repository. It must carry the module and must
     * not carry the hook, its shell test or Test/. Asserting an absence needs a positive beside it.
     */
    public function testThePublishedArchiveCarriesNeitherTheHookNorItsTest(): void
    {
        [$status, $listing] = self::git('archive HEAD | tar -t');
        self::assertSame(0, $status, 'git archive failed: ' . $listing);
        $entries = array_values(array_filter(array_map('trim', explode("\n", $listing))));

        self::assertContains('registration.php', $entries, 'CONTROL: the archive listing is not the shipped file set');
        self::assertGreaterThan(10, count($entries), 'CONTROL: the archive is nearly empty');
        foreach (['.githooks/', 'scripts/', 'Test/'] as $prefix) {
            self::assertSame(
                [],
                array_values(array_filter($entries, static fn (string $e): bool => str_starts_with($e, $prefix))),
                "the published archive ships {$prefix}"
            );
        }
    }

    /** Shell source with every comment line removed. */
    private static function executableLines(string $shell): string
    {
        $kept = [];
        foreach (explode("\n", $shell) as $line) {
            $stripped = preg_replace('/^\s*#.*$/', '', $line);
            if (trim((string) $stripped) !== '') {
                $kept[] = $stripped;
            }
        }

        return implode("\n", $kept);
    }

    public function testGitIsAvailable(): void
    {
        [$status, $out] = self::git('rev-parse --is-inside-work-tree');
        if ($status !== 0) {
            throw new RuntimeException('not inside a git work tree: ' . $out);
        }
        self::assertSame('true', trim($out));
    }
}
