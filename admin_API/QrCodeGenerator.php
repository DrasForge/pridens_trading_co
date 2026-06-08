<?php

/**
 * QrCodeGenerator.php
 */
class QrCodeGenerator
{
    public static function generatePng(string $data, int $scale = 6, int $margin = 2): string|false
    {
        // Prefer the external API — it produces standards-compliant QR codes
        $png = self::generateWithCurl($data, ($scale * 25));
        if ($png) return $png;

        // Fallback to native GD only if cURL is unavailable
        if (extension_loaded('gd')) {
            return self::generateWithGd($data, $scale, $margin);
        }

        return false;
    }

    private static function generateWithGd(string $data, int $scale, int $margin): string|false
    {
        $matrix = self::buildQrMatrix($data);
        if (!$matrix) return false;

        $size = count($matrix);
        $imgSize = ($size + $margin * 2) * $scale;

        $img = imagecreatetruecolor($imgSize, $imgSize);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefill($img, 0, 0, $white);

        foreach ($matrix as $r => $row) {
            foreach ($row as $c => $val) {
                if ($val) {
                    $px = ($c + $margin) * $scale;
                    $py = ($r + $margin) * $scale;
                    imagefilledrectangle($img, $px, $py, $px + $scale - 1, $py + $scale - 1, $black);
                }
            }
        }

        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);
        return $png;
    }

    private static function generateWithCurl(string $data, int $pixelSize): string|false
    {
        $url = 'https://api.qrserver.com/v1/create-qr-code/?' . http_build_query([
            'size' => $pixelSize . 'x' . $pixelSize,
            'data' => $data,
            'margin' => 4,
            'format' => 'png'
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response && $httpCode === 200 && substr($response, 0, 4) === "\x89PNG") {
            return $response;
        }
        return false;
    }

    private static array $exp = [];
    private static array $log = [];

    private static function initGF(): void {
        if (!empty(self::$exp)) return;
        $x = 1;
        for ($i = 0; $i < 256; $i++) {
            self::$exp[$i] = $x; self::$log[$x] = $i;
            $x <<= 1; if ($x & 0x100) $x ^= 0x11D;
        }
        self::$exp[255] = self::$exp[0];
    }

    private static function gfMul($a, $b) {
        if ($a === 0 || $b === 0) return 0;
        return self::$exp[(self::$log[$a] + self::$log[$b]) % 255];
    }

    private static function rsPolynomial($n) {
        self::initGF();
        $p = [1];
        for ($i = 0; $i < $n; $i++) {
            $a = self::$exp[$i]; $q = array_fill(0, count($p) + 1, 0);
            foreach ($p as $j => $v) { $q[$j] ^= $v; $q[$j + 1] ^= self::gfMul($v, $a); }
            $p = $q;
        }
        return array_slice($p, 0, -1, true);
    }

    private static function computeRS($data, $nec) {
        self::initGF();
        $gen = self::rsPolynomial($nec);
        $res = array_merge($data, array_fill(0, $nec, 0));
        foreach ($data as $i => $_) {
            $c = $res[$i];
            if ($c !== 0) { foreach ($gen as $j => $g) { $res[$i + $j + 1] ^= self::gfMul($g, $c); } }
        }
        return array_slice($res, count($data));
    }

    private static function buildQrMatrix(string $data): ?array
    {
        $bytes = array_values(unpack('C*', $data));
        $len = count($bytes);
        $v = ($len <= 13) ? 1 : (($len <= 22) ? 2 : (($len <= 34) ? 3 : (($len <= 48) ? 4 : 5)));
        $params = [1=>[21,16,10,1], 2=>[25,28,16,1], 3=>[29,44,26,1], 4=>[33,64,36,2], 5=>[37,86,48,2]];
        [$modules, $dataCW, $ecCW, $ecBlocks] = $params[$v];

        $bits = '0100' . sprintf('%08b', $len);
        foreach ($bytes as $b) $bits .= sprintf('%08b', $b);
        $bits .= str_repeat('0', min(4, $dataCW * 8 - strlen($bits)));
        if (strlen($bits) % 8) $bits .= str_repeat('0', 8 - (strlen($bits) % 8));
        $pads = ['11101100', '00010001']; $pi = 0;
        while (strlen($bits) < $dataCW * 8) $bits .= $pads[$pi++ % 2];

        $codewords = [];
        for ($i = 0; $i < $dataCW; $i++) $codewords[] = bindec(substr($bits, $i * 8, 8));
        $perB = (int)($dataCW / $ecBlocks); $ecB = (int)($ecCW / $ecBlocks);
        $allEC = [];
        for ($b = 0; $b < $ecBlocks; $b++) $allEC = array_merge($allEC, self::computeRS(array_slice($codewords, $b * $perB, $perB), $ecB));
        $final = array_merge($codewords, $allEC);

        $size = $modules;
        $matrix = array_fill(0, $size, array_fill(0, $size, -1));
        $res = array_fill(0, $size, array_fill(0, $size, false));

        $set = function($r, $c, $v) use (&$matrix, &$res, $size) {
            if ($r>=0 && $c>=0 && $r<$size && $c<$size) { $matrix[$r][$c] = $v?1:0; $res[$r][$c] = true; }
        };

        $finder = function($r, $c) use ($set) {
            for ($dr=-1;$dr<=7;$dr++) for ($dc=-1;$dc<=7;$dc++) {
                $isF = $dr>=0 && $dr<=6 && $dc>=0 && $dc<=6;
                $isB = $isF && ($dr==0 || $dr==6 || $dc==0 || $dc==6 || ($dr>=2 && $dr<=4 && $dc>=2 && $dc<=4));
                $set($r+$dr, $c+$dc, $isB);
            }
        };
        $finder(0,0); $finder(0,$size-7); $finder($size-7,0);
        for ($i=8;$i<$size-8;$i++) { $set(6,$i,$i%2==0); $set($i,6,$i%2==0); }
        
        $dataBits = ''; foreach ($final as $cw) $dataBits .= sprintf('%08b', $cw);
        $bitIdx = 0; $up = true; $col = $size-1;
        while ($col > 0) {
            if ($col == 6) $col--;
            for ($s=0;$s<$size;$s++) {
                $r = $up?($size-1-$s):$s;
                foreach ([0,1] as $d) {
                    $c = $col-$d;
                    if (!$res[$r][$c]) $matrix[$r][$c] = ($bitIdx < strlen($dataBits)) ? (int)$dataBits[$bitIdx++] : 0;
                }
            }
            $up = !$up; $col -= 2;
        }
        for ($r=0;$r<$size;$r++) for ($c=0;$c<$size;$c++) if (!$res[$r][$c] && ($r+$c)%2==0) $matrix[$r][$c] ^= 1;
        return $matrix;
    }
}