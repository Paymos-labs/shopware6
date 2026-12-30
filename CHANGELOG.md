# Changelog

All notable changes to the Paymos for Shopware 6 plugin are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and
this project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

The public release history also lives at [paymos.io/changelog](https://paymos.io/changelog).

## [Unreleased]

## [1.9.20] - 2026-12-30

- fix(cms-plugins): align php-sdk floor to ^1.14.2 and add standalone CI to all 11 Tier-1 CMS repos
- chore: rebuild canonical CMS package

## [1.9.19] - 2026-12-30

- fix(plugins,sdks): harden webhook env parity, retry storms, SSRF, redirects & release scripts (Waves 3-10)
- chore: bundle Paymos PHP SDK v1.14.2
- chore: rebuild canonical CMS package

## [1.9.18] - 2026-12-28

- security(plugins): enforce active-environment isolation and strict boolean is_test across 26 packages
- chore: bundle Paymos PHP SDK v1.14.1

## [1.9.17] - 2026-12-27

- chore: bundle Paymos PHP SDK v1.14.0

## [1.9.16] - 2026-12-26

- chore: bundle Paymos PHP SDK v1.13.4

### Fixed
- **Missing plugin name and description:** Spanish, Turkish and Simplified Chinese administrations now show the plugin name and description in their own language.

## [1.9.15] - 2026-12-16

- fix(plugins): sanitize raw exception messages in legacy CMS HTTP controllers and promote addons.ddev.com LIVE

## [1.9.14] - 2026-12-08

- fix(wave4b2): CMS pre-POST create durability, Drupal external refund backoff & uninstall invoice-history guards (BUG-1198)

## [1.9.13] - 2026-12-08

- chore: bundle Paymos PHP SDK v1.13.3
- chore: rebuild canonical CMS package

## [1.9.12] - 2026-11-30

- chore: rebuild canonical CMS package

## [1.9.11] - 2026-11-30

- fix(plugins): harden all 12 CMS plugins, SDKs, and WordPress live CI gate to 10/10
- chore: bundle Paymos PHP SDK v1.13.2
- chore: rebuild canonical CMS package

## [1.9.10] - 2026-11-29

- chore: bundle Paymos PHP SDK v1.13.1
- chore: rebuild canonical CMS package

## [1.9.9] - 2026-11-28

- fix(shopware6): send nested line items amount-only, re-read accepted refunds

### Fixed
- **Custom Products item missing from the checkout list (`ShopwareGateway`, `PaymosPaymentHandler`, `CheckoutProcessor`):** A product nested under a line item of another type (Custom Products puts it under `customized-products`) was dropped together with its container, so the buyer saw only the other items. Such an order now goes out amount-only, as any order whose items cannot all be listed.
- **Accepted refund stuck after a temporary read failure (`RefundIntentStore`):** When the server accepted the refund but the read right after it answered a temporary 401/403/404, the refund stayed in `refund_read_unavailable` for good. The store now keeps the unverified withdrawal id (`RefundCandidateStoreInterface`), so the next check reads it again and records the refund in Shopware.

## [1.9.8] - 2026-11-27

- chore: rebuild canonical CMS package

## [1.9.7] - 2026-11-26

- docs(plugins): add 6-language READMEs (EN/zh-CN/ru/es/de/tr) and YouTube walkthrough previews across all 25 Paymos-labs repos
- chore: bundle Paymos PHP SDK v1.13.0

## [1.9.6] - 2026-11-25

- chore: rebuild canonical CMS package

## [1.9.5] - 2026-11-25

- chore: bundle Paymos PHP SDK v1.13.0
- chore: rebuild canonical CMS package

## [1.9.4] - 2026-11-22

- fix(plugins,sdk,ci): fix PrestaShop/Shopware6/CMS locale & scalar bugs, Python webhook digits, atomic mirror pushes, token redaction, and release CI reliability (BUG-1434..1437, BUG-1461..1467, BUG-1478..1481)
- chore: rebuild canonical CMS package

## [1.9.3] - 2026-11-21

- chore: rebuild canonical CMS package

## [1.9.2] - 2026-11-20

- chore: rebuild canonical CMS package

## [1.9.1] - 2026-11-20

- refactor(checkout): remove product images from invoice products
- chore: bundle Paymos PHP SDK v1.11.1
- chore: rebuild canonical CMS package

## [1.9.0] - 2026-11-16

- feat(plugins): add products[] to Magento 2 and Shopware 6 (9.3)
- chore: bundle Paymos PHP SDK v1.11.0
- chore: rebuild canonical CMS package

## [1.8.12] - 2026-11-16

- chore: rebuild canonical CMS package

## [1.8.11] - 2026-11-15

- chore: rebuild canonical CMS package

## [1.8.10] - 2026-11-15

- fix(refunds): decouple refund RBAC from Withdraw and unify 12 CMS refund adapters
- chore: rebuild canonical CMS package

## [1.8.9] - 2026-11-14

- chore: rebuild canonical CMS package

## [1.8.8] - 2026-11-14

- chore: rebuild canonical CMS package

## [1.8.7] - 2026-11-13

- merge: integrate Windows WIP onto origin/main (CMS binding, SDK preview, dashboard, plugins, specs)
- chore: bundle Paymos PHP SDK v1.10.2

## [1.8.6] - 2026-11-13

- chore: rebuild canonical CMS package

## [1.8.5] - 2026-11-13

- fix(plugins,publicweb): SDK webhook credit recipes, CMS recovery, redirects and CSP logs (audit 2026-11-13)
- chore: bundle Paymos PHP SDK v1.10.1
- chore: rebuild canonical CMS package

## [1.8.4] - 2026-11-13

- chore: rebuild canonical CMS package

## [1.8.3] - 2026-11-13

- chore: rebuild canonical CMS package

## [1.8.2] - 2026-11-11

- chore: rebuild canonical CMS package

## [1.8.1] - 2026-11-10

- chore: rebuild canonical CMS package

## [1.8.0] - 2026-11-10

- feat(notifications): rewrite all 71 email and 52 Telegram RU templates, lifecycle series, and R01-R34 audit fixes
- chore: bundle Paymos PHP SDK v1.10.0
- chore: rebuild canonical CMS package

## [1.7.5] - 2026-11-08

- chore: rebuild canonical CMS package

## [1.7.4] - 2026-11-08

- chore: rebuild canonical CMS package

## [1.7.3] - 2026-11-07

- docs(shopware6): refunds are applied by the webhook or paymos:reconcile, not by the status check
- chore: rebuild canonical CMS package

## [1.7.2] - 2026-11-06

- fix(shopware6): replace PHP 8.5 deprecated SplObjectStorage methods
- fix(cms): align marketplace manifests, refund copy, store links, and release guards
- chore: bundle Paymos PHP SDK v1.9.1
- chore: rebuild canonical CMS package

## [1.7.1] - 2026-11-03

- chore: bundle Paymos PHP SDK v1.9.1

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.7.0] - 2026-11-03

