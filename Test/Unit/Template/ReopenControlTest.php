<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\CookieConsentHyva\Test\Unit\Template;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * THE "COOKIE SETTINGS" CONTROL MUST NOT BE THE THEME'S BUTTON.
 *
 * It carried `class="fixed z-40 left-3 bottom-3 text-xs btn"`, so the control a visitor uses to
 * WITHDRAW consent was drawn by whatever the merchant's own design system makes `btn` mean - on a
 * light homepage, frequently almost invisible. An extension cannot know what it will land on.
 *
 * It now uses `bf-cc-reopen`, defined once in the BASE module's css/reopen.css and shared with the
 * Luma banner, so both themes get the same legible cookie and neither inherits the store's taste.
 * The base stylesheet is linked rather than Tailwind utilities used, because a utility class takes
 * its colour from the theme's Tailwind config - which is the problem, not the fix.
 *
 * Jennifer asked for this on 2026-11-29. @coversNothing - it is a template fact.
 */
#[CoversNothing]
class ReopenControlTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';

    private function template(): string
    {
        $path = self::ROOT . '/view/frontend/templates/banner.phtml';
        self::assertFileExists($path);

        return (string) file_get_contents($path);
    }

    /**
     * The reopen button's own tag, isolated, so the assertions are about IT and not about the
     * Accept/Reject buttons - which legitimately still use the theme's `btn`.
     */
    private function reopenTag(): string
    {
        $t = $this->template();
        $i = strpos($t, 'x-show="showReopen"');
        self::assertNotFalse($i, 'the reopen control must still exist');
        $start = strrpos(substr($t, 0, $i), '<button');
        self::assertNotFalse($start);
        $end = strpos($t, '</button>', $start);

        return substr($t, $start, $end - $start + 9);
    }

    public function testTheControlUsesTheModulesOwnClassAndNotTheThemes(): void
    {
        $tag = $this->reopenTag();

        self::assertStringContainsString('class="bf-cc-reopen"', $tag);
        self::assertStringNotContainsString('btn', $tag, 'the theme decides what btn looks like; we cannot');
        foreach (['text-xs', 'z-40', 'left-3', 'bottom-3'] as $utility) {
            self::assertStringNotContainsString($utility, $tag, $utility . ' belongs in the stylesheet now');
        }
    }

    /**
     * CONTROL: the Accept/Reject/Customise buttons SHOULD still be the theme's buttons - they sit
     * inside the banner, where matching the store is right. If this failed, the test above would
     * be passing because the template had lost its buttons rather than because the reopen control
     * was cured.
     */
    public function testTheBannersOwnButtonsStillUseTheTheme(): void
    {
        self::assertStringContainsString('class="btn btn-primary"', $this->template());
        self::assertGreaterThanOrEqual(3, substr_count($this->template(), 'class="btn'));
    }

    public function testItIsACookieWithAnAccessibleName(): void
    {
        $tag = $this->reopenTag();

        self::assertStringContainsString('<svg', $tag);
        self::assertStringContainsString('fill-rule="evenodd"', $tag);
        self::assertStringContainsString('aria-hidden="true"', $tag, 'the icon is decoration');
        self::assertMatchesRegularExpression('/aria-label="[^"]*Cookie settings/', $tag);
        self::assertStringContainsString('bf-cc-reopen__label', $tag, 'and a visible-to-readers label');
    }

    /**
     * The class is defined in the base module, so the template has to link that stylesheet or the
     * control ships unstyled - which is exactly the state this change exists to end.
     */
    public function testTheBaseStylesheetIsLinked(): void
    {
        self::assertStringContainsString(
            "BlueFairy_CookieConsent::css/reopen.css",
            $this->template(),
            'bf-cc-reopen is defined in the base module; link it or the control has no styling at all'
        );
    }

    /**
     * Strict CSP: every Alpine attribute on this control names a property or a method, never an
     * expression, and there is no inline handler.
     */
    public function testTheControlStaysCspSafe(): void
    {
        $tag = $this->reopenTag();

        self::assertStringContainsString('@click="reopen"', $tag);
        self::assertStringContainsString('x-show="showReopen"', $tag);
        self::assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $tag);
        self::assertDoesNotMatchRegularExpression('/(x-show|@click)="[^"]*[()\s!&|.]/', $tag,
            'an expression here is refused by the Alpine CSP build');
    }
}
