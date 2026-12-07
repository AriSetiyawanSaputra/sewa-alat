<?php

namespace App\Services;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeGeneratorService
{
    /**
     * Generate a crisp vector SVG QR Code for the given payload (e.g. kode_aset).
     */
    public function generateRawSvg(string $payload, int $size = 160, int $margin = 1): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(
                $size,
                $margin,
                null,
                null,
                Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(0, 0, 0)),
            ),
            new SvgImageBackEnd,
        );

        return (new Writer($renderer))->writeString($payload);
    }

    /**
     * Generate a base64 SVG data URI compatible with DomPDF <img> rendering.
     */
    public function generateBase64Svg(string $payload, int $size = 160, int $margin = 1): string
    {
        $svg = $this->generateRawSvg($payload, $size, $margin);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
