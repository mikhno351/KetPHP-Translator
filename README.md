# KetPHP Translator

![Packagist Version](https://img.shields.io/packagist/v/ket-php/translator)
![Packagist Downloads](https://img.shields.io/packagist/dt/ket-php/translator?logo=packagist&logoColor=white)
![Static Badge](https://img.shields.io/badge/PHP-8.1-777BB4?logo=php&logoColor=white)

A translation library for PHP applications. It supports multiple translation file formats, locale fallbacks, named placeholders, and locale-aware inline pluralization.

## Features

- **Multiple loaders** — load translations from PHP, JSON, INI, XML, YAML, or PHP arrays.
- **Multiple resources per locale** — combine several loaders or resources for one locale.
- **Locale fallback** — use the default locale for translations missing from the active locale.
- **Nested translation keys** — access translations using dot notation.
- **Named placeholders** — replace placeholders such as `{name}` and `{count}`.
- **Inline pluralization** — define plural forms directly inside a translation string.
- **HTML escaping** — escape translated text and placeholder values by default.
- **Custom fallback formatter** — control the output when a translation key is missing.
- **Custom loaders and formatters** — implement the provided interfaces to extend the library.

## Requirements

- PHP 8.1 or later
- `ext-simplexml` (used for `XmlTranslationLoader.php`)
- `ext-yaml` (used for `YamlTranslationLoader.php`)
- `ext-intl` (used for locale-aware plural rules)

## Installation

Install the package with Composer:

```bash
composer require ket-php/translator
```

## Getting started

Create a translator by specifying the default locale and, optionally, the active locale:

```php
use KetPHP\Translator\Locale;
use KetPHP\Translator\Translator;

$translator = new Translator(
    localeDefault: Locale::ENGLISH,
    locale: Locale::BELARUSIAN, // Optional; defaults to the default locale.
);
```

The default locale is used as a fallback. When both catalogues contain the same key, the active locale takes precedence.

### Loading translations

You can load translations from files using the corresponding loader:

```php
use KetPHP\Translator\Loader\JsonTranslationLoader;
use KetPHP\Translator\Loader\PhpTranslationLoader;

$translator->addLoader(
    Locale::ENGLISH,
    new PhpTranslationLoader('/path/to/translations/en.php')
);

$translator->addLoader(
    Locale::BELARUSIAN,
    new JsonTranslationLoader('/path/to/translations/be.json')
);
```

Multiple loaders can be registered for the same locale. Their catalogues are merged in registration order.

Available loaders:

| Loader                   | Format    |
| ------------------------ | --------- |
| `ArrayTranslationLoader` | PHP array |
| `PhpTranslationLoader`   | PHP file  |
| `IniTranslationLoader`   | INI       |
| `JsonTranslationLoader`  | JSON      |
| `XmlTranslationLoader`   | XML       |
| `YamlTranslationLoader`  | YAML      |

You can also add an array of translations directly. This is equivalent to registering an array loader:

```php
$translator->addResource(Locale::ENGLISH, [
    'app' => [
        'title' => 'My application',
    ],
]);
```

### Example translation files

**translations/en.php**

```php
<?php

return [
    'app' => [
        'title' => 'My application',
    ],
    'user' => [
        'greeting' => 'Welcome, {name}!',
        'messages' => 'You have {count} new messages',
    ],
    'errors' => [
        'not_found' => 'The requested resource was not found.',
    ],
];
```

**translations/be.json**

```json
{
    "user": {
        "greeting": "Прывітанне, {name}!",
        "messages": "У вас {count} новых паведамленняў"
    }
}
```

## Translating messages

Use `translate()` to retrieve a translation:

```php
// A basic translation.
echo $translator->translate('app.title');

// Dot notation for nested keys.
echo $translator->translate('user.greeting');

// Replace named placeholders.
echo $translator->translate('user.greeting', [
    'name' => 'John',
]);
// Welcome, John!

// Supply a default when a key is missing.
echo $translator->translate('errors.unknown',
    default: 'An unexpected error occurred.'
);
```

The method signature is:

```php
public function translate(
    string $key,
    array $params = [],
    ?string $default = null,
    bool $html = false,
    bool $plural = false
): string
```

| Argument   | Description                                                                                                       |
| ---------- | ----------------------------------------------------------------------------------------------------------------- |
| `$key`     | Translation key. Nested keys can be accessed with dot notation.                                                   |
| `$params`  | Named placeholder values and numeric values used by plural forms.                                                 |
| `$default` | Value returned when the key is not found. If omitted, the fallback formatter is used.                             |
| `$html`    | When `false` (default), the translation and parameter values are HTML-escaped. Set to `true` to disable escaping. |
| `$plural`  | Enables inline pluralization when set to `true`. Disabled by default.                                             |

### Placeholders and HTML escaping

Placeholders use the `{parameter}` syntax:

```php
// Translation: 'Hello, {name}!'
echo $translator->translate('greeting', [
    'name' => 'Alice',
]);
```

By default, the translated string and substituted values are escaped with `htmlspecialchars()` using UTF-8, `ENT_QUOTES`, and `ENT_SUBSTITUTE`. This is suitable for output in an HTML context.

If you need to return trusted HTML without escaping, pass `html: true`:

```php
echo $translator->translate('email.notice', html: true);
```

Only disable escaping when the translation and all substituted values are trusted or have been safely sanitized for their output context.

## Inline pluralization

Plural forms can be declared inside a translation string. Enable their processing by passing `plural: true` to `translate()`.

The syntax is:

```text
[parameter:[category:form|category:form]]
```

The parameter identifies the numeric value used to select a form. Supported categories are the CLDR plural categories:

- `zero`
- `one`
- `two`
- `few`
- `many`
- `other`

The active locale determines which category is selected. The library uses PHP's `intl` extension (ICU) for plural rules, so the same translation syntax works with locale-specific rules instead of hard-coded language rules.

### English example

Translation:

```php
return [
    'messages' => 'You have {count} new message[count:[one:|other:s]]',
];
```

Usage:

```php
echo $translator->translate('messages', ['count' => 1], plural: true);
// You have 1 new message

echo $translator->translate('messages', ['count' => 5], plural: true);
// You have 5 new messages
```

### Belarusian example

A plural expression can be used more than once in the same string. This is useful when multiple words need different endings:

```php
return [
    'messages' => 'У вас {count} нов[count:[one:ае|few:ых|many:ых|other:ага]] паведамленн[count:[one:е|few:яў|many:яў|other:е]]',
];
```

Usage:

```php
echo $translator->translate('messages', ['count' => 1], plural: true);
// У вас 1 новае паведамленне

echo $translator->translate('messages', ['count' => 2], plural: true);
// У вас 2 новых паведамленняў

echo $translator->translate('messages', ['count' => 5], plural: true);
// У вас 5 новых паведамленняў
```

Each plural expression is associated with its own parameter, so one message can pluralize multiple independent values:

```php
return [
    'summary' => '{users} user[users:[one:|other:s]] sent {messages} message[messages:[one:|other:s]]',
];

// Both "users" and "messages" are evaluated independently.
echo $translator->translate(
    'summary',
    ['users' => 2, 'messages' => 1],
    plural: true
);
// 2 users sent 1 message
```

If a plural parameter is missing or is not numeric, its plural expression is left unchanged. If the selected category is not defined, the `other` form is used when available.

When `plural` is omitted or `false`, plural expressions are not processed.

## Locale management

Change the active locale at runtime:

```php
$translator->setLocale(Locale::GERMAN);

echo $translator->getLocale();        // Current locale.
echo $translator->getLocaleDefault(); // Default fallback locale.
```

Calling `setLocale()` causes the translation catalogues to be initialized again on the next lookup.

Get the merged translation catalogue:

```php
$translations = $translator->translations();
```

The returned catalogue contains the default locale translations merged with the active locale translations. Values from the active locale override matching default-locale values.

## Fallback formatter

When a key is missing and no `$default` value is provided, the translator delegates to a fallback formatter. The default formatter returns the missing key. You can provide your own implementation of `TranslatorFallbackFormatterInterface`:

```php
use KetPHP\Translator\Common\TranslatorFallbackFormatterInterface;

final class CustomFallbackFormatter implements TranslatorFallbackFormatterInterface
{
    public function __invoke(string $key, string $locale): string
    {
        return sprintf('[%s] %s', $locale, $key);
    }
}

$translator = new Translator(
    localeDefault: Locale::ENGLISH,
    fallbackFormatter: new CustomFallbackFormatter(),
);
```

You can also replace the formatter after creating the translator:

```php
$translator->setFallbackFormatter(new CustomFallbackFormatter());
```

## Custom loaders

To load translations from a custom source, implement `TranslationLoaderInterface`. The loader must return an array of translations:

```php
use KetPHP\Translator\Common\TranslationLoaderInterface;

final class CustomTranslationLoader implements TranslationLoaderInterface
{
    public function __invoke(): array
    {
        return [
            'app.title' => 'My application',
        ];
    }
}

$translator->addLoader(Locale::ENGLISH, new CustomTranslationLoader());
```

## License

This project is licensed under the [MIT License](LICENSE).