<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCode
{
    public function svg(string $text, int $size = 300): string
    {
        $size = max(100, min($size, 1000));
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));

        return $writer->writeString($text);
    }

    /** SVG without the XML declaration, for embedding inline in HTML. */
    public function inline(string $text, int $size = 220): string
    {
        return preg_replace('/^<\?xml[^>]*\?>\s*/', '', $this->svg($text, $size));
    }
}
