# BlueFairy_FreeGiftHyva

**Free and open source (MIT).** The Hyvä theme companion for the paid `bluefairy/module-free-gift` extension. Published on packagist.org; the core module is sold separately.


> **[Free Gift — Hyvä Companion — Installation & Usage Guide (PDF)](docs/FreeGiftHyvaGuide.pdf)** — this README and
> `FEATURES.md`, typeset with the storefront screenshots.

Hyvä **Theme** companion for BlueFairy_FreeGift (a storefront built on `Hyva_Theme`; it does not need, and does not touch, Hyvä Checkout). On the Hyvä cart page (layout handle `hyva_checkout_cart_index`, which Hyvä Theme gives the cart page) it removes the core module's Luma progress bar, gift popup and countdown and puts Alpine.js / Tailwind CSS versions in `checkout.cart.form.before`; on the Hyvä product page (`hyva_catalog_product_view`) it swaps in its own badge template.

---

## Requirements

| Requirement | Version |
|------------|---------|
| BlueFairy_FreeGift (core module) | Required, version 1.2.6 or later (`bluefairy/module-free-gift ^1.2.6`). The gift popup asks the core which rules have a gift to choose, and which sizes and colours can be bought. Versions before 1.2.6 cannot answer that. See *Updating* |
| Hyva_Theme | Required (`hyva-themes/magento2-theme-module ^1.3.11`, as `composer.json` declares). The templates work under Hyvä's strict Content Security Policy (the `Hyva/default-csp` theme) and on the plain `Hyva/default` theme |
| Magento 2 | 2.4.8 or 2.4.9 (`magento/framework ~103.0.8`) |
| PHP | 8.3, 8.4 or 8.5 (PHP 8.5 on Magento 2.4.9 only) |
| Alpine.js | Version 3, included with Hyva_Theme. The gift popup, the progress bar and the countdown do not run in a theme that still uses Alpine.js 2: they are registered with `Alpine.data()`, which came with version 3 |
| Tailwind CSS | Included with your Hyvä theme. Version 3 (Hyvä's default theme up to 1.3) and version 4 (from 1.4) are supported. Tested with the default themes 1.3.24 and 1.5.2, with and without the strict policy |

---

## Installation

Run all commands in the Magento project root, as the user who owns Magento's files, and never as root: the store cannot
write to files that root has made, and can stop with errors. On a cPanel server that user is the account of the site.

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

On a live store the first command shows the maintenance page to shoppers. Without it they would see errors, and pages without
styles, until step 5 is done: `setup:upgrade` empties the folders `generated` and `pub/static`. Step 5 ends the maintenance.

```bash
php bin/magento maintenance:enable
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
command, for example `npm run build`, in the theme's `web/tailwind` directory. If that directory has no `node_modules` yet,
run `npm ci` there first:

```bash
php bin/magento hyva:config:generate
cd app/design/frontend/<Vendor>/<theme>/web/tailwind
npm run build
```

### 5. Deploy static content and flush the cache

Deploy static content after the stylesheet has been rebuilt, never before: in production mode the store
serves the deployed copy. In developer and default mode, leave the first command out: Magento makes the files when they
are asked for. Back in the Magento project root:

```bash
php bin/magento setup:static-content:deploy
php bin/magento cache:flush
php bin/magento maintenance:disable
```

### 6. Verify installation

```bash
php bin/magento module:status BlueFairy_FreeGiftHyva
# Expected: Module is enabled
```

---

## Updating

Read the changelog of the core module first: when you update it from version 1.2.5 or earlier, `setup:upgrade` deletes the
emails in its gift log for good. Then update this package and the core module together:

```bash
php bin/magento maintenance:enable
composer update "bluefairy/*free-gift*"
```

Then do steps 3, 4 and 5 of the installation. Step 5 ends the maintenance.

If you update only one of the two:

- **Only the core module, to 1.2.6, with version 1.3.1 of this package:** the store works, but the minicart shows the text
  "Free gift — no charge" in red, as if it were an error. Version 1.3.2 of this package cures that.
- **Only this package:** version 1.3.2 does not go with a core module before 1.2.6. If you name only this
  package in `composer update`, Composer leaves it at the version you have. The command above updates both.

---

## Components

The templates are in `view/frontend/templates/`, and the two layout files that place them in `view/frontend/layout/`.

### Gift Popup (`freeGiftChooser`)

**Template:** `view/frontend/templates/cart/gift-popup.phtml` (cart page; view model `BlueFairy\FreeGift\ViewModel\Cart\GiftPopup`)

For a rule that applies to the cart and whose gifts the shopper chooses: *Customer Selects Gift*, or *Auto-Add Gift* with
BOGO when the rule leaves a choice. The button also shows, without a reload, when a change on the
cart page makes the cart earn the gift, and it goes when the cart no longer does:

- **The button is there only when there is something to choose.** The server leaves it out when the shopper has as many gifts as the rule's *Gift Quantity* allows (with BOGO, that many for each qualifying product), and when the shopper cannot take any of its gifts, for example because they are sold out.
- **Asks for the gifts when the shopper opens it** (`openDialog()` -> `loadGifts()`, a POST to `bluefairy_freegift/cart/giftpopup`), and not before. It keeps them until the cart changes or the store refuses a gift; then it asks again at the next opening.
- **Never opens by itself.** The dialog is not on the page until the shopper opens it.
- **Says how many gifts are left, with BOGO.** Under the heading: "You can choose 3 more free gifts." A screen reader reads it with the name of the dialog. The number comes from the server. A theme's own copy of an older template works without this line.
- **Shows each gift's** image, name (its SKU when it has no name) and description. Long names wrap.
- **Configurable gifts**: one select per option. A value that cannot be bought with the choices before it is marked "(not available)" and cannot be chosen.
- **Adds by POST** (`addGift()`, to `bluefairy_freegift/cart/giftadd`) with the gift's SKU and chosen options, and the form key the view model renders into the component.
- **After an add** the browser loads the cart page, as Hyvä does when a shopper removes an item. The gift, the totals and everything that your theme or another extension shows there are then right, and the page shows the message of the store: that the gift was added, or how many were.
- **When a gift is not added**, the dialog stays open and says why, in the words of the store. When the gifts cannot be loaded it says that, with a button *Try again*. When the offer no longer applies to the cart it says so, without that button. "No gifts available right now." is shown only when the store answers that there are none.
- **Two rules on one page** do not disturb each other: an answer for one popup never closes or changes the other.
- **Accessibility**: focus is kept inside the open dialog and returned to the button when it closes. After an add it is on the heading of the cart page. An option without a choice is named at its field, and gets the focus. The message at the top names the options that are missing, and goes as they are chosen. When the store refuses a gift, the popup scrolls to the reason. Messages are read out by a screen reader. Each gift is a group with the name of its product.

Styling: a fixed overlay `bg-black/50` behind a white, rounded, `shadow-2xl` card (`max-w-lg`); success and error messages in green / red panels; disabled buttons at half opacity.

### Progress Bar (`freeGiftProgressBar`)

**Template:** `view/frontend/templates/cart/progress-bar.phtml` (cart page; view model `BlueFairy\FreeGift\ViewModel\Cart\ProgressBar`)

How close the cart is to each applicable rule's threshold.

- **Comes with the cart.** The server draws the bars in the HTML of the page, and in the new cart that Hyvä puts in the page after a change. The bar is there before any script runs, and nothing moves when the component takes over.
- **Updates on `private-content-loaded`**, the event with which Hyvä hands out the customer sections (section
  `bluefairy_freegift_bars`). Section data that was made before the page is left out: the browser may have kept it from an earlier page, with an old amount.
- **No request of its own**, and no timer.
- **Accessibility**: a change of the message is read out by a screen reader, once. The message a page starts with is not. Each bar has a name of its own that says which offer it is, for example "Free gift when you spend $50.00". Its width does not move for a shopper whose system asks for less motion. When a bar goes, its message goes from the hidden text for screen readers too. In a contrast theme of Windows the bar has an edge and its filled part can be seen, and the popup has an edge.
- **Message**: the rule's progress-bar message with the remaining amount. When the threshold is met it says what became of the gift: it is in the cart, it can be chosen, or the cart cannot have it. The README of the core module lists the texts under *Cart Progress Bar*.

Styling: a grey track (`bg-gray-200`) with a **blue** fill (`bg-blue-600`) that turns **green** (`bg-green-600`) when the gift is in the cart or ready to be chosen; the panel is grey, and turns green with the fill. When new section data changes a bar that is on the page, its width moves there (`transition-all duration-500 motion-reduce:transition-none`). A bar that comes with a new cart has its new width at once.

### Countdown Timer (`freeGiftTimeLeft`)

**Template:** `view/frontend/templates/widget/countdown.phtml` (block `BlueFairy\FreeGift\Block\Widget\Countdown`; on the cart page, and wherever you place
the widget *Free Gift Countdown Timer*)

- **Server-rendered end** — the block renders the end timestamp into the component: the end (23:59:59) of the rule's Countdown End Date when it is set, otherwise of its To Date, in the store's time zone (`Model/Timer/CountdownProvider`; see the core README's *Countdown End Date* row). A widget can have an end date of its own in place of a rule's. A page with the timer carries the countdown cache tag, so a rule change purges it from the full-page cache (core README, *Full-Page Cache*).
- **Shows days, hours and minutes in words**, for example "2 days 7 hours 59 minutes", and "less than 1 minute" at the last. The text changes once a minute (`setTimeout`), and when the shopper comes back to the page; plain JavaScript, no library. The time is worked out with the clock of the shopper's computer.
- **At the end** it stops and shows *"Promotion has ended"* in red in the place of the time.
- **Accessibility**: the time (`role="timer"`) has the heading of the countdown as its name, so two countdowns on a page can be told apart. Without a heading the name is "Free gift countdown". It is not read out at each change. The end is read out once (`role="status"`).
- **A widget linked to a rule** shows only while that rule is active, in date, and for the shopper's store view and customer group.

Styling: a yellow panel (`bg-yellow-50`, `border-yellow-300`), the time in bold.

### Product Badge

**Template:** `view/frontend/templates/product/gift-label.phtml`, set on the core module's
`bluefairy.freegift.product.label` block by `hyva_catalog_product_view.xml`. The badge is on the page of the gift product, and
nowhere else. It follows the same rules as the core badge (README of `BlueFairy_FreeGift`, "Product Badges" - active,
in-date rules that list the product as a gift). Each badge is in an inline flex wrapper. A text badge has a light green box (`bg-green-50`, `border-green-200`,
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

- one you set for the block in layout XML, or in the widget code (`template="..."`), unless it is the Luma countdown itself. If you name this
  package's own countdown template there, a store view with a Luma theme shows no countdown in that place. Name none, and each theme
  shows its own;
- your theme's own copy of the Luma countdown,
  `app/design/frontend/YourVendor/YourTheme/BlueFairy_FreeGift/templates/widget/countdown.phtml`. It does not run
  in a Hyvä theme: from version 1.2.6 on it needs Luma's scripts, and an older one is stopped by Hyvä's strict Content Security Policy. Copy this package's template instead, to
  `app/design/frontend/YourVendor/YourTheme/BlueFairy_FreeGiftHyva/templates/widget/countdown.phtml`.

For developers: the plugin `Plugin/Block/Widget/HyvaCountdownTemplate`, declared in `etc/frontend/di.xml`, replaces the
countdown block's default template when Hyvä says that the current theme is a Hyvä one.

---

## Customization

### Tailwind CSS Classes

All components use Tailwind CSS classes. You can customize colors, spacing, and typography by overriding template files: copy a component template to your custom theme and modify the Tailwind class names.

Example: change the progress bar's fill from blue to indigo:
- Locate `hasGift(this.bar) ? 'bg-green-600' : 'bg-blue-600'` in `cart/components.phtml`, and `$hasGift ? 'bg-green-600' : 'bg-blue-600'` in `cart/progress-bar.phtml`.
- In both, replace `bg-blue-600` with `bg-indigo-600` and build your theme's stylesheet again (steps 4 and 5 of the installation), because the class can be new to it.

### Alpine.js Component Extension

The HTML and the scripts are in different templates. Hyvä replaces the cart's HTML after a cart change, and with a
strict Content Security Policy a script in the new HTML does not run. So the cart page has the scripts at its end,
outside that part, while *Enable Free Gift* is Yes:

| Component | HTML | Script |
|---|---|---|
| `freeGiftChooser` | `cart/gift-popup.phtml` | `cart/components.phtml` |
| `freeGiftProgressBar` | `cart/progress-bar.phtml` | `cart/components.phtml` |
| `freeGiftTimeLeft` | `widget/countdown.phtml` | `widget/countdown-component.phtml` |

A theme's own copy of an HTML template from before version 1.3.2 still has its script in it, and that script is the one
used when the cart page loads with it. When the HTML first appears after a cart change, only the scripts in the table are
there.

**A copy from version 1.3.0 or 1.3.1 keeps working**, also after a cart change. Its HTML names the components `freeGiftPopup` and
`freeGiftCountdown`, and the two script templates have components with these names that fit that HTML. The popup opens, adds a gift
and closes, and the countdown runs. It does not get the corrections of version 1.3.2: the old popup still offers sizes and colours
that cannot be bought (the store refuses them and the popup says why), and the old countdown still shows seconds. After a cart
change under a strict Content Security Policy, changes you made to the script in your copy have no effect.

To get the corrections, make a new copy of the HTML template from this version, put your changes to the HTML in it, and
move your changes to the script to a copy of the script template.

To extend or customize the Alpine.js behavior:

1. **Create a custom template** in your theme: `app/design/frontend/YourVendor/YourTheme/BlueFairy_FreeGiftHyva/templates/cart/components.phtml`.
2. **Modify the component logic** — add custom event handlers, validation, or API calls.
3. **Ensure form security** — post a form key with every POST, and take it from `hyva.getFormKey()` when you send the request, as this template does. The key that the page was made with can be out of date on the first page after a login.

---

## Troubleshooting

None of these steps takes a live store off the air. Do not delete files in `pub/static` by hand: in production mode the
store then has no styles and scripts until somebody deploys them again, and the templates are not in there.

### The Luma versions show, or nothing shows

1. Check that both modules are enabled: `php bin/magento module:status BlueFairy_FreeGift BlueFairy_FreeGiftHyva`.
2. Check that the store view has a Hyvä theme: **Content → Design → Configuration**. Everything in this package is for Hyvä themes only.
3. Check that *Enable Free Gift* is Yes for the store view.
4. Look in your theme for copies of Free Gift templates of your own (see *Template Override*).
5. Flush the cache: `php bin/magento cache:flush`.

### The popup, the bar or the countdown has no style

The classes of this package are not in your theme's stylesheet yet. Do steps 4 and 5 of the installation again.

### The gift button does not appear

1. The button is only for a rule with the Scenario *Customer Selects Gift*. An *Auto-Add Gift* rule adds its gift by itself.
2. The rule must apply to the cart as it is now, and there must be a gift to choose: not when the shopper has as many gifts as the rule allows, and not when none of its gifts can be taken, for example because they are sold out.
3. If the button is there and does nothing, load the page again. This happens when *Enable Free Gift* was switched to Yes while the cart was open.
4. If it still does nothing, open the browser's console (F12). An error such as "freeGiftChooser is not defined" says that the page has no script for it: look for a copy of `cart/components.phtml` in your theme.

### The progress bar does not appear, or shows an old amount

1. Check that *Show Progress Bar* is Yes in the rule. Both scenarios can have a bar.
2. The rule needs a subtotal to count towards: the *Cart Subtotal Threshold*, or a subtotal in its conditions; with both, it counts towards the higher.
3. If the shopper deleted the gift of an *Auto-Add Gift* rule, its bar is not shown while the threshold is met.
4. After a cart change Hyvä puts a new cart in the page, with its bar, or hands out the section `bluefairy_freegift_bars` with its `private-content-loaded` event. Check in the browser's developer tools that the section is in the answer to `customer/section/load`, and that the console has no error.

### The countdown does not appear

1. Check that *Show Countdown Timer* is Yes in the rule.
2. The rule needs a *Countdown End Date* or a *To Date* that has not passed. If both are set, the *Countdown End Date* counts.
3. The rule must be active today, for this store view and for the shopper's customer group. This is also true for a widget with a *Gift Rule ID*.
4. A widget that names this package's template shows nothing in a store view with a Luma theme (see *Template Override*).
5. For developers: `view/frontend/layout/hyva_checkout_cart_index.xml` places the block `bluefairy.freegift.hyva.countdown` in the container `checkout.cart.form.before`. A theme that removes this container has no countdown, bar or button.

---

## Support

support@bluefairydevelopment.com
