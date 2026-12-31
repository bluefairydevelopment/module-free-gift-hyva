# Changelog — BlueFairy_FreeGiftHyva

## 1.3.2 — 2026-12-30

### Added

- **The popup of a BOGO rule says how many gifts can still be chosen,** for example "You can choose 3 more free gifts." In version
  1.2.6 of the core module, *Gift Quantity* is the number of free gifts for each product bought, and the shopper chooses any mix.
  An *Auto-Add Gift* rule with BOGO can have the popup too, when it leaves a choice. A theme's own copy of the popup template
  works as before, without this line.

### Fixed

- **The gift popup works on the first page after a login.** Magento leads a shopper who signs in from the cart back to the cart. The
  popup there said "Your session has expired. Please reload the page and try again." and showed no gifts, until the page was
  loaded again. It now
  sends the form key that is valid when the shopper opens the popup or adds a gift.
- **The gift button shows as soon as the cart earns a gift.** Hyvä updates the cart without
  loading the page again. When a shopper raised a quantity on the cart page and so reached a
  *Customer Selects Gift* rule, the button "Choose your free gift" stayed hidden until the page was
  reloaded, in stores with Hyvä's strict Content Security Policy (the `Hyva/default-csp` theme). It
  now shows at once, opens and adds the gift.
- **The progress bar stays after an add and shows no old amount.** After a gift was added, or a quantity changed, the bar
  was gone for a moment. After a page load it could show the amount from before the last change. Now the server draws
  the bar with the cart, and the page does not move when its script starts.
- **The progress bar says what is true about the gift.** With the threshold met it said that the gift was added, or that it
  could be chosen, also when the gift was sold out or not possible for the cart. It now looks at the gifts in the cart. When
  the cart cannot have the gift, the bar says that and is not green. Where the shopper may choose more than one gift, it stays
  green after the first and says that another one can be chosen.
- **Each progress bar has a name of its own for a screen reader**, and its width does not move for a shopper whose system asks
  for less motion.
- **After an add the gift is in the cart and the totals are right.** The browser now loads the cart page, as Hyvä does when a
  shopper removes an item. The page did not always renew itself before. The popup says
  "added" only when a gift was added, and how many when it was not all of them.
- **The popup says why a gift is not added**, in the words of the store. It gave one general text for most reasons. A shopper
  who has all gifts of the offer reads "You already have all the free gifts of this offer."
- **The popup says when the gifts could not be loaded, and has a button *Try again*.** It said that there were no gifts.
- **Sizes and colours that cannot be bought can no longer be chosen in the popup.** They are marked "(not available)".
- **The button is shown only when the shopper can take a gift.** It was there for a rule whose gifts could not be offered,
  and opened an empty popup, or one with sold-out gifts only.
- **With two popups on one cart page, one no longer closes or changes the other.**
- **The popup no longer covers the cart when you switch *Enable Free Gift* to Yes.** In a theme without the strict
  Content Security Policy, a shopper who had the cart open at that moment and then changed it got the open popup over
  the cart and could not close it.
- **The popup and the progress bar are easier to use with a keyboard or a screen reader.** Closing the popup puts the focus back on
  the button, and after an add it is on the heading of the cart page. The Close button shows its focus and has a darker
  icon. A missing option is named at its field. Messages of the popup and changes of the bar are read out.
- **The reason why a gift is refused can be seen in a long popup.** It is at the top, and the popup now scrolls to it.
- **After a refused gift the popup asks the store again when it is opened the next time.** It showed the same gifts until the
  cart changed, also when their offer was over.
- **A missing option is named in sight in a theme's own copy of the popup from version 1.3.1.** The message is at the top, and
  the popup now scrolls to it.
- **A screen reader can tell the gifts of the popup apart, and the countdowns of a page.** Each gift is a group with the name of
  its product, and a countdown has the name of its heading. The message at the top of the popup now names only the options that
  are still missing, and it goes when all are chosen. When a progress bar goes, its last message goes too.
- **The popup and the progress bar have edges in a contrast theme of Windows.** Without them the popup had no border, and
  nobody could see how full the bar was.
