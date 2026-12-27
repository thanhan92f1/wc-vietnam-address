# Contributing

Thanks for helping. Bug reports, data corrections and pull requests are
welcome.

## Reporting problems

Open an issue with the WordPress, WooCommerce and PHP versions, whether you
use the classic checkout or the checkout blocks, and the steps to reproduce.
For a data problem, link the official document (decision or resolution)
that shows the correct name or code. Security problems: see
[SECURITY.md](SECURITY.md).

## Pull requests

1. Keep a pull request to one topic and add or update tests.
2. Follow the WordPress Coding Standards; code must pass PHPStan level 8.
3. Add a line to the `[Unreleased]` section of `CHANGELOG.md`.
4. CI must be green: lint, unit tests on PHP 8.2-8.4, integration tests
   with WordPress and WooCommerce, the data job, the zip smoke test and
   gitleaks.

## The data

Never edit `data/` or `assets/data/` by hand. Change
`bin/generate-data.php` and let the `data` job regenerate the files (it
uploads them as the `official-data` artifact); commit them unchanged. See
[DATA-SOURCES.md](DATA-SOURCES.md).

## Running the checks

```sh
composer install
composer lint
composer analyse
composer test
bin/run-integration-tests.sh latest latest   # needs a throwaway MySQL database
php bin/generate-data.php                    # needs network access
```
