# CONNECTED

CONNECTED is a responsive electronics storefront built with PHP, MySQL and JavaScript. Browse a static catalog of smartphones, laptops and wearables, compare offers, and save favorites. The French-language interface displays prices in Moroccan dirhams (MAD).

## Features

- Responsive catalog with product categories and promotional prices.
- Browser-side cart with quantity controls and automatic totals.
- Favorites saved locally for guests and persisted in MySQL for signed-in accounts.
- Registration, sign-in, sign-out and an account page backed by PHP sessions.

The catalog is static. The cart and guest favorites use browser storage, while MySQL stores accounts and signed-in favorites. Checkout and payment processing are outside the demo's scope.

## Gallery

| Home page | Product catalog |
| --- | --- |
| ![Home page with the original storefront banner](docs/screenshots/home-page.png) | ![Smartphone catalog](docs/screenshots/product-catalog.png) |

| Promotions | Shopping cart |
| --- | --- |
| ![Product cards with discounted prices](docs/screenshots/promotions.png) | ![Shopping cart with quantities and total](docs/screenshots/shopping-cart.png) |

| Wishlist | Sign-in | Mobile storefront |
| --- | --- | --- |
| ![Wishlist with sample products](docs/screenshots/wishlist.png) | ![Sign-in form](docs/screenshots/sign-in.png) | <img src="docs/screenshots/mobile-view.png" alt="Home page on a mobile viewport" width="180"> |

See the [account](docs/screenshots/account.png) and [mobile registration](docs/screenshots/mobile-registration.png) views. The gallery uses fictional data.

## Stack and architecture

**PHP 8 · MySQL 8 · JavaScript · HTML · CSS**

| Location | Responsibility |
| --- | --- |
| [index.html](index.html), [html/](html/) | Storefront pages and static product catalog |
| [css/](css/), [js/](js/) | Responsive layouts, shared navigation, cart and favorites |
| [php/](php/), [php/api/](php/api/) | Account forms, sessions and the wishlist API |
| [database/schema.sql](database/schema.sql) | Empty schema for accounts and favorites |
| [storefront-media.json](storefront-media.json) | Paths for the images and video used by the storefront |
| [router.php](router.php), [tests/](tests/) | Local PHP preview and automated checks |

## Run locally on Windows

Install PHP 8 with mysqli, mysqlnd and mbstring, and MySQL 8 with its command-line client. Open PowerShell in the repository root and start a disposable MySQL instance.

1. Initialize the schema and restricted application account. Use that instance's administrator password and choose a separate application password.

   ~~~powershell
   .\setup-connected.cmd
   ~~~

2. Start the PHP preview. Enter the application password, open the URL shown in the terminal, then choose **Compte** to register. Press Ctrl+C to stop PHP.

   ~~~powershell
   .\start-connected.cmd
   ~~~

The setup creates a schema and user named connected_portfolio and stops if the schema already exists. On a development instance using another port, run .\setup-connected.ps1 -Port 13379 and set DB_PORT to 13379 before launching. Configuration comes from the process environment. See [.env.example](.env.example).

## Storefront media

The storefront images, navigation icons, favicon and home page video are included. [storefront-media.json](storefront-media.json) lists the media paths served by the local preview. Keep the media at their original paths when running the project from a clone.

## Tests

Run the fast checks with PHP and Node.js:

~~~powershell
php tests\php-unit.php
node tests\cart.test.js
~~~

For the isolated MySQL tests, start Docker Desktop in Linux container mode and run:

~~~powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tests\run.ps1
~~~

The runner starts its own MySQL container, applies the schema and checks account and wishlist persistence.

## Security

PHP hashes passwords and regenerates session IDs at registration and sign-in. Prepared statements bind SQL inputs. Session-bound CSRF tokens protect account forms and wishlist writes. Cookies use HttpOnly and SameSite=Lax, with Secure under HTTPS. Wishlist queries are scoped to the signed-in account, and the server derives saved prices from the catalog.

## Credits

Original group coursework by Hind El Moutaouakil Alami, Sara El Haouch, Ouissal Lahcini, Meriem El Kimekh and Soavey Flouti Alrey. Hind continued the project for her portfolio, refining the storefront, authentication, favorites, testing and documentation.