- **Long gift names are no longer cut off.** They wrap, also on a narrow screen.
- **A countdown that starts while the shopper has the cart open runs.** If you switched on a rule
  with a countdown at that moment, the shopper's next change to the cart showed an empty countdown
  until the page was reloaded, with every Hyvä theme.
- **The countdown shows days, hours and minutes, in words, and changes once a minute.** "2 days 7 hours 59 minutes" has taken the
  place of numbers with the letters d, h, m and s and seconds that moved all the time. The time is right at once when a
  shopper comes back to the page. A screen reader has a name for the countdown and announces its end once.
- **A Countdown widget with a Gift Rule ID shows only while that rule is on**: active, in date, and for the store view and
  customer group of the shopper. This comes with version 1.2.6 of the core module.
- **The minicart says that a gift is free.** A gift line in the minicart has the
  text "Free gift — no charge" among its details, as it has in the cart. The package now names Magento's Checkout module as a requirement.
- **The product badge looks like a badge.** It is on the product page only: the README also spoke of a badge on the cart page,
  which never existed. A text badge was plain text. It now has a light green box with a border. A badge
  image is shown as before.
- **The countdown leaves nothing behind when the cart is updated.** Each update used to leave a
  listener on the page.
- **A Countdown widget you place yourself runs on Hyvä.** The widget *Free Gift Countdown Timer*, in a CMS
  page or under **Content → Elements → Widgets**, showed the Luma countdown in a Hyvä store. With Hyvä's strict Content
  Security Policy it stood still at zero. It now shows the Hyvä countdown and runs. You do not have to
  change your widgets. A store view with a Luma theme keeps the Luma countdown, and a template you chose
  yourself stays: the README says which under *Template Override*. That section was wrong before. All of this is
  also true with *Minify Html* at Yes.
- **The Hyvä countdown template no longer stops a page of a Luma theme.** If you named that template yourself in a widget, on
  a page that a store view with a Luma theme shows too, the page stopped with an error there. The countdown is now left out of
  that page. Do not name a template in the widget, and each theme shows its own countdown.
- **The styles are there in a theme built with Tailwind 3.** Hyvä's default theme uses Tailwind 3 up to version
  1.3 and Tailwind 4 from version 1.4. In a theme with Tailwind 3 the progress bar had no height, the countdown had no
  yellow box, and the gift popup had no dark background behind it and no limit to its width. Building the theme's
  stylesheet again did not help. Now it does. Themes with Tailwind 4 look as before.

### Changed

- **This version needs version 1.2.6 of the core module.** Update both together: the README has the command under *Updating*.
  The popup asks the core for things that earlier versions do not have. Version 1.3.1 of this package works with version 1.2.6 of
  the core module, but the minicart then shows "Free gift — no charge" in red.

After the update, run steps 3, 4 and 5 of the installation in the README. Step 4 builds your theme's stylesheet again. It
is needed with Tailwind 3 and with Tailwind 4, because the popup, the bar, the countdown and the product badge have new styles. If your theme has its own copy of
`cart/gift-popup.phtml`, `cart/progress-bar.phtml`, `widget/countdown.phtml` or `product/gift-label.phtml` of this extension, it
works as before, without these corrections. This holds for copies from version 1.3.0 and 1.3.1, also when the popup or the countdown
first shows after a change of the cart. The README says under *Alpine.js Component Extension* where the scripts are now, and why to
make a new copy.

### Documentation

- **The troubleshooting steps no longer delete the files in `pub/static`.** In production mode the store had no styles after that
  until somebody deployed them again, and it cured nothing: the templates are not there. Compiling again is no longer
  a troubleshooting step either.
- The installation steps put a live store in maintenance mode, because `setup:upgrade` deletes its styles until they are deployed
  again. They say that the commands are run as the owner of Magento's files, never as root.
- The requirements name version 3 of Alpine.js. A theme that still uses version 2 cannot run the popup, the bar or the countdown.
- The README has a new section *Updating*, and says where to get support.
- The description of the package in Composer says what the package does, and that it needs the paid extension.
- A bar that does not appear has steps of its own. They said to set the rule to "Customer Selects Gift", which a bar does not need.
- The README and FEATURES say when the width of the bar moves. They said that it moves with every change.
- The installation steps say first that the core module is a paid extension and where to get it, and they enable it
  together with this package. Enabling this package alone is refused by Magento while the core is not enabled.
