# php-stemmer

PHP native implementation of Snowball stemmer
https://snowballstem.org/

Accept only UTF-8

* [Languages](#languages)
* [Installation](#installation)
* [Usage](#usage)

Languages
------------
Available:
- Catalan (by Orestes Sanchez Benavente orestes@estotienearreglo.es)
- Danish
- Dutch
- English
- Finnish (by [Mikko Saari](https://github.com/msaari/))
- French
- German
- Italian
- Norwegian
- Portuguese
- Romanian
- Russian
- Spanish
- Swedish

Installation
------------

```
composer require wamania/php-stemmer
```

The current version (4.x) requires PHP 7.3 or newer. Older versions:

| Version | PHP    | Notes                                                              |
|---------|--------|--------------------------------------------------------------------|
| 4.x     | >= 7.3 | current version                                                    |
| 3.x     | >= 7.3 | uses voku/portable-utf8, which triggers deprecations on PHP 8.4    |
| 2.x     | >= 7.0 | backward compatible with 1.x                                       |
| 1.3     | >= 5.3 | no factory, instantiate the stemmer classes directly (see below)   |

Usage
-----

Since 2.x, use the factory:
```php
use Wamania\Snowball\StemmerFactory;

// ISO 639-1 (2 letters) or ISO 639-2 (3 letters) code, or the English language name (case-insensitive)
$stemmer = StemmerFactory::create('fr');
$stemmer = StemmerFactory::create('spanish');

// then
$stem = $stemmer->stem('automóvil');
```

An unknown language throws a `Wamania\Snowball\NotFoundException`.

Or the manager, which creates each stemmer once and reuses it:
```php
use Wamania\Snowball\StemmerManager;

$manager = new StemmerManager();
$stem = $manager->stem('automóvil', 'es');
```

In 1.3, you must instantiate manually:

```php
use Wamania\Snowball\French;

$stemmer = new French();
$stem = $stemmer->stem('anticonstitutionnellement');
```

