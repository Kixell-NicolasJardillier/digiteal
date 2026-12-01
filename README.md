<p align="center"><a href="https://www.digiteal.eu" target="_blank"><img src="https://raw.githubusercontent.com/Kixell-NicolasJardillier/art/main/digiteal/digiteal-doc-header-logo.png"></a></p>

<h1 align="center">Digiteal for PrestaShop</h1>

<p align="center">
  <em>Reinventing invoicing and payment</em><br>
  CB, Visa, Mastercard, Ideal, Bancontact, SDD &amp; SCT
</p>

<p align="center">
  <a href="https://github.com/Kixell-NicolasJardillier/digiteal/releases"><img alt="Latest release" src="https://img.shields.io/github/v/release/Kixell-NicolasJardillier/digiteal?label=release&color=0db5c0"></a>
  <img alt="PrestaShop compatibility" src="https://img.shields.io/badge/PrestaShop-1.6%20%E2%86%92%209-0db5c0">
  <img alt="PHP compatibility" src="https://img.shields.io/badge/PHP-5.6%20%E2%86%92%208.5-777bb4">
  <a href="LICENSE.txt"><img alt="License" src="https://img.shields.io/github/license/Kixell-NicolasJardillier/digiteal?color=0db5c0"></a>
  <img alt="Last commit" src="https://img.shields.io/github/last-commit/Kixell-NicolasJardillier/digiteal?color=0db5c0">
</p>

<p align="center">
  <a href="https://github.com/Kixell-NicolasJardillier/digiteal/releases/latest/download/digiteal.zip"><strong>⬇ Download the module</strong></a>
  &nbsp;·&nbsp;
  <a href="https://www.digiteal.eu/">digiteal.eu</a>
</p>

---

## About Digiteal

#### https://www.digiteal.eu/

| Features | Advantages | Benefits |
|--------------------|----------------|---------------------|
| Multiple payment methods available (Visa*, MC*, Carte Bleue*, Bancontact, Ideal, etc.).<br /><br />* following approval of the compliance team | Smooth user experience thanks to the interface that seamlessly adapts to different screen sizes | Better satisfaction |
| No payment fees deducted during payout | Easier for the accounting department | Better treasury |
| Attractive pricing (transaction fees) | Better margin | More benefits |
| Module compatible with Prestashop 1.6 to 9 | Continuity in case of update | Flexibility |
| EEA coverage (European Economic Area ; from any IBAN = €) | Accept payments from international customers | More potential turnover |
| Easy plug & play module | Quick and easy integration | Reactivity |
| Sandbox to test the different scenarios | Making it easy for the test team | Saving time |
| Go2thepoint documentation | No more dealing with support for hours on end. | Efficiency |
| SCT/PIS support | Low transaction fees and higher amounts supported | Additional benefits |
| Payment process automation | The order/PO is triggered as soon as the payment is confirmed. | Improved stock management and time saving |

## Compatibility

| PrestaShop | Module version | PHP |
|---|---|---|
| 9.0 – 9.1 | 1.0.5 and later | 8.1 – 8.5 |
| 8.0 – 8.2 | 1.0.x | 8.1 – 8.4 |
| 1.7.x | 1.0.x | 7.1 – 8.1 |
| 1.6.x | 1.0.x | 5.6 – 7.4 |

The PHP column follows what each PrestaShop version itself supports. Version 1.0.7 is the recommended version on every line.

How 1.0.7 was checked:

- **PHP 5.6, 7.0 to 7.4 and 8.0 to 8.5**: syntax check of every file and the module's unit tests, with no error, warning or deprecation notice. The code uses no type declarations.
- **PrestaShop 8.1.2** (PHP 7.4 and 8.1) and **9.1.5** (PHP 8.1, 8.4 and 8.5): notifications, duplicate and concurrent notifications, return page and configuration page run on real shops.
- **End to end** on a PrestaShop 8.1 shop with Digiteal's test platform: card payment, authenticated notification, order recorded as paid, buyer back on the order confirmation.
- **PrestaShop 1.6 and 1.7**: the PrestaShop functions the module calls were checked against the sources of each version; the module was not run on them.

## Requirements

**Platform**

- **PrestaShop** 1.6 to 9
- **PHP** 5.6 to 8.5, matching what your PrestaShop version requires
- **MariaDB 10.2+** or **MySQL 5.7+** — the module creates no table and adds no database requirement of its own
- **Web server** Apache 2.4+ or Nginx

**PHP configuration**

- **cURL** extension — mandatory, the module will not install without it
- **JSON** extension
- `allow_url_fopen` enabled
- `memory_limit` of at least 256M, 512M on PrestaShop 9

**Network**

- **HTTPS** with a valid certificate — the payment pages are served over SSL, and the module only sends Digiteal the credentials that authenticate payment notifications when the shop is served over HTTPS
- The shop must be **reachable from the internet**, so Digiteal can send payment notifications. A staging site behind a VPN, an IP filter or an HTTP authentication will not receive them.
- Outgoing HTTPS to `api.digiteal.eu` (production) and `test.digiteal.eu` (sandbox)

**Shop setup**

- A Digiteal account, created and validated from the module configuration
- The currencies you enable for the module in PrestaShop
- No cron job and no manual maintenance task required

## Security

- **Authenticated notifications.** When you finalize the configuration, the module generates credentials and has Digiteal send them with every payment notification (HTTP Basic). From the first notification that carries them, notifications without them are refused. The password is stored as a SHA-256 digest.
- **Right company only.** Before registering anything with Digiteal, the module checks that the Digiteal account you enter belongs to the company whose VAT number is configured. Notifications for another company are refused.
- **Checked payments.** A notification only records an order when its amount (in cents) and currency (EUR) match the cart. Notifications for the same cart are processed one at a time, so a cart never gives two orders; a second payment for the same cart is noted on the order so that you can refund it.
- **Private return pages.** The order confirmation is only shown to the customer who owns the cart, recognised by their session or, during the hour that follows the order, by a per-cart token in the return URL.
- **Lean logs.** The optional log file never contains the content of payment notifications.

**After updating to 1.0.7**, open the module configuration. If it says that your credentials are registered but that no notification carrying them has arrived yet, enter again the email address and password of a Digiteal account **of the company configured in the module**, then click *Update*. The warning disappears with the first payment.

To report a vulnerability, contact [Kixell](https://kixell.fr) rather than opening a public issue.

## Module available in the following languages :

| EN | FR | ES | IT | NL | DE |
|----|----|----|----|----|----|
| <img width="25" src="https://raw.githubusercontent.com/Kixell-NicolasJardillier/art/1f49d492f716d64c79f49d0fd3160186f53fa6de/digiteal/en.svg"> | <img width="25" src="https://raw.githubusercontent.com/Kixell-NicolasJardillier/art/1f49d492f716d64c79f49d0fd3160186f53fa6de/digiteal/fr.svg"> | <img width="25" src="https://raw.githubusercontent.com/Kixell-NicolasJardillier/art/1f49d492f716d64c79f49d0fd3160186f53fa6de/digiteal/es.svg"> | <img width="25" src="https://raw.githubusercontent.com/Kixell-NicolasJardillier/art/1f49d492f716d64c79f49d0fd3160186f53fa6de/digiteal/it.svg"> | <img width="25" src="https://raw.githubusercontent.com/Kixell-NicolasJardillier/art/1f49d492f716d64c79f49d0fd3160186f53fa6de/digiteal/nl.svg"> | <img width="25" src="https://raw.githubusercontent.com/Kixell-NicolasJardillier/art/1f49d492f716d64c79f49d0fd3160186f53fa6de/digiteal/de.svg"> |

## Installation

Download [`digiteal.zip`](https://github.com/Kixell-NicolasJardillier/digiteal/releases/latest/download/digiteal.zip), then in your back office go to **Modules → Module Manager → Upload a module**. Once installed, open the module configuration and follow the steps below.

### Step 1

Fill your intra-community VAT number (for example `BE0123456789`), not your IBAN:

<img src="https://raw.githubusercontent.com/Kixell-NicolasJardillier/art/main/digiteal/step-1.jpg">

* * *

### Step 2

Fill the name of your company and the email address by which you would like to create an account at Digiteal or the email address of your account at Digiteal if you already have one.

<img src="https://raw.githubusercontent.com/Kixell-NicolasJardillier/art/main/digiteal/step-2.jpg">

* * *

### Step 3 : If you do not have yet an account with Digiteal

You can access this step if you do not yet have an account with Digiteal. This will take you directly to the registration form with the information you previously provided.

<img src="https://raw.githubusercontent.com/Kixell-NicolasJardillier/art/main/digiteal/step-3.jpg">

* * *

### Step 4 : If your account on Digiteal is still not activated

Your account is active but awaiting validation by the Digiteal team.

<img src="https://raw.githubusercontent.com/Kixell-NicolasJardillier/art/main/digiteal/step-5.jpg">

* * *

### Step 5 : Finalize the configuration

> **Your password is never stored on your website or anywhere.**

Credentials are used to finalize the configuration with Digiteal. Use an account **of the company whose VAT number you entered in step 1**: the module checks it and tells you if the account belongs to another company. The shop must be served over HTTPS for the notifications to be authenticated.

<img src="https://raw.githubusercontent.com/Kixell-NicolasJardillier/art/main/digiteal/step-6.jpg">

* * *

### End

You can now accept payments with Digiteal and see payment methods available. If you update your information on the Digiteal side, just click on the update button and the module will retrieve the information.

<img src="https://raw.githubusercontent.com/Kixell-NicolasJardillier/art/main/digiteal/step-7.jpg">

## Support

- Digiteal — [digiteal.eu](https://www.digiteal.eu/)
- Module — [open an issue](https://github.com/Kixell-NicolasJardillier/digiteal/issues) or contact [Kixell](https://kixell.fr)

## License

Released under the [Academic Free License 3.0](LICENSE.txt). © SARL Kixell.