- The installation steps now include rebuilding the theme stylesheet, which they left out, and
  deploying static content after it. In production
  mode a store that deploys first keeps serving the old stylesheet.
- The installation steps name the Composer versions our private repository accepts: 2.2 and 2.11.
- The PDF guide is built again. Its three pictures are new: the countdown in days, hours and minutes, and the popup with its *Close* icon and with no
  grey button. The table of pictures says that the popup opens with a button.

### Development only

- Lines in the layout of the cart page for a product badge, and an empty `etc/di.xml`, are gone. Neither did anything.
- A test draws the templates as a theme without Hyvä does. Others check that the layout changes only blocks that the core module
  has on that page, that the popup has no text that nothing uses, and that no command of the README takes the styles off a live store.
- A test draws the product badge with a text and with an image.
- Tests run the popup, the progress bar and the countdown of version 1.3.1 with the scripts of this version, as in a theme that has
  its own copies.
- Tests check that the cart page has the three scripts outside the part Hyvä replaces, that they are there
  when no rule is met, that nothing is printed with *Enable Free Gift* at No, and that two countdowns on a page
  register their script once.
- Tests run the scripts of the popup and the bar with every kind of answer the store can give, and draw both templates.
- A test checks that each request of the popup has the form key of that moment.
- Tests check which template a countdown gets: in a Hyvä theme, in a Luma theme, with a template of its own, and with
  a theme's copy of the default one. They do the same with the paths Magento has when *Minify Html* is Yes.
- A test compares the fields of the progress bar with those the core module sends, as it did for the popup, whatever the
  layout of the code is, and also when the core module writes a field on a line of its own.
- A test keeps the class lists for Tailwind 3 and Tailwind 4 equal. For this version we also built Hyvä's default themes 1.3.24
  (Tailwind 3) and 1.5.2 (Tailwind 4) and looked for every class of the templates in the stylesheets.
- One test read this package's requirements from a folder with its old name, and failed in every other
  checkout. It reads the package's own file now.
- **A release whose code is exactly what already passed on the test server is accepted without a
  second run.** The release check on version tags accepts a documentation-only release counted from
  a commit that passed on the test server. It now also accepts the case where nothing the merchant receives changed at all
  since that commit, for example when the release is tagged on that very commit. The hook still
  confirms both named test-server results, and now also that the tagged package contains files, so
  an unreadable or missing package can never pass as "unchanged". None of this ships with the
  extension.

## 1.3.1 — 2026-12-10

### Changed
- **PHP 8.3 is supported.** The package now declares `~8.3.0 || ~8.4.0 || ~8.5.0`, in step with
  `BlueFairy_FreeGift`. Nothing in the templates or the observer needed PHP 8.4. Which PHP a store
  can use is set by Magento: 8.3 and 8.4 on 2.4.8 and 2.4.9, and 8.5 on 2.4.9 only.

### Documentation
- **Every shipped screenshot is listed with its SHA-256 in `docs/images/REVIEWED.md`.**
- **The PDF guide describes 1.3.1.** Its cover now reads v1.3.1 and lists PHP 8.3, 8.4 and 8.5.

### Tests
- **The supported PHP and Magento versions are checked against the ones tested.** A test reads the
  package's `composer.json` and fails if its PHP or `magento/framework` constraint admits a version
  that was not tested, or leaves out one that was. Nothing in the installed module changes.
- **A release can no longer be tagged without a passing test-server run.** The repository's
  pre-push hook now refuses a version tag unless a recorded test-server verdict names the exact tree
  being tagged and shows Magento Open Source and Adobe Commerce both passing. Branch pushes must
  still carry a changelog entry. The hook's own tests cover a tag push with and without a valid
  verdict and a branch push with and without a changelog entry. A tag pushed under another name
  (for example `HEAD:refs/tags/v1.3.1`) is checked like any other tag. Any failing line in the
  recorded result refuses the tag, even beside a passing line for the same installs. A passing line may carry the test server's
  count of allowed skips; the package tests check that the hook still requires both results. A documentation-only release is accepted after the hook
  confirms for itself that only documentation changed, counted either from the previous release
  or from a later commit that already passed on the test server; from such a commit only the
  files in the package a merchant receives count, a change to which files ship is never
  documentation, and the hook reads the two named test-server results itself. A new branch made only of commits already
  on the server needs no changelog entry. The hook and its tests are
  development files only; nothing in the
  installed module changes, and none of them is in the package a merchant receives.
