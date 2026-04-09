<?php

require_once __DIR__ . "/encoder.php";

class PromptPay
{
    public static function generateQR(string $phone, $amount = null, int $size = 256, string $output = "data-uri"): string
    {
        if (!extension_loaded("gd") || !function_exists("imagecreatetruecolor") || !function_exists("imagepng")) {
            throw new RuntimeException("GD extension with PNG support is required.");
        }

        $formattedPhone = self::formatMobile($phone);
        $normalizedAmount = self::normalizeAmount($amount);
        $poi = ($normalizedAmount !== null) ? "12" : "11";
        $mai = self::tlv("00", "A000000677010111") . self::tlv("01", $formattedPhone);

        $payload =
            self::tlv("00", "01") .
            self::tlv("01", $poi) .
            self::tlv("29", $mai) .
            self::tlv("52", "0000") .
            self::tlv("53", "764") .
            (($normalizedAmount !== null) ? self::tlv("54", $normalizedAmount) : "") .
            self::tlv("58", "TH") .
            self::tlv("59", "PROMPTPAY") .
            self::tlv("60", "BANGKOK");

        $payload .= self::tlv("63", self::crc16($payload . "6304"));

        $qr = QRCode::getMinimumQRCode($payload, QR_ERROR_CORRECT_LEVEL_M);
        $moduleCount = $qr->getModuleCount();
        $margin = 4;
        $usableSize = max($size - ($margin * 2), $moduleCount);
        $moduleSize = max(2, (int) floor($usableSize / $moduleCount));
        $image = $qr->createImage($moduleSize, $margin);

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        if (PHP_VERSION_ID < 80000) {
            imagedestroy($image);
        }

        if ($output === "binary") {
            return $png;
        }

        if ($output !== "data-uri") {
            throw new InvalidArgumentException("Output must be either 'data-uri' or 'binary'.");
        }

        return "data:image/png;base64," . base64_encode($png);
    }

    private static function tlv(string $id, string $value): string
    {
        return $id . str_pad((string) strlen($value), 2, "0", STR_PAD_LEFT) . $value;
    }

    private static function crc16(string $data): string
    {
        $crc = 0xFFFF;
        $poly = 0x1021;

        foreach (str_split($data) as $ch) {
            $crc ^= (ord($ch) << 8);
            for ($i = 0; $i < 8; $i++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ $poly) : ($crc << 1);
            }
            $crc &= 0xFFFF;
        }

        return strtoupper(str_pad(dechex($crc), 4, "0", STR_PAD_LEFT));
    }


    private static function formatMobile(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if ($digits === null || $digits === "") {
            throw new InvalidArgumentException("Phone number is required.");
        }

        if (strlen($digits) === 13 && substr($digits, 0, 4) === "0066") {
            $local = "0" . substr($digits, 4);
        } elseif (strlen($digits) === 11 && substr($digits, 0, 2) === "66") {
            $local = "0" . substr($digits, 2);
        } elseif (strlen($digits) === 10 && $digits[0] === "0") {
            $local = $digits;
        } else {
            throw new InvalidArgumentException("Phone number must be a valid Thai mobile number.");
        }

        if (strlen($local) !== 10 || $local[0] !== "0") {
            throw new InvalidArgumentException("Phone number must be a valid Thai mobile number.");
        }

        if (!preg_match('/^0[689]\d{8}$/', $local)) {
            throw new InvalidArgumentException("Phone number must be a valid Thai mobile number.");
        }

        return "0066" . substr($local, 1);
    }


    private static function normalizeAmount($amount): ?string
    {
        if ($amount === null) {
            return null;
        }

        if (is_string($amount)) {
            $amount = trim($amount);
            if ($amount === "") {
                return null;
            }
            if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $amount)) {
                throw new InvalidArgumentException("Amount must be a positive number with up to 2 decimal places.");
            }
            $numeric = (float) $amount;
        } elseif (is_int($amount) || is_float($amount)) {
            $numeric = (float) $amount;
            if (!is_finite($numeric)) {
                throw new InvalidArgumentException("Amount must be a finite number.");
            }
        } else {
            throw new InvalidArgumentException("Amount must be numeric.");
        }

        if ($numeric <= 0) {
            throw new InvalidArgumentException("Amount must be greater than zero.");
        }

        return number_format($numeric, 2, ".", "");
    }
}


/* Usage:
echo "<img src='" . PromptPay::generateQR("1234567890", 50, 256) . "' />";
echo "<img src='" . PromptPay::generateQR("1234567890", null, 256) . "' />";
*/