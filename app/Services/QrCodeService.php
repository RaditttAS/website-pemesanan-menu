<?php

namespace App\Services;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

class QrCodeService
{
    public function token(): string
    {
        return bin2hex(random_bytes(16));
    }

    public function svg(string $data): string
    {
        $qrCode = QrCode::create($data)
            ->setSize(240)
            ->setMargin(8)
            ->setForegroundColor(new Color(31, 58, 54))
            ->setBackgroundColor(new Color(255, 255, 255));

        return (new SvgWriter())->write($qrCode)->getString();
    }
}
