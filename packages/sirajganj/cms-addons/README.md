# Sirajganj CMS Add-ons

Reusable website-services and software-store features for Laravel 11, 12 and 13.

## Install from a local path

Copy this package into `packages/sirajganj/cms-addons` in the host app, then add a Composer `path` repository and require `sirajganj/cms-addons:^1.0`. Composer auto-discovers the service provider. Run `php artisan migrate` to create the `cms_addon_*` tables.

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "packages/sirajganj/cms-addons",
      "options": { "symlink": true }
    }
  ],
  "require": {
    "sirajganj/cms-addons": "^1.0"
  }
}
```

Set `CMS_ADDON_WEBSITE_SERVICES=false` or `CMS_ADDON_SOFTWARE_STORE=false` to disable either feature. Configure `CMS_ADDONS_ROUTE_PREFIX` to avoid conflicts with host routes, and provide payment display instructions using `PAYMENT_BKASH_NUMBER`, `PAYMENT_NAGAD_NUMBER`, `PAYMENT_ROCKET_NUMBER` and `PAYMENT_BANK_DETAILS`.

The package registers storefront routes and provides Eloquent models for the catalog, inquiries and orders. Host applications can integrate these models into their own admin UI. The included Sirajganj IT CMS demonstrates catalog editing, inquiry management and manual order verification.

Payment handling supports SSLCommerz checkout (sandbox by default) and manual bKash, Nagad, Rocket and Bank references/deposits. SSLCommerz requires merchant credentials and confirms orders only after server-side validation.

## Signed add-on ZIP format

The Sirajganj IT CMS accepts signed ZIP packages containing root-level `addon.json`, base64 `addon.sig`, and the files declared in `addon.json`. The RSA-SHA256 signature is over the exact manifest bytes. The JSON manifest fields are `name`, `slug`, `version`, `provider`, `autoload` (with a `psr-4` map), and `files` (relative file path to lowercase SHA-256 hash). Keep each PHP provider under its declared PSR-4 directory. Sign the manifest with `openssl dgst -sha256 -sign addon-private.pem`; base64-encode the signature into `addon.sig`. Never include a private signing key in a package.

The host app's add-on installer loads the signed provider on the next boot. It requires the PHP `phar` and `openssl` extensions; no arbitrary unsigned PHP ZIP is accepted. Uploaded packages do not run Composer, so any dependencies must already be installed by the host deployment.
