# BlueFairy_FreeGiftHyva

**Free and open source (MIT).** The Hyvä theme companion for the paid `bluefairy/module-free-gift` extension. Published on packagist.org; the core module is sold separately.


> **[Free Gift — Hyvä Companion — Installation & Usage Guide (PDF)](docs/FreeGiftHyvaGuide.pdf)** — this README and
> `FEATURES.md`, typeset with the storefront and admin screenshots.

Hyvä **Theme** companion for BlueFairy_FreeGift (a storefront built on `Hyva_Theme`; it does not need, and does not touch, Hyvä Checkout). On the Hyvä cart page (layout handle `hyva_checkout_cart_index`, which Hyvä Theme gives the cart page) it removes the core module's Luma progress bar, gift popup and countdown and puts Alpine.js / Tailwind CSS versions in `checkout.cart.form.before`; on the Hyvä product page (`hyva_catalog_product_view`) it swaps in its own badge template.

---

## Requirements

| Requirement | Version |
|------------|---------|
| BlueFairy_FreeGift (core module) | Required, version 1.2.6 or later (`bluefairy/module-free-gift ^1.2.6`). The gift popup asks the core which rules have a gift to choose, and which sizes and colours can be bought. Versions before 1.2.6 cannot answer that. Update both packages together |
| Hyva_Theme | Required (`hyva-themes/magento2-theme-module ^1.3.11`, as `composer.json` declares). The templates work under Hyvä's strict Content Security Policy (the `Hyva/default-csp` theme) and on the plain `Hyva/default` theme |
| Magento 2 | 2.4.8 or 2.4.9 (`magento/framework ~103.0.8`) |
| PHP | 8.3, 8.4 or 8.5 (PHP 8.5 on Magento 2.4.9 only) |
| Alpine.js | Included with Hyva_Theme |
| Tailwind CSS | Included with your Hyvä theme. Version 3 (Hyvä's default theme up to 1.3) and version 4 (from 1.4) are supported. Tested with the default themes 1.3.24 and 1.5.2, with and without the strict policy |

---

## Installation

### 1. Require the package

This companion is free and on public Packagist. The core module it extends,
`bluefairy/module-free-gift` (`^1.2.6`), is a paid extension. Install it first, from
wherever you bought it: your Private Packagist repository, or the Adobe Commerce Marketplace with your
Marketplace access keys. Without that, `composer require` stops because it cannot find the package.

If you bought the core module from our own store, use Composer 2.2 or 2.11: our private repository
refuses other versions. Check yours with `composer --version`.

```bash
composer require bluefairy/module-free-gift-hyva
```

### 2. Enable both modules

```bash
php bin/magento module:enable BlueFairy_FreeGift BlueFairy_FreeGiftHyva
```

### 3. Run setup and compile

```bash
php bin/magento setup:upgrade
php -d memory_limit=2G bin/magento setup:di:compile
```

### 4. Rebuild your theme's CSS

Hyvä compiles one stylesheet per theme, from the classes it finds in the registered modules. Until
yours is rebuilt, the templates have only the classes your theme already uses. This is the same for a theme with
Tailwind 3 and one with Tailwind 4. Run your theme's build
command, for example `npm run build`, in the theme's `web/tailwind` directory:

```bash
php bin/magento hyva:config:generate
cd app/design/frontend/<Vendor>/<theme>/web/tailwind
npm run build
```

### 5. Deploy static content and flush the cache

Deploy static content after the stylesheet has been rebuilt, never before: in production mode the store
serves the deployed copy. Back in the Magento project root:

```bash
# Production mode only
php bin/magento setup:static-content:deploy
php bin/magento cache:flush
```

### 6. Verify installation

```bash
php bin/magento module:status BlueFairy_FreeGiftHyva
# Expected: Module is enabled
```

---

## Components

Everything below is read from the templates in `view/frontend/templates/` and the two layout files in
`view/frontend/layout/`.

### Gift Popup (`freeGiftPopup`)

**Template:** `view/frontend/templates/cart/gift-popup.phtml` (cart page; view model `BlueFairy\FreeGift\ViewModel\Cart\GiftPopup`)

For a *Customer Selects Gift* rule that applies to the cart. The button also shows, without a reload, when a change on the
cart page makes the cart earn the gift, and it goes when the cart no longer does:

- **The button is there only when there is something to choose.** The server leaves it out when the shopper has as many gifts as the rule's *Gift Quantity* allows, and when none of its gifts can be offered in this store.
- **Asks for the gifts when the shopper opens it** (`openDialog()` -> `loadGifts()`, a POST to `bluefairy_freegift/cart/giftpopup`), once, and not before.
- **Never opens by itself.** The dialog is not on the page until the shopper opens it.
- **Shows each gift's** image, name (its SKU when it has no name) and description. Long names wrap.
- **Configurable gifts**: one select per option. A value that cannot be bought with the choices before it is marked "(not available)" and cannot be chosen.
- **Adds by POST** (`addGift()`, to `bluefairy_freegift/cart/giftadd`) with the gift's SKU and chosen options, and the form key the view model renders into the component.
- **After an add** the browser loads the cart page, as Hyvä does when a shopper removes an item. The gift, the totals and everything that your theme or another extension shows there are then right, and the page shows the message of the store: that the gift was added, or how many were.
- **When a gift is not added**, the dialog stays open and says why, in the words of the store. When the gifts cannot be loaded it says that, with a button *Try again*. "No gifts available right now." is shown only when the store answers that there are none.
- **Two rules on one page** do not disturb each other: an answer for one popup never closes or changes the other.
- **Accessibility**: focus is kept inside the open dialog and returned to the button when it closes. After an add it is on the heading of the cart page. An option without a choice is named at its field, and gets the focus. Messages are read out by a screen reader.

Styling: a fixed overlay `bg-black/50` behind a white, rounded, `shadow-2xl` card (`max-w-lg`); success and error messages in green / red panels; disabled buttons at half opacity.

### Progress Bar (`freeGiftProgressBar`)

**Template:** `view/frontend/templates/cart/progress-bar.phtml` (cart page; view model `BlueFairy\FreeGift\ViewModel\Cart\ProgressBar`)

How close the cart is to each applicable rule's threshold.

- **Comes with the cart.** The server draws the bars in the HTML of the page, and in the new cart that Hyvä puts in the page after a change. The bar is there before any script runs, and nothing moves when the component takes over.
- **Updates on `private-content-loaded`**, the event with which Hyvä hands out the customer sections (section
  `bluefairy_freegift_bars`). Section data that was made before the page is left out: the browser may have kept it from an earlier page, with an old amount.
- **No request of its own**, and no timer.
- **Accessibility**: a change of the message is read out by a screen reader, once. The message a page starts with is not. Each bar has a name of its own that says which offer it is, for example "Free gift when you spend $50.00". Its width does not move for a shopper whose system asks for less motion.
- **Message**: the rule's progress-bar message with the remaining amount. When the threshold is met it says what became of the gift: it is in the cart, it can be chosen, or the cart cannot have it. The README of the core module lists the texts under *Cart Progress Bar*.

Styling: a grey track (`bg-gray-200`) with a **blue** fill (`bg-blue-600`) that turns **green** (`bg-green-600`) when the gift is in the cart or ready to be chosen, its width animated (`transition-all duration-500 motion-reduce:transition-none`); the panel is grey, and turns green with the fill.

### Countdown Timer (`freeGiftCountdown`)

**Template:** `view/frontend/templates/widget/countdown.phtml` (block `BlueFairy\FreeGift\Block\Widget\Countdown`; on the cart page, and wherever you place
the widget *Free Gift Countdown Timer*)

- **Server-rendered end** — the block renders the end timestamp into the component: the end (23:59:59) of the rule's Countdown End Date when it is set, otherwise of its To Date, in the store's time zone (`Model/Timer/CountdownProvider`; see the core README's *Countdown End Date* row). A page with the timer carries the countdown cache tag, so a rule change purges it from the full-page cache (core README, *Full-Page Cache*).
- **Shows days, hours and minutes in words**, for example "2 days 7 hours 59 minutes", and "less than 1 minute" at the last. The text changes once a minute (`setTimeout`), and when the shopper comes back to the page; plain JavaScript, no library. The time is worked out with the clock of the shopper's computer.
- **At the end** it stops and shows *"Promotion has ended"* in red in the place of the time.
- **Accessibility**: the time has the name "Free gift countdown" (`role="timer"`) and is not read out at each change. The end is read out once (`role="status"`).
- **A widget linked to a rule** shows only while that rule is active, in date, and for the shopper's store view and customer group.

Styling: a yellow panel (`bg-yellow-50`, `border-yellow-300`), the time in bold.

### Product Badge

**Template:** `view/frontend/templates/product/gift-label.phtml`, set on the core module's
`bluefairy.freegift.product.label` block by `hyva_catalog_product_view.xml` (and
`hyva_checkout_cart_index.xml`). The same rules and markup as the core badge (README of
`BlueFairy_FreeGift`, "Product Badges" - active, in-date rules that list the product as a gift),
each in an inline flex wrapper. A text badge has a light green box (`bg-green-50`, `border-green-200`,
`text-green-700`); an image badge has none. No JavaScript.

### Gift Label in the Minicart

Hyvä's minicart shows "Free gift — no charge" among the details of a gift line. The plugin `Plugin/CustomerData/GiftLabelInMinicart` puts it there: Hyvä would show the text of the core module as an error, in red.

---

## Template Override

In a store view with a Hyvä theme, every Free Gift countdown uses this package's Alpine.js template: the one on the cart
page, a widget you put into a CMS page or block, and a widget you made under **Content → Elements → Widgets**. You do not choose a
template for it. The setting **Stores → Configuration → Advanced → Developer → Template Settings → Minify Html** makes no
difference to this. A store view with a Luma theme keeps the Luma countdown, so one installation can serve both.

A template you chose yourself stays:

- one you set for the block in layout XML, or in the widget code (`template="..."`), unless it is the Luma countdown itself;
- your theme's own copy of the Luma countdown,
  `app/design/frontend/YourVendor/YourTheme/BlueFairy_FreeGift/templates/widget/countdown.phtml`. Its script does not run
  under Hyvä's strict Content Security Policy. Copy this package's template instead, to
  `app/design/frontend/YourVendor/YourTheme/BlueFairy_FreeGiftHyva/templates/widget/countdown.phtml`.

For developers: the plugin `Plugin/Block/Widget/HyvaCountdownTemplate`, declared in `etc/frontend/di.xml`, replaces the
countdown block's default template when Hyvä says that the current theme is a Hyvä one.

---

## Customization

### Tailwind CSS Classes

All components use Tailwind CSS classes. You can customize colors, spacing, and typography by overriding template files: copy a component template to your custom theme and modify the Tailwind class names.

Example: change the progress bar's fill from blue to indigo:
- Locate `hasGift(this.bar) ? 'bg-green-600' : 'bg-blue-600'` in `cart/components.phtml`, and `$hasGift ? 'bg-green-600' : 'bg-blue-600'` in `cart/progress-bar.phtml`.
- In both, replace `bg-blue-600` with `bg-indigo-600` (a class new to your build needs the Tailwind build re-run; this module registers its templates with Hyvä's config generator, `Observer/RegisterModuleForHyvaConfig`).

### Alpine.js Component Extension

The HTML and the scripts are in different templates. Hyvä replaces the cart's HTML after each cart change, and with a
strict Content Security Policy a script in the new HTML does not run. So the cart page has the scripts at its end,
outside that part, while *Enable Free Gift* is Yes:

| Component | HTML | Script |
|---|---|---|
| `freeGiftPopup` | `cart/gift-popup.phtml` | `cart/components.phtml` |
| `freeGiftProgressBar` | `cart/progress-bar.phtml` | `cart/components.phtml` |
| `freeGiftCountdown` | `widget/countdown.phtml` | `widget/countdown-component.phtml` |

A theme's own copy of an HTML template from before version 1.3.2 still has its script in it, and that script is the one
used when the cart page loads with it. When the HTML first appears after a cart change, only the scripts in the table are
there. So make a new copy of the HTML template from this version, put your changes to the HTML in it, and move your
changes to the script to a copy of the script template. A copy of `cart/gift-popup.phtml` or
`widget/countdown.phtml` from before version 1.3.2 does not fit the script of this version. The old popup also still offers
sizes and colours that cannot be bought, and the old countdown still shows seconds.

To extend or customize the Alpine.js behavior:

1. **Create a custom template** in your theme: `app/design/frontend/YourVendor/YourTheme/BlueFairy_FreeGiftHyva/templates/cart/components.phtml`.
2. **Modify the component logic** — add custom event handlers, validation, or API calls.
3. **Ensure form security** — post a form key with every POST (this template posts the one its view model renders; `hyva.getFormKey()` gives the same value in a custom template).

---

## Troubleshooting

### Hyva_Theme is not installed

**Issue:** Components do not render; Alpine.js errors in browser console.

**Solution:**
1. Verify Hyva_Theme is installed: `php bin/magento module:status Hyva_Theme`.
2. Ensure `BlueFairy_FreeGiftHyva` module sequence includes `Hyva_Theme` in `etc/module.xml`.
3. Flush cache and static files: `php bin/magento cache:flush && rm -rf pub/static/frontend/*`.

### Module load order conflict

**Issue:** FreeGiftHyva templates are not being used; Luma templates appear instead.

**Solution:**
1. Check module sequence in `etc/module.xml` — `BlueFairy_FreeGiftHyva` must load after `BlueFairy_FreeGift` and `Hyva_Theme`.
2. Recompile DI: `php bin/magento setup:di:compile`.
3. Clear cache and static files: `php bin/magento cache:flush && rm -rf pub/static/frontend/*`.

### Alpine.js component not initializing

**Issue:** Gift popup or progress bar does not appear; console shows "freeGiftPopup is not defined" or similar.

**Solution:**
1. Verify Alpine.js is loaded — open browser DevTools (F12) and check that `window.Alpine` is defined.
2. Check the page is rendered by a Hyvä theme: the gift popup and the progress bar are added only on the `hyva_checkout_cart_index` (cart) handle, and the badge on `hyva_catalog_product_view` (product). A countdown can also be a widget on any page. The templates are rendered on the server; they are not in `pub/static`.
3. Hard-refresh the page (Ctrl+Shift+R or Cmd+Shift+R).
4. Ensure the rule's Scenario is "Customer Selects Gift" and the rule conditions match the current cart.

### Progress bar does not update after cart changes

**Issue:** Progress bar shows stale data or does not animate.

**Solution:**
1. Verify the rule has "Show Progress Bar" enabled in the admin.
2. Check browser console (F12) for JavaScript errors in the `freeGiftProgressBar` component.
3. After a cart change Hyvä puts a new cart in the page, with its bar, or hands out the section `bluefairy_freegift_bars` with its `private-content-loaded` event: check that the section is in the answer to `customer/section/load`.
4. Clear Magento cache: `php bin/magento cache:flush`.

### Countdown timer does not appear

**Issue:** Countdown timer block is not visible on the cart page.

**Solution:**
1. Verify the rule has "Show Countdown Timer" enabled in the admin.
2. Confirm the rule has a *Countdown End Date* or a *To Date* in the future (the countdown needs an end, and is not shown once it has passed). For a widget with a *Gift Rule ID*, also check that the rule is active today, for this store view and for the shopper's customer group.
3. Check layout XML handles — this package's `view/frontend/layout/hyva_checkout_cart_index.xml` places the countdown block `bluefairy.freegift.hyva.countdown` in `checkout.cart.form.before`.
4. Flush static files and cache: `rm -rf pub/static/frontend/* && php bin/magento cache:flush`.
5. Check browser console for JavaScript errors in the countdown component.

