# PromptPay QR Code Generator (Drop-in PHP)

A lightweight, no-composer PromptPay QR code generator for PHP.

- Drop-in usage: copy `builder.php` and `encoder.php`
- Supports dynamic amount and no-amount QR
- Returns PNG as Data URI by default
- Optional raw PNG binary output for file APIs

## Requirements

- PHP 7.4+
- GD extension with PNG support (`imagecreatetruecolor`, `imagepng`)

## Quick Start

```php
<?php
require_once __DIR__ . '/builder.php';

// Data URI output (default)
$imgSrc = PromptPay::generateQR('0812345678', 150.00, 256);
echo "<img src=\"{$imgSrc}\" alt=\"PromptPay QR\" />";
```

## API

```php
PromptPay::generateQR(string $phone, $amount = null, int $size = 256, string $output = 'data-uri'): string
```

Parameters:
- `phone`: Thai mobile number. Accepted forms: `0812345678`, `66812345678`, `0066812345678`
- `amount`: `null` for transferable QR, or positive numeric value up to 2 decimal places
- `size`: target image size in pixels
- `output`:
  - `data-uri` (default): returns `data:image/png;base64,...`
  - `binary`: returns raw PNG binary string

### Binary Output Example

```php
<?php
require_once __DIR__ . '/builder.php';

$pngBinary = PromptPay::generateQR('0812345678', 99.50, 256, 'binary');
header('Content-Type: image/png');
echo $pngBinary;
```

## Validation Notes

- Mobile validation currently targets common Thai mobile prefixes: `06`, `08`, `09`.
- Amount must be greater than zero.

## Disclaimer

Use and verify according to your payment and compliance requirements. Test with your own PromptPay account before production use.

## Attribution

`encoder.php` is modified from:
- https://github.com/kazuhikoarase/qrcode-generator/blob/master/php/qrcode.php

Original work is under MIT License. See `LICENSE`.
