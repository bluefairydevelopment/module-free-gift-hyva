# BlueFairy_FreeGiftHyva Features

Alpine.js and Tailwind CSS components for storefronts on the Hyvä Theme (not Hyvä Checkout), bringing reactive free gift selection, progress tracking, and countdown timers to modern storefronts.

---

## Alpine.js Gift Popup

![Alpine.js Gift Popup](docs/images/hyva-gift-popup.png)

The gift selection popup appears when a "Customer Selects Gift" rule qualifies on the shopping cart. The component displays eligible gift products in a Tailwind-styled modal with support for configurable products.

**Features:**

- **Modal overlay** — semi-transparent dark background with centered white modal card.
- **Product images and details** — displays each gift's image, name and description (no price: every gift is free).
- **Configurable product support** — if a gift is configurable (e.g., apparel with size/color options), dropdown selectors appear for each required attribute. Sizes and colours that cannot be bought are marked and cannot be chosen. When a choice is missing, the popup names it at its field.
- **Opens only when the shopper asks** — the popup never opens by itself; it asks for its gifts the first time it is opened. When they cannot be loaded, it says so and offers *Try again*.
- **Add to Cart button** — customer clicks to confirm their gift selection; the gift is added to the cart via POST with a CSRF security token.
- **A button only when there is something to choose** — it is not shown once the cart holds the rule's Gift Quantity of gift lines, nor when none of the rule's gifts can be offered.
- **After an add** — the browser loads the cart page, so the gift is in the cart and the totals are right. When a gift is not added, the popup stays open and says why.
- **Keyboard and screen reader** — focus stays in the open popup and goes back to the button when it closes, and messages are read out.
- **Tailwind styling** — rounded corners, shadow depth, accessible focus states.

---

## Alpine.js Progress Bar

![Alpine.js Progress Bar](docs/images/hyva-progress-bar.png)

Progress bar component that shows how much more the customer needs to spend to qualify for a free gift promotion.

**Features:**

- **Animated width transition** — as the customer adds items, the progress bar width animates smoothly using CSS transitions. It does not move when the customer's system asks for less motion.
- **Remaining amount message** — displays templated text (e.g., "Spend $50 more to qualify") with the calculated remaining balance.
- **Qualification state** — the fill is blue while the cart is short of the threshold and turns green once the gift is in the cart or ready to be chosen. When the cart cannot have the gift, for example because it is sold out, the bar says so and stays blue.
- **Right from the first moment** — the server draws the bar with the cart page, and Hyvä brings a new one after every cart change. No polling, no timer and no request of its own.
- **Screen reader** — a changed message is read out once, and each bar has a name that says which offer it is.
- **Tailwind styling** — custom background, progress fill, and text colors using Tailwind utilities.

---

## Alpine.js Countdown Timer

![Alpine.js Countdown Timer](docs/images/hyva-countdown-timer.png)

Client-side countdown timer that displays the remaining time until a free gift promotion expires.

**Features:**

- **Live countdown** — updates every second to show days, hours, minutes and seconds remaining.
- **Server-rendered end** — the promotion's end is rendered into the page by the block as a Unix timestamp: the end of the rule's Countdown End Date (else its To Date), 23:59:59 in the store's time zone. The browser counts down to that instant, so every shopper sees the same end whatever their own time zone.
- **Pure JavaScript implementation** — no external countdown libraries.
- **Automatic cleanup** — the countdown interval is cleared when the timer expires.
- **Expiration messaging** — after the promotion ends, displays "Promotion has ended" in red.
- **Flex layout** — days, hours, minutes and seconds side by side, each with its d / h / m / s label.
- **Tailwind styling** — custom colors, bold numerals for readability, and visual hierarchy.

---

## Screenshot Index

All screenshots referenced in this document, with the browser or server route needed to capture each one.

| Screenshot | Description | Route to Capture |
|------------|-------------|-----------------|
| `docs/images/hyva-gift-popup.png` | Alpine.js modal popup for customer-select gift rules, Tailwind-styled with product options and configurable attribute selectors | `https://<your-store>/checkout/cart` (triggered when customer_select rule is eligible) |
| `docs/images/hyva-progress-bar.png` | Alpine.js progress bar with smooth CSS transition animation, showing remaining amount needed to qualify | `https://<your-store>/checkout/cart` |
| `docs/images/hyva-countdown-timer.png` | Alpine.js countdown timer counting down to promotion end date, displayed as Days:Hours:Minutes:Seconds | `https://<your-store>/checkout/cart` (requires active rule with countdown enabled) |