- **The Tailwind `@source` test now checks every template, at any depth.** Its template floor
  rises from 3 to the 4 templates the package ships (cart x2, product, widget), so losing one is a
  failure rather than a smaller pass. It also checks that its one-level search finds every
  `.phtml` the package ships, so a template added in a subdirectory cannot sit outside the check.
  Its comment-stripping control now covers both comment openers (`/*` and `/**`) and a `@source`
  line commented out with a plain `/* */`. Nothing in the installed module changes.
- **This package had no way to run its own tests.** In the monorepo the phpunit, phpcs and phpstan
  configurations and the test bootstrap all lived at the repository root and covered every package.
  Extracting this one took its eight test files and left all four behind, so `phpunit -c
  phpunit.xml.dist` answered "Could not read XML from file" and phpcs answered `the
  "phpcs.xml.dist" coding standard is not installed`. It now carries its own `Test/bootstrap.php`,
  `phpunit.xml.dist`, `phpcs.xml.dist` and `phpstan.neon.dist`, all four `export-ignore`d so a
  merchant receives none of them.
- The bootstrap prepends this package's own PSR-4 mapping after Magento's, so the suite exercises
  this tree rather than whatever copy sits in a Magento install's `vendor/bluefairy/`. It refuses
  outright when `MAGENTO_ROOT` is unset, rather than falling back to a guess.
- phpstan analyses at **PHP 8.3**, the lower bound of this package's own composer constraint, so a
  construct that only works on 8.4 is reported here instead of at parse time on a customer's
  server.
- phpcs reads `.phtml` as well as `.php`, which matters more here than the name suggests: almost
  all of this package is templates, and the components inside them are Alpine.js.

- **The cross-package assertions that left with this package are back, here.** When this package
  was inside the `module-free-gift` monorepo, the base suite checked this package's popup template,
  its FEATURES.md claims and its README against the core's code. Removing the directory took those
  with it. `TheTemplatesMatchTheCoreContractAndTheirOwnDocsTest` carries them, in two kinds:
  - **This package's own files**: the popup skips a rule at its limit and withdraws the trigger;
    FEATURES.md claims nothing the templates do not support (no breakpoint classes, no grid, no
    modal transition); the README names the Hyvä theme constraint composer.json requires.
  - **The contract with the core**: the popup consumes exactly the `gifts_taken` and
    `limit_reached` keys the core's `GiftPopup` view model and `GiftAdd` controller produce. The
    core keeps asserting that it SENDS them; this asserts this package READS them. Split that way,
    each repository is answerable for its own half, and a change to either side fails where it was
    made - which is stronger than one test reading both out of one tree.
- **No dev dependency was added.** `bluefairy/module-free-gift` is already a hard `require`, so the
  core is in the Magento root's `vendor/` wherever this package is installed. `require-dev` would
  break `composer install` in this public repository, because the core is not on public Packagist.
  When the core is missing the check **fails and says how to run the suite properly** - it does not
  skip, because a skip whose reason never expires is how a suite goes quiet.

## 1.3.0 — 2026-11-27

**This package is now free and open source under the MIT licence, and lives in its own public
repository**, `github.com/bluefairydevelopment/module-free-gift-hyva`, published on packagist.org.
It was a package inside the paid `module-free-gift` monorepo and declared `proprietary`.

No component, template or behaviour changes. What changes is how you get it and what you may do
with it:

- `composer require bluefairy/module-free-gift-hyva` now works with no repository configuration and
  no credentials, because the package is on public Packagist. The README's install step said the
  opposite - "distributed **exclusively through Private Packagist**", followed by the repository
  and `auth.json` credential steps - which stopped being true the moment this was published.
