# Woo Bale Product Sender

Production-ready WordPress + WooCommerce plugin for manually sending discounted products to a Bale messenger channel.

## Folder structure

```text
woo-bale-product-sender/
├── woo-bale-product-sender.php
├── readme.md
├── includes/
│   ├── Plugin.php
│   ├── Settings.php
│   ├── ProductEligibility.php
│   ├── PlaceholderRegistry.php
│   ├── MessageBuilder.php
│   ├── Logger.php
│   ├── Admin/
│   │   ├── Admin.php
│   │   ├── AjaxController.php
│   │   ├── ProductMetaBox.php
│   │   └── SettingsPage.php
│   ├── Contracts/
│   │   └── MessageProviderInterface.php
│   ├── Providers/
│   │   └── BaleProvider.php
│   └── Support/
│       └── View.php
├── assets/
│   ├── css/
│   │   └── admin.css
│   └── js/
│       └── admin.js
└── views/
    └── admin/
        ├── product-metabox.php
        └── settings-page.php
```

## Notes

- Requires PHP 8.1+.
- Requires WooCommerce.
- ACF is optional; mapped ACF placeholders resolve when ACF is active.
- Only products or variable products with at least one variation where `sale_price > 0` can be sent.
- Bale sending uses `wp_remote_post`.
- The provider contract allows adding Telegram or other messengers later.
