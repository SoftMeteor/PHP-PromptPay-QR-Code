<?php

require_once __DIR__ . '/builder.php';

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException("Assertion failed: " . $message);
    }
}

function assertThrows(callable $fn, string $message): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        return;
    }

    throw new RuntimeException("Expected exception was not thrown: " . $message);
}

$dataUri = PromptPay::generateQR('0812345678', 12.34, 256);
assertTrue(strpos($dataUri, 'data:image/png;base64,') === 0, 'returns data URI by default');

$binary = PromptPay::generateQR('0812345678', null, 256, 'binary');
assertTrue(substr($binary, 0, 8) === "\x89PNG\r\n\x1a\n", 'returns PNG binary when output is binary');

assertThrows(function () {
    PromptPay::generateQR('0212345678', 10);
}, 'rejects non-mobile Thai number');

assertThrows(function () {
    PromptPay::generateQR('0812345678', -1);
}, 'rejects non-positive amount');

assertThrows(function () {
    PromptPay::generateQR('0812345678', 10, 256, 'invalid');
}, 'rejects invalid output mode');

echo "All tests passed\n";