- feat(refunds): finalize clean merchant refunds spec, SDKs, CMS plugins, and targeted test scripts
- wip: snapshot shared working tree before merging main
- fix(merge): keep both sides for 126 conflicting files (union / semantic JSON merge); Balance.razor keeps ClickToCopy ID column
- wip(refunds): merchant refund plugin work (CMS adapters, PHP SDK, tests) - unverified WIP snapshot
- chore: bundle Paymos PHP SDK v1.9.0
- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.6.5] - 2026-11-01

- refactor(invoices): remove the multiple-payment toggle
- chore: bundle Paymos PHP SDK v1.8.1

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.6.4] - 2026-10-30

- fix(shopware): refuse synthetic captures for refunds
- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.6.3] - 2026-10-30

- fix(shopware): encode nullable service argument with valid Symfony XML

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.6.2] - 2026-10-30

- fix(shopware): encode nullable service argument with valid Symfony XML

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.6.1] - 2026-10-30

- chore: bundle Paymos PHP SDK v1.8.0
- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.6.0] - 2026-10-29

- fix(ton): return friendly addresses with existing webhook schema
- fix(shopware6): refuse refund writes that bypass the Paymos handler
- feat(shopware6): native refund adapter, admin API and scheduled reconciliation
- chore: bundle Paymos PHP SDK v1.7.0
- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.5.10] - 2026-10-27

- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.5.9] - 2026-10-27

- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.5.8] - 2026-10-27

- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.5.7] - 2026-10-26

- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.5.6] - 2026-10-26

- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.5.5] - 2026-10-24

- fix(plugins): fence webhook reservations and correct store packaging
- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.5.4] - 2026-10-23

- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.5.3] - 2026-10-23

- fix(plugins): harden WordPress payment recovery and release packages
- chore: bundle Paymos PHP SDK v1.6.1
- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.5.2] - 2026-10-16

- Run the Shopware tests the runner was silently skipping

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.5.1] - 2026-10-14

- Fix invoice-late-payment audit findings (tasks 4.1-4.8)

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.5.0] - 2026-10-11

- feat(invoices): accept full late payments without reopening invoices
- chore: bundle Paymos PHP SDK v1.6.0

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.21] - 2026-10-07

- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.20] - 2026-10-07

- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.19] - 2026-10-07

- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.18] - 2026-10-07

- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.17] - 2026-10-03

- fix: устранить дефекты реестра после повторного аудита

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.16] - 2026-09-29

- chore: bundle Paymos PHP SDK v1.5.0

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.15] - 2026-09-25

- fix(shopware): BUG-189 заблокированная замена счёта больше не зовёт покупателя платить снова
- fix(plugins): BUG-166 старый счёт закрывается на сервере до выпуска нового; открытый, оплаченный или 404 — в ручную проверку
- chore: bundle Paymos PHP SDK v1.4.3
- chore: rebuild canonical CMS package

### Fixed
- A blocked invoice replacement asked the buyer to pay again (BUG-189). The
  payment was interrupted with Shopware's stock
  `CHECKOUT__ASYNC_PAYMENT_PROCESS_INTERRUPTED`, and the edit-order page answers
  every error code with "change the payment method or try again" above the
  payment-method picker and the "Complete payment" button, while the old invoice
  may already be paid. The handlers (6.5/6.6 and 6.7) now interrupt this case with
  `PAYMOS__ORDER_NEEDS_REVIEW`, and the plugin's override of
  `storefront/page/account/order/index.html.twig` shows the SDK buyer message
  ("The store needs to review this order before payment can continue. Please
  contact the store.") under the heading "This order needs review", with no
  payment-method picker, terms checkboxes or submit button. Every other error
  code, including a failed invoice creation, still gets the stock page. The
  strings are in the new storefront snippet files
  `Resources/snippet/<locale>/paymos.<locale>.json`; de-DE, ru-RU, es-ES, tr-TR
  and zh-CN carry the English text until they are translated.
- A changed order could leave its old invoice payable beside the new one
  (BUG-166). When the transaction amount, the mode or the project changed, the
  checkout cut a new invoice and left the old one open on Paymos, so a buyer
  could pay both. The old invoice is now cancelled first, in its own
  environment, through the SDK's `InvoiceReplacement`; the new one is cut only
  after that cancel succeeds or Paymos reports the old one expired, cancelled
  or underpaid. When the old invoice is paid, still payable (network picked,
  funds confirming, part paid) or cannot be read — a 404 included — no new
  invoice is cut and the payment is interrupted and the reason is logged under
  `manual_review`. A 404 on the read of the live invoice no longer cuts a new
  one either.
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.14] - 2026-09-25

- fix(plugins): BUG-163/BUG-164 остальные плагины — замена счёта только по ответу сервера закреплена тестами, комментарии о сроке счёта исправлены
- fix(plugins): BUG-103 вебхук, который ещё обрабатывается, больше не отвечается 200 «duplicate»
- fix(plugins): BUG-090 оплата больше не ведёт на истёкший или проваленный счёт Paymos
- fix(plugins): BUG-135 поздний нефинальный вебхук больше не оживляет проваленный или отменённый заказ
- chore: bundle Paymos PHP SDK v1.4.2

### Fixed
- A late non-final webhook could reopen a finished order. Webhooks are
  delivered at least once and in no particular order, and only paid orders were
  guarded: an `invoice.underpaid_waiting` or `invoice.confirming` arriving after
  the invoice had already ended underpaid, expired or cancelled moved the order
  back into an open state. Nothing leaves a final status on the server, so once
  one is recorded for an invoice every later event for it is ignored and the
  final status stays recorded.
- A returning buyer could be sent to an expired invoice. The checkout reused
  the invoice it had already cut for the order whenever the amount and
  currency still matched, but a Paymos invoice lives 30 minutes from creation
  and may have ended unpaid since. It now reads the live invoice before reusing
  it and cuts a new one when the old one expired, was cancelled or ended
  underpaid. A paid invoice is never replaced.
- A webhook retry that arrived while the first delivery was still being
  processed was answered 200 "duplicate". Paymos gives a delivery 10 seconds and
  retries, while a slow reverse-verification call can take longer; the retry was
  acknowledged as delivered, and if the first attempt then failed the event was
  lost. An event that is only locked, not yet committed, is now answered 409 so
  Paymos tries again, and the lock the first delivery holds is left alone.
- An invoice nobody started is replaced only once its deadline is five minutes
  behind the store's clock (`InvoiceRenewal::CLOCK_SKEW_SECONDS` in the bundled
  SDK). The deadline is the server's, and a store clock running ahead could cut
  a second invoice while the buyer could still pick a network on the first.
  Normally the server marks such an invoice expired within seconds, and that
  status decides first.

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.13] - 2026-09-25

- chore: rebuild canonical CMS package

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.12] - 2026-09-21

- chore: rebuild canonical CMS package

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.11] - 2026-09-17

- chore: bundle Paymos PHP SDK v1.4.1

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.10] - 2026-08-30

- fix(plugins): CMS marketplace readiness spec, phases 1-3
- chore: rebuild canonical CMS package

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.9] - 2026-08-30

- fix(plugins): implicitly nullable factory params break Magento DI compile on PHP 8.5
- chore: rebuild canonical CMS package

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.8] - 2026-08-28

- release: the changelog rot had a cause, and it was not the one I named
- audit: the shipped plugin and SDK docs described a product we stopped shipping
- docs(plugins): eight README stubs become the front pages they already were
- docs(plugins): the changelogs stopped in June and the audit never reached them
- chore: bundle Paymos PHP SDK v1.4.0
- chore: rebuild canonical CMS package

### Changed
- Install-time translations are filtered against the shop's own language table.
  Writing a translation for a locale the shop has no language for is not
  something a merchant can fix; a shop with only English and German gets exactly
  those two, and gains Russian the moment the language is installed.

## [1.4.7] - 2026-08-08

- fix(plugins): make the six shipped locales actually reach the merchant

## [1.4.6] - 2026-08-08

- chore: bundle Paymos PHP SDK v1.3.2

## [1.4.5] - 2026-08-07

- chore: rebuild canonical CMS package

## [1.4.4] - 2026-08-07

- chore: rebuild canonical CMS package

## [1.4.3] - 2026-08-07

- fix(shopware): key the handler choice on the interface that disappears

## [1.4.2] - 2026-08-07

- docs(plugins): record the Shopware 6.6 run and widen the advertised range
- chore: rebuild canonical CMS package

## [1.4.1] - 2026-08-07

- fix(shopware): ship the admin bundle in the layout 6.7 actually reads
- chore: rebuild canonical CMS package

## [1.4.0] - 2026-08-07

- feat(shopware): register the handler that matches the running core
- feat(shopware): add the 6.7 payment handler alongside the legacy one
- fix(plugins): open the approval tab in the six remaining CMS plugins

## [1.3.1] - 2026-08-07

- chore: bundle Paymos PHP SDK v1.3.1

## [1.3.0] - 2026-08-06

- feat(locales): Spanish blog and plugin catalogs
- feat(locales): gate locale identity and localize Shopware 6
- chore: bundle Paymos PHP SDK v1.3.0

## [1.2.0] - 2026-08-03

- Merge remote-tracking branch 'origin/main'
- feat: consolidate BotexV2, Rentron, and ecosystem updates
- chore: bundle Paymos PHP SDK v1.3.0
- chore: rebuild canonical CMS package

## [1.1.2] - 2026-08-02

- chore: rebuild canonical CMS package

## [1.1.1] - 2026-08-02

- fix(ecosystem): recover SDK releases
- chore: bundle Paymos PHP SDK v1.2.1
- chore: rebuild canonical CMS package

## [1.1.0] - 2026-07-21

- feat(docs): make the developer surface consumable by LLM agents
- chore: bundle Paymos PHP SDK v1.2.0
- chore: rebuild canonical CMS package

## [1.0.6] - 2026-07-19

- chore: bundle Paymos PHP SDK v1.1.1

## [1.0.5] - 2026-07-13

- chore: rebuild canonical CMS package

## [1.0.4] - 2026-07-12

- fix(plugins): align CMS guidance with secure Connect

## [1.0.3] - 2026-07-12

- chore: rebuild canonical CMS package

## [1.0.2] - 2026-07-12

- chore: rebuild canonical CMS package

## [1.0.1] - 2026-07-12

- fix(release): align package stamping and webhook fixtures
- chore: rebuild canonical CMS package

## [1.0.0] - 2026-06-22

### Added
- Initial release.
- USDT and USDC payments across 13 mainnet networks via the hosted Paymos checkout.
- Payment plugin for Shopware 6.5.7+ and 6.6 (async payment handler).
- Pre-registered webhook endpoint with HMAC-SHA256 (`X-Webhook-Signature`) verification and reverse-verification of terminal events.
- Idempotent webhook processing with event-id dedup and a roll-back guard that protects a paid transaction from a late downgrade.
- Order transaction state transitions driven by the SDK status mapper (no phantom statuses).
- Snippets for admin-facing labels (EN + RU).
- API credentials and signing secret pre-injected by the dashboard ZIP generator (the merchant types nothing).
- Sandbox / Live mode switch in the Shopware admin.
