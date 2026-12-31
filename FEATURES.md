# BlueFairy_FreeGiftHyva Features

Alpine.js and Tailwind CSS components for storefronts on the Hyvä Theme (not Hyvä Checkout), with a popup to choose a free gift, a progress bar, a countdown and a product badge.

---

## Alpine.js Gift Popup

![Alpine.js Gift Popup](docs/images/hyva-gift-popup.png)

When the cart earns the gift of a "Customer Selects Gift" rule, or of an "Auto-Add Gift" rule with BOGO that leaves a choice, the cart page shows a button. It opens a popup with the gifts of the rule, configurable products included.

**Features:**

- **Modal overlay** — semi-transparent dark background with centered white modal card.
- **Product images and details** — displays each gift's image, name and description (no price: every gift is free).
- **Configurable product support** — if a gift is configurable (e.g., apparel with size/color options), dropdown selectors appear for each required attribute. Sizes and colours that cannot be bought are marked and cannot be chosen. When a choice is missing, the popup names it at its field.
- **Opens only when the shopper asks** — the popup never opens by itself, and it asks for its gifts when it is opened. When they cannot be loaded, it says so and offers *Try again*.
- **Add to Cart button** — customer clicks to confirm their gift selection; the gift is added to the cart via POST with a CSRF security token.
- **A button only when there is something to choose** — it is not shown once the cart holds the rule's Gift Quantity of gift lines (with BOGO, Gift Quantity gifts for each qualifying product), nor when none of the rule's gifts can be taken, for example because they are sold out.
- **How many gifts are left** — the popup of a BOGO rule says how many can still be chosen, for example "You can choose 3 more free gifts."
- **After an add** — the browser loads the cart page, so the gift is in the cart and the totals are right. When a gift is not added, the popup stays open and says why.
- **Keyboard and screen reader** — focus stays in the open popup and goes back to the button when it closes, messages are read out, and each gift is a group with the name of its product.
- **Tailwind styling** — rounded corners, a shadow, and a visible focus.

---

## Alpine.js Progress Bar

![Alpine.js Progress Bar](docs/images/hyva-progress-bar.png)

Progress bar component that shows how much more the customer needs to spend to qualify for a free gift promotion.

**Features:**

- **Width** — shows the share of the threshold the cart has reached. When the amount changes in a bar that is on the page, its width moves there, but not when the customer's system asks for less motion. A bar that comes with a new cart has its new width at once.
- **Remaining amount message** — displays templated text (e.g., "Spend $50 more to qualify") with the calculated remaining balance.
- **Qualification state** — the fill is blue while the cart is short of the threshold and turns green once the gift is in the cart or ready to be chosen. When the cart cannot have the gift, for example because it is sold out, the bar says so and stays blue.
- **Right from the first moment** — the server draws the bar with the cart page, and Hyvä brings a new bar, or its new data, after a cart change. No polling, no timer and no request of its own.
- **Screen reader** — a changed message is read out once, and each bar has a name that says which offer it is.
- **Tailwind styling** — custom background, progress fill, and text colors using Tailwind utilities.

---

## Alpine.js Countdown Timer

![Alpine.js Countdown Timer](docs/images/hyva-countdown-timer.png)

Client-side countdown timer that displays the remaining time until a free gift promotion expires.

**Features:**

- **Live countdown** — shows the days, hours and minutes left in words, and changes once a minute.
- **Server-rendered end** — the promotion's end is rendered into the page by the block as a Unix timestamp: the end of the rule's Countdown End Date (else its To Date), 23:59:59 in the store's time zone. The browser counts down to that instant, so the end is the same moment for every shopper, whatever their own time zone. The time left is worked out with the clock of the shopper's computer.
- **Pure JavaScript implementation** — no external countdown libraries.
- **Automatic cleanup** — the timer stops when the promotion ends.
- **Expiration messaging** — after the promotion ends, displays "Promotion has ended" in red.
- **Screen readers** — the time has the name of its heading and is not read out at each change; the end is announced once.
- **Tailwind styling** — a yellow panel, and the time in bold.
- **Widget** — the countdown can also be placed on any page with the widget *Free Gift Countdown Timer*.

---

## Product Badge

A product that a rule gives as a gift has a badge on its own product page: the rule's badge image, or its text in a light green box.

---

## Minicart

A gift line in the minicart says "Free gift — no charge" among its details.

---

## Screenshot Index

All screenshots referenced in this document, with the browser or server route needed to capture each one.

| Screenshot | Description | Route to Capture |
|------------|-------------|-----------------|
| `docs/images/hyva-gift-popup.png` | Alpine.js modal popup for customer-select gift rules, Tailwind-styled with product options and configurable attribute selectors | `https://<your-store>/checkout/cart` (press the button that shows once the cart earns the gift of a "Customer Selects Gift" rule) |
| `docs/images/hyva-progress-bar.png` | Alpine.js progress bar, showing the remaining amount needed to qualify | `https://<your-store>/checkout/cart` |
| `docs/images/hyva-countdown-timer.png` | Alpine.js countdown timer counting down to promotion end date, in days, hours and minutes | `https://<your-store>/checkout/cart` (requires active rule with countdown enabled) |

