# BlueFairy Cookie Consent for Hyvä

`bluefairy/module-cookie-consent-hyva` (`BlueFairy_CookieConsentHyva`), MIT licence.

Replaces the Luma banner of `bluefairy/module-cookie-consent` with an Alpine.js banner and
preferences centre on Hyvä themes. All decisions (re-consent, GPC/DNT, regions, script release,
Consent Mode updates) are made by the core module's engine; this package is only the view.

## Install

This companion is free and on public Packagist. The core module it extends,
`bluefairy/module-cookie-consent`, is a paid extension. Install it first, from
wherever you bought it: your Private Packagist repository, or the Adobe Commerce Marketplace with your
Marketplace access keys. Without that, `composer require` stops because it cannot find the package.

```bash
composer require bluefairy/module-cookie-consent-hyva
php bin/magento module:enable BlueFairy_CookieConsent BlueFairy_CookieConsentHyva
php bin/magento setup:upgrade
php -d memory_limit=2G bin/magento setup:di:compile
```

Then rebuild your Hyvä theme's CSS: the module registers its templates with Hyvä's Tailwind config
generator. Run your theme's build
command, for example `npm run build`, in the theme's `web/tailwind` directory:

```bash
php bin/magento hyva:config:generate
cd app/design/frontend/<Vendor>/<theme>/web/tailwind
npm run build
```

Deploy static content after the stylesheet has been rebuilt, never before: in production mode the store
serves the deployed copy. Back in the Magento project root:

```bash
# Production mode only
php bin/magento setup:static-content:deploy
php bin/magento cache:flush
```

The banner uses the theme's `btn` and `btn-primary` classes, with Reject and Accept styled the same.
Customise hides itself once the preferences are open and moves keyboard focus to the first
choice.

Works with Hyvä's strict CSP mode as well as the default one: the component is registered with
`Alpine.data()`, its Alpine attributes hold only property and method names, and the template
has no inline script.

Included with a BlueFairy Cookie Consent purchase (`bluefairy/module-cookie-consent`), which it
requires. Magento Open Source 2.4.8 or later, PHP 8.3, 8.4 or 8.5, Hyvä theme module 1.5 or later.

## Screenshots

![Hyvä banner](docs/images/hyva-banner.png)

![Hyvä preferences](docs/images/hyva-preferences.png)

## Tests

```
MAGENTO_ROOT=/path/to/magento /path/to/magento/vendor/bin/phpunit -c phpunit.xml.dist
npx jest   # reads the core engine from ../module-cookie-consent, or BF_CC_ENGINE
```