- The core module it extends, `bluefairy/module-free-gift` (`^1.2`), is still a paid extension and
  is installed from wherever you bought it. Adobe's Marketplace repository carries no
  `hyva-themes/*` packages, which is why a Hyvä companion cannot be listed there and is
  distributed this way instead.
- `LICENSE.txt` is the MIT licence. It was the paid end-user licence agreement, which defined the
  Software as the core module **and this package together**; that is no longer the arrangement.
- `docs/FreeGiftHyvaGuide.pdf` is regenerated from the corrected README. The guide that shipped
  with 1.2.2 carried the Private Packagist steps and the sentence "credentials email sent with your
  purchase", so publishing it unchanged would have contradicted the package it documents.
- `docs-build/build-guides.py` comes with the package, adapted for a repository that *is* one
  package rather than three, so the guide can be rebuilt here.

### Development

- The repository carries a Prettier config (`.prettierrc`), and its JavaScript, CSS and JSON files
  follow it. `.prettierrc` is export-ignored, so it is not in the package archive. No behaviour
  change. (Carried over from the monorepo's unreleased work, released here.)

## 1.2.2 — 2026-11-10

### Fixed
- **The countdown, the progress bar and the gift popup now work on a Hyvä store with a strict Content Security Policy** (the `Hyva/default-csp` theme). Before, the browser blocked their scripts there. They work as before on the plain `Hyva/default` theme.

### Changed
- **Requires `hyva-themes/magento2-theme-module` 1.3.11 or later** (was `^1.0`), the first release that supports strict Content Security Policy.

## 1.2.1 — 2026-10-15

Follows the base package, `BlueFairy_FreeGift` 1.2.1.

### Fixed
- **The gift popup's button no longer comes back after the shopper has taken the allowed gifts.** The Hyvä popup now withdraws its trigger once the rule's *Gift Quantity* of gifts is in the cart, straight after the last allowed add and on later page loads (it used to stay, and the next add was refused with "Gift limit reached for this rule."). After an add it takes the count of gifts from the store's answer to the add, so a pick that only enlarges a gift line the cart already holds does not hide the trigger early.

## 1.2.0 — 2026-10-14

Follows the base package, `BlueFairy_FreeGift` 1.2.0. Update both together.

### Changed

- **Requires the base `bluefairy/module-free-gift ^1.2`** (was `^1.0`). The README describes base behaviour that
  exists only from 1.2.0: the countdown ending at the end of its day in the store's time zone, its cache tag, the
  Countdown End Date taking precedence over the To Date, and the `GiftLabel` badge block. Composer now refuses to
  install this package on a base release that lacks them.
- **`magento/framework` is required directly, as `~103.0.8`.** It was only reached through the base package. The range
  admits Magento 2.4.8 and 2.4.9 and refuses a 103.1 framework and the next major.
- **Magento 2.4.8 support is declared.** The README's *Requirements* says "2.4.8 or 2.4.9".

### Fixed

- **Cached Hyvä product and category pages follow a gift rule.** The badge block this package re-templates
  (`bluefairy.freegift.product.label`) is now the base package's `Block/Product/GiftLabel`, whose cache tags include the
  rule's, so a rule change or a date passing no longer leaves a stale badge on a cached page. The template and the block
  name are unchanged. (Base package)
- **The countdown's end follows the base package's fix:** the rule's Countdown End Date when it is set, otherwise the
  end of its To Date (it was the other way round). (Base package)
- **The countdown ends at the end of its day in the store's time zone, and a cached page follows it.** The end the
  base block renders into this package's countdown is 23:59:59 of the rule's Countdown End Date (else To Date) in the
  store's time zone; it was 00:00 UTC of that day. A page with a countdown carries the countdown cache tag.
- **The README and FEATURES now describe the templates as they are.** This is a Hyvä **Theme** companion (it uses the
  Hyvä Theme cart handle `hyva_checkout_cart_index` and needs no Hyvä Checkout). The progress bar fills blue and turns
  green when met, updates on Hyvä's `private-content-loaded` with at most one fallback request, and is not debounced.
  The gift popup fetches its gifts when first opened, never opens by itself, and shows image, name and description (not
  price or SKU). The countdown shows seconds and ends with "Promotion has ended" in red. The countdown template is set
  in `etc/frontend/di.xml` through the block's `data` argument and applies to every frontend countdown while the module
  is enabled, Luma store views included. The troubleshooting steps name the real layout file, field names and events.
  The guide PDF is regenerated.

## 1.1.0 — 2026-09-19

### Added

- **Unit tests for this package, wired into the default suite.** The package shipped none and its test directory was not
  listed in `phpunit.xml.dist`. They check that every layout file is `hyva_`-prefixed (and that the removals which justify
  the rule still exist) and that the stylesheet's Tailwind `@source` line still scans this package's templates; without
  that line every utility class used only in these templates is absent from the compiled CSS, silently.

### Fixed

- **The progress bar re-fetched its state about every 2.5 seconds.** The bar is the rendering, so it cannot defer its fetch
  to a later moment, and Alpine discards a component's state each time Hyvä replaces the cart DOM. The template now reads
  bar state from Hyvä's `private-content-loaded` event, under the `bluefairy_freegift_bars` customer section that the base
  package publishes, and fetches nothing on a timer. One fetch survives on purpose: Hyvä serves a cached
  `mage-cache-storage` payload without going to the network as long as it holds `cart` and `customer`, so a shopper whose
  storage predates this section gets an event with no key of ours. That case fetches `barstate` once, behind a flag. An
  empty bar list is a real answer and does not trigger it.
- **The gift dialog had no focus trap and no scroll lock.** The dialog carried `x-trap.noscroll`, a directive belonging to
  Alpine's Focus plugin, which is not installed in the Hyvä theme. Alpine logged "You can't use [x-trap] without first
  installing the Focus plugin" 41 times per cart page and did nothing: keyboard focus escaped the dialog and the page
  scrolled behind it. Both behaviours are now implemented in the component itself, so merchants need not add an Alpine
  plugin to their theme build. `destroy()` releases the trap, because Hyvä rebuilds this component on every cart refresh
  and a teardown while open would otherwise leave the page scroll-locked.
- **The whole gift list was re-fetched every ~2.5 seconds for shoppers who never opened the popup.** The trigger button sat
  inside `x-if="gifts.length > 0"`, so the component had to load every gift just to decide whether to draw a button. The
  button no longer waits for the client to confirm that the rule is offered; the list is fetched on first open, and an
  empty result is shown as a message. (The cart reload cycle itself is Hyvä's own `checkCartShouldUpdate` and runs with
  this module disabled.)
- **Both layout files applied on every theme, including Luma.** `checkout_cart_index.xml` and `catalog_product_view.xml`
  carried no `hyva_` prefix, so Magento loaded them everywhere. They remove the base module's `progressbar`, `giftpopup`
  and `countdown` and replace them with Alpine.js templates, so a Luma shopper lost the working cart UI and was served
  Alpine markup with nothing to drive it. Renamed to `hyva_checkout_cart_index.xml` and `hyva_catalog_product_view.xml`.

## 1.0.2 — 2026-09-06

### Added

- Gift descriptions in the Hyv&auml; selection popup, shown as text.
- Hyv&auml; versions of the product label template and the cart countdown.

### Fixed

- The gift popup opens over the cart without obscuring it.
- The module registers itself with the Hyv&auml; Tailwind build, so the utility classes used
  in its templates are retained by the theme's CSS build.

### Changed

- Requirements: Magento 2.4.9, PHP 8.4 or 8.5, and a current Hyv&auml; theme release.

## 1.0.1 — 2026-08-11

### Fixed
- Add `declare(strict_types=1)` to all phtml templates

## 1.0.0 — 2026-08-11

### Added
- Alpine.js gift selection popup for Hyvä Checkout — appears when a customer-select rule qualifies
- Tailwind CSS styled modal with semi-transparent overlay and smooth animations
- Configurable product support in popup — dropdown selectors per required attribute; Add to Cart disabled until all options selected
- Single simple gift auto-open — popup opens automatically when only one eligible simple gift exists
- Cart refresh after gift is added without full page reload
- Progress bar Alpine.js component showing subtotal progress toward gift threshold
- Countdown timer Alpine.js component for time-limited gift promotions
