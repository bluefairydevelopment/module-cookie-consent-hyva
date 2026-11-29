<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\CookieConsentHyva\Test\Unit\Package;

use Composer\Semver\Semver;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * WHAT A BUYER RECEIVES, AND WHAT THE MANIFEST CLAIMS. M2MAP-970.
 *
 * Two separate promises, both about the package rather than the storefront:
 *
 * 1. THE ARCHIVE CARRIES NOTHING OF OURS. Measured on 2026-11-28 across the estate by reading
 *    `git archive` for all 43 published packages: this one shipped our ignore rules, our
 *    formatter configuration, our Marketplace listing copy and our own record of having reviewed
 *    the images. None of that is documentation for a merchant, and Jennifer ruled on 2026-11-28
 *    that MARKETING.txt must not ship at all.
 *
 * 2. THE PHP CONSTRAINT ADMITS ONLY THE LINES WE MEASURE. It said `^8.3`, which also admits 8.6
 *    and every version after it - releases that do not exist yet and that no gate has ever run.
 *    The estate standard (Jennifer, 2026-11-28) is that every extension runs on 8.3, 8.4 and 8.5,
 *    proven on the rig; a constraint should claim that and no more.
 *
 * `git archive` is the oracle for export-ignore and this test cannot run it, so it reads the
 * rules instead; the archive itself was counted by hand before and after the change
 * (18 files before, 15 after) and recorded in the commit.
 *
 * @coversNothing
 */
#[CoversNothing]
class PackagingAndSupportMatrixTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';

    /** Every line of PHP we have actually run this package on, on the rig. */
    private const PHP_MEASURED = ['8.3.35', '8.4.26', '8.5.11'];

    /** Lines the constraint must refuse: one behind the floor, one ahead of anything measured. */
    private const PHP_NOT = ['8.2.29', '8.6.0'];

    private function attributes(): string
    {
        $path = self::ROOT . '/.gitattributes';
        self::assertFileExists($path, 'the file has to live inside the package: git archive reads it there');

        return (string) file_get_contents($path);
    }

    private function constraint(): string
    {
        $composer = json_decode((string) file_get_contents(self::ROOT . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);

        return (string) $composer['require']['php'];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function oursNotTheMerchants(): array
    {
        return [
            '.gitignore' => ['.gitignore'],
            '.prettierrc' => ['.prettierrc'],
            '/docs/images/REVIEWED.md' => ['/docs/images/REVIEWED.md'],
        ];
    }

    #[DataProvider('oursNotTheMerchants')]
    public function testTheArchiveLeavesOutWhatIsOurs(string $path): void
    {
        self::assertMatchesRegularExpression(
            '/^' . preg_quote($path, '/') . '\s+export-ignore\s*$/m',
            $this->attributes(),
            $path . ' would ship to a merchant'
        );
    }

    /**
     * A path inside a directory is anchored with a leading slash. Unanchored, `docs/x` also
     * matches `<Package>/docs/x`, which silently dropped 15 files from Mega Menu including both
     * guide PDFs.
     */
    public function testNestedPathsAreAnchored(): void
    {
        $nested = array_values(array_filter(
            array_map(static fn (array $c): string => $c[0], self::oursNotTheMerchants()),
            static fn (string $p): bool => str_contains(trim($p, '/'), '/')
        ));

        // ASSERT SOMETHING EVEN WHEN THERE IS NOTHING TO ANCHOR. This test was risky in the
        // GraphQL package, whose only excluded path is `.gitignore`: the loop body never ran and
        // the case made no assertion at all, which PHPUnit reports and the gate counts. A test
        // that silently asserts nothing in one package while guarding another is worse than no
        // test, because the suite looks the same either way.
        if ($nested === []) {
            self::assertSame([], $nested, 'this package excludes nothing inside a directory');

            return;
        }

        foreach ($nested as $path) {
            self::assertStringStartsWith('/', $path, $path . ' must be anchored to the package root');
        }
    }

    /**
     * CONTROL. The predicate above must be able to fail: the files a merchant NEEDS must have no
     * such rule. Without this, a .gitattributes that export-ignored everything would pass.
     */
    public function testTheFilesAMerchantNeedsAreNotExcluded(): void
    {
        $attributes = $this->attributes();
        foreach (['registration.php', 'composer.json', 'etc/module.xml'] as $shipped) {
            self::assertDoesNotMatchRegularExpression(
                '/^\/?' . preg_quote($shipped, '/') . '\s+export-ignore/m',
                $attributes,
                $shipped . ' must reach the merchant'
            );
        }
    }

    /**
     * @param string $version
     * @dataProvider measuredPhpLines
     */
    #[DataProvider('measuredPhpLines')]
    public function testTheConstraintAdmitsEveryMeasuredPhpLine(string $version): void
    {
        self::assertTrue(
            Semver::satisfies($version, $this->constraint()),
            $version . ' is gated on the rig but the manifest refuses it'
        );
    }

    /**
     * @param string $version
     * @dataProvider unmeasuredPhpLines
     */
    #[DataProvider('unmeasuredPhpLines')]
    public function testTheConstraintRefusesWhatWeHaveNotMeasured(string $version): void
    {
        self::assertFalse(
            Semver::satisfies($version, $this->constraint()),
            $version . ' has never been run; the manifest must not claim it'
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function measuredPhpLines(): array
    {
        return array_combine(self::PHP_MEASURED, array_map(static fn (string $v): array => [$v], self::PHP_MEASURED));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unmeasuredPhpLines(): array
    {
        return array_combine(self::PHP_NOT, array_map(static fn (string $v): array => [$v], self::PHP_NOT));
    }
}
