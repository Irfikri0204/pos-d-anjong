<?php

namespace App\Support;

use Picqer\Barcode\BarcodeGenerator;
use Picqer\Barcode\BarcodeGeneratorPNG;
use Picqer\Barcode\BarcodeGeneratorSVG;

/**
 * Render gambar barcode: EAN-13 bila kodenya EAN-13 valid, selain itu Code 128.
 */
class Barcode
{
    public static function type(string $code): string
    {
        return ProductCode::isValidEan13($code) ? BarcodeGenerator::TYPE_EAN_13 : BarcodeGenerator::TYPE_CODE_128;
    }

    public static function svg(string $code, float $widthFactor = 2, float $height = 60): string
    {
        return (new BarcodeGeneratorSVG)->getBarcode($code, self::type($code), $widthFactor, $height);
    }

    /**
     * PNG sebagai data URI (dipakai di PDF dompdf).
     */
    public static function pngDataUri(string $code, int $widthFactor = 2, int $height = 50): string
    {
        $png = (new BarcodeGeneratorPNG)->getBarcode($code, self::type($code), $widthFactor, $height);

        return 'data:image/png;base64,'.base64_encode($png);
    }
}
