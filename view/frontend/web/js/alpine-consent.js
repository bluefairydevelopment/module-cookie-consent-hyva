/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 *
 * Alpine.js component for the Hyvä banner. A thin view over the core engine
 * (window.BlueFairyConsent); every decision is the engine's. Registered as
 * Alpine.data('bfCookieConsent') so it also runs under Alpine's CSP build.
 */
(function (root, factory) {
    'use strict';
    var api = factory(),
        register,
        done = false;

    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    } else {
        root.bfCookieConsent = api;
        // Hyvä's strict CSP runs the Alpine CSP build, where x-data must name a component
        // registered with Alpine.data(). The plain build accepts the same registration.
        register = function (Alpine) {
            if (done || !Alpine || typeof Alpine.data !== 'function') {
                return;
            }
            done = true;
            Alpine.data('bfCookieConsent', function () {
                return api();
            });
        };
        // ALPINE MAY ALREADY HAVE STARTED. This listened for alpine:init and nothing else, so if
        // a theme or another module loaded Alpine non-deferred in <head>, the event had already
        // fired, the registration never happened, and under the CSP build x-data="bfCookieConsent"
        // could not resolve a name outside the data-provider scope - the banner never mounted at
        // all. Blocking still held (the server emits type="text/plain"), but the visitor had no
        // way to consent. M2MAP-854, 2026-11-29.
        // BOTH PATHS, NOT ONE OR THE OTHER. The first attempt at this fix made them exclusive -
        // register now if Alpine is here, otherwise listen - and the suite caught it: Alpine being
        // present when this file evaluates does NOT mean it has started. Hyva loads Alpine
        // deferred and dispatches alpine:init later, so `window.Alpine` can already be an object
        // whose plugins have not run, and registering against it is not guaranteed to survive
        // into the started instance. register() is idempotent, so doing both costs nothing and
        // the banner mounts whichever order the two scripts happen to load in.
        register(root.Alpine);
        if (typeof root.addEventListener === 'function') {
            root.addEventListener(
                'alpine:init',
                function () {
                    register(root.Alpine);
                },
                { once: true }
            );
        }
    }
})(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    return function bfCookieConsent(win, doc) {
        win = win || window;
        doc = doc || document;
        return {
            ready: false,
            visible: false,
            prefsOpen: false,
            mode: 'opt_in',
            categories: (win.BlueFairyConsentConfig && win.BlueFairyConsentConfig.categories) || [],
            selected: [],
            ctl: null,
            initialised: null,

            init: function () {
                var self = this;

                // Alpine v3 calls init() itself; a second call must not build a second controller.
                if (this.initialised) {
                    return this.initialised;
                }
                if (!win.BlueFairyConsent || !win.BlueFairyConsentConfig) {
                    return Promise.resolve();
                }
                this.ctl = win.BlueFairyConsent.create(win.BlueFairyConsentConfig, win, doc);
                win.BlueFairyConsentController = this.ctl;
                this.ctl.onChange(function () {
                    self.sync();
                });
                this.initialised = this.ctl.ready.then(function () {
                    self.ready = true;
                    self.sync();
                });
                this.manageFocus();
                this.listenForReopen();
                return this.initialised;
            },
            /**
             * Open the preferences from a control OUTSIDE this component: any element carrying
             * data-bf-cc="reopen", which is what the Cookie Policy table widget prints.
             *
             * The core module handles that attribute in consent-ui.js, the Luma view, which a
             * Hyvä storefront does not load. Without this the button on the policy page - the
             * page that exists so a visitor can change their mind - did nothing.
             */
            listenForReopen: function () {
                var self = this;

                if (typeof doc.addEventListener !== 'function') {
                    return;
                }
                doc.addEventListener('click', function (e) {
                    if (e.target && e.target.closest && e.target.closest('[data-bf-cc="reopen"]')) {
                        e.preventDefault();
                        self.reopen();
                    }
                });
            },
            /**
             * Move focus into the dialog when it opens, trap Tab while it is open, and let
             * Escape close the preferences panel.
             *
             * DONE IN JAVASCRIPT, NOT IN THE TEMPLATE, ON PURPOSE. Hyvä's strict CSP runs the
             * Alpine CSP build, which evaluates bare property and method names only - no inline
             * expressions, and no `@keydown="handler($event)"`. Every attribute in banner.phtml
             * is a bare name and a test enforces that, so adding behaviour there would either
             * break the CSP build or weaken the rule. Listeners attached to $el have neither
             * problem and work identically on Luma, Hyvä and Hyvä strict.
             *
             * The banner renders into before.body.end, i.e. last in the DOM, and nothing moved
             * focus into it: a keyboard visitor Tabbed past the entire page to reach "Reject
             * all", and a screen-reader user was never told it had appeared. M2MAP-854.
             */
            manageFocus: function () {
                var self = this,
                    el = this.$el;

                if (!el || typeof el.addEventListener !== 'function') {
                    return;
                }
                if (typeof this.$watch === 'function') {
                    this.$watch('visible', function (now, was) {
                        if (now && !was) {
                            self.focusFirst();
                        }
                    });
                }
                el.addEventListener('keydown', function (e) {
                    var items, first, last;

                    // Escape closes the PREFERENCES, never the banner: dismissing a consent
                    // prompt with no answer is consent by omission.
                    if (e.key === 'Escape' && self.prefsOpen) {
                        self.ctl.preferencesOpen = false;
                        self.prefsOpen = false;
                        self.focusFirst();
                        e.preventDefault();
                        return;
                    }
                    if (e.key !== 'Tab' || !self.visible) {
                        return;
                    }
                    items = self.focusableItems();
                    if (!items.length) {
                        return;
                    }
                    first = items[0];
                    last = items[items.length - 1];
                    if (e.shiftKey && doc.activeElement === first) {
                        last.focus();
                        e.preventDefault();
                    } else if (!e.shiftKey && doc.activeElement === last) {
                        first.focus();
                        e.preventDefault();
                    }
                });
            },
            /** Focusable elements inside THIS component, in document order. */
            focusableItems: function () {
                var el = this.$el;

                if (!el || typeof el.querySelectorAll !== 'function') {
                    return [];
                }
                return Array.prototype.filter.call(
                    el.querySelectorAll('button, [href], input, select, textarea, [tabindex]'),
                    function (node) {
                        return (
                            !node.disabled &&
                            node.getAttribute('tabindex') !== '-1' &&
                            !!(node.offsetParent || node.getClientRects().length)
                        );
                    }
                );
            },
            focusFirst: function () {
                var timer = typeof win.setTimeout === 'function' ? win.setTimeout : setTimeout,
                    self = this;

                // After Alpine has applied x-show, or the element is still display:none and
                // .focus() silently does nothing.
                timer(function () {
                    var first = self.focusableItems()[0];

                    if (first && typeof first.focus === 'function') {
                        first.focus();
                    }
                }, 0);
            },
            sync: function () {
                this.visible = this.ctl.bannerVisible;
                this.prefsOpen = this.ctl.preferencesOpen;
                this.mode = this.ctl.mode;
                this.selected = this.ctl.categories.slice();
            },
            isRequired: function (code) {
                return this.categories.some(function (c) {
                    return c.code === code && c.required;
                });
            },
            isSelected: function (code) {
                return this.isRequired(code) || this.selected.indexOf(code) >= 0;
            },
            toggle: function (code) {
                var i;

                if (this.isRequired(code)) {
                    return;
                }
                i = this.selected.indexOf(code);

                if (i >= 0) {
                    this.selected.splice(i, 1);
                } else {
                    this.selected.push(code);
                }
            },
            // The template may name methods only (no arguments, no "!"), so these read the
            // x-for item from this.category, which Alpine puts in scope for the call.
            isCategorySelected: function () {
                return this.isSelected(this.category.code);
            },
            toggleCategory: function () {
                this.toggle(this.category.code);
            },
            prefsClosed: function () {
                return !this.prefsOpen;
            },
            customise: function () {
                var timer = typeof win.setTimeout === 'function' ? win.setTimeout : setTimeout,
                    self = this;

                // Set it on the CONTROLLER, not just locally. sync() overwrites this.prefsOpen
                // from this.ctl.preferencesOpen on every change, so a local-only flag meant any
                // emit() between "Customise" and "Save choices" snapped the panel shut and
                // discarded the visitor's in-progress ticks. Luma always did this correctly.
                this.ctl.preferencesOpen = true;
                this.prefsOpen = true;
                // Customise hides itself once the preferences are open, so keyboard focus moves
                // to the first choice the visitor can change, after Alpine has shown it.
                timer(function () {
                    // Scoped to THIS component's root. A document-wide selector sent focus to
                    // the wrong banner when two instances were on a page; Luma scopes by #bf-cc.
                    var root = self.$el && self.$el.querySelector ? self.$el : doc,
                        box = root.querySelector
                            ? root.querySelector('[data-bf-cc-prefs] input[type="checkbox"]:not([disabled])')
                            : null;

                    if (box && typeof box.focus === 'function') {
                        box.focus();
                    }
                }, 0);
            },
            acceptAll: function () {
                return this.ctl.acceptAll();
            },
            rejectAll: function () {
                return this.ctl.rejectAll();
            },
            save: function () {
                return this.ctl.save(this.selected);
            },
            reopen: function () {
                this.ctl.reopen();
            },
            showReopen: function () {
                // NOT excluded in 'none' mode. "No banner" is the merchant's choice about the
                // BANNER; it must not also remove the visitor's only way to change their mind.
                // With `&& this.mode !== 'none'` a rest-of-world visitor got every category
                // granted on first byte, no banner, and no control on any page. The Luma UI
                // carried the same defect. M2MAP-854, 2026-11-29.
                return this.ready && !this.visible;
            }
        };
    };
});
