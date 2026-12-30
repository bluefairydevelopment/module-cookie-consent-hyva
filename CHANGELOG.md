# Changelog

## Unreleased

### Documentation

- The installation steps say first that the core module is a paid extension and where to get it, and they enable it
  together with this package. Enabling this package alone is refused by Magento while the core is not enabled.
- The installation steps now rebuild the theme stylesheet before static content is deployed. In production
  mode a store that deploys first keeps serving the old stylesheet.
- They also compile dependency injection and flush the cache, which they left out.

### Changed

- Development tooling only: the versions of the JavaScript test tools are now pinned, so every
  release check runs the same ones. Nothing changes in the extension a merchant installs.

## 1.0.3 — 2026-11-30

### Fixed

- The **Change cookie preferences** button on the Cookie Policy table now works on Hyvä.
  It did nothing, because the listener for it ships with the Luma banner, which a Hyvä
  storefront does not load. The corner **Cookie settings** button was not affected.

### Changed

- The documented PHP support now matches the package requirement: PHP 8.3, 8.4 or 8.5.

## 1.0.2 — 2026-11-29

Requires `bluefairy/module-cookie-consent` 1.1 or later: the base module carries settings this
banner's behaviour depends on.

### Fixed

- **The banner mounts whichever order the scripts load in.** The component registered itself with
  Alpine only from the `alpine:init` event, so when a theme or another module loaded Alpine
  non-deferred in `<head>` the event had already fired, the registration never happened, and under
  Hyvä's strict CSP build `x-data="bfCookieConsent"` could not resolve the name - the banner never
  appeared at all. Blocking still held, so no consent was breached: the visitor simply had no way
  to consent. It now registers immediately when Alpine is already present *and* on the event,
  because Alpine being defined does not mean Alpine has started; the registration happens once
  either way.
- **"Cookie settings" reappears after a choice** on a store where the banner is configured not to
  show, instead of staying hidden with no way back to the preferences.
- **Customise opens the preferences panel** on the controller as well as in the component, so the
  two cannot disagree about whether it is open.
- **Focus moves into the banner when it appears, stays inside while it is open, and returns to the
  control that opened the preferences.** Escape closes the preferences panel.
- **The banner can be finished on a short screen**: it scrolls within the viewport instead of
  running off it, which on a phone in landscape left "Save choices" unreachable.
- The component's element lookups are scoped to its own root rather than the whole document, so two
  banners on one page cannot drive each other.

### Changed

- Requires `bluefairy/module-cookie-consent` ^1.1 (was ^1.0).

## 1.0.1 — 2026-11-11

### Changed

- Documentation: product images signed off for the store gallery. The review record (`docs/images/REVIEWED.md`) now ships with the package.

## 1.0.0 — 2026-11-09

### Fixed

- The banner works under Hyvä's strict CSP (Alpine CSP build). The component is registered with `Alpine.data('bfCookieConsent')` and every Alpine attribute names a property or a method instead of holding an expression (`@click="rejectAll"`, `x-show="prefsClosed"`, `:checked="isCategorySelected"`). Behaviour without strict CSP is unchanged. Needs the matching `bluefairy/module-cookie-consent` change, which registers the head scripts with Hyvä's CSP helper.
- Customise moves keyboard focus to the first choice the visitor can change; the button hides itself, so focus was lost.
- npm's cache and logs (`.cache/`) are no longer part of the package.
- Requires Hyvä theme-module 1.5 or later; 1.3.x is fatal on Magento 2.4.9.
- The Alpine component no longer initialises twice. The template called `init()` from `x-init` although Alpine v3 already calls it, so each page built two consent controllers, fetched the region twice and sent duplicate Consent Mode updates and `bf-cookie-consent` events. `init()` is now also safe to call more than once.
- An absolute http(s) Cookie Policy Page URL now links to that URL instead of being appended to the store base URL. Needs the matching `bluefairy/module-cookie-consent` change (`Consent::getPolicyHref()`).

### Added

- Alpine.js banner and preferences centre for Hyvä, driven by the core consent engine.
