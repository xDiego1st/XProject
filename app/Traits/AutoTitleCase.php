<?php

namespace App\Traits;

trait AutoTitleCase
{
    /**
     * Override setAttribute agar 1 fungsi bisa handle banyak atribut.
     */
    public function setAttribute($key, $value)
    {
        if (
            isset($this->titleCaseAttributes)
            && in_array($key, $this->titleCaseAttributes, true)
            && is_string($value)
        ) {
            $value = $this->smartTitleCase($value);
        }

        return parent::setAttribute($key, $value);
    }

    /**
     * Title Case pintar untuk Bahasa Indonesia + pengecualian.
     */
    protected function smartTitleCase(string $text): string
    {
        // Rapikan spasi
        $text = trim(preg_replace('/\s+/u', ' ', $text ?? ''));

        if ($text === '') {
            return $text;
        }

        // Kata kecil yang biasanya tetap lowercase di tengah judul
        $lowerWords = [
            'dan', 'di', 'ke', 'dari', 'yang', 'untuk', 'pada', 'oleh', 'atau', 'serta',
            'dengan', 'tanpa', 'hingga', 'karena', 'sebagai', 'dalam', 'atas', 'antara',
            'terhadap', 'kepada', 'pada',
        ];

        // Akronim/istilah yang harus tetap UPPERCASE
        $upperWords = [
            'PT', 'CV', 'UD', 'PD', 'RT', 'RW', 'KTP', 'NPWP', 'NIB', 'PBG', 'KRK', 'SLF', 'IMB', 'BSRE',
        ];

        // Delimiter yang memicu kapitalisasi kata berikutnya
        $sentenceBoundaries = '/([\.\!\?\:\;\(\)\[\]\{\}\/\\\\\-–—]\s*|\R)/u';

        // Tokenisasi: kata (\pL untuk huruf unicode, \d angka, include titik/apostrof) vs delimiter
        preg_match_all('/(\p{L}+[\p{L}\p{Mn}\p{Pd}\']*|\d+|[^\p{L}\d]+)/u', $text, $matches);
        $tokens = $matches[0];

        $result = [];
        $capitalizeNext = true; // kapitalisasi token kata pertama

        foreach ($tokens as $token) {
            if ($this->isWord($token)) {
                $word = $token;

                // Jika termasuk daftar UPPER → jadikan UPPER
                if ($this->inArrayCi($word, $upperWords)) {
                    $result[] = mb_strtoupper($word, 'UTF-8');
                }
                // Jika roman numerals → biarkan UPPER
                elseif ($this->isRomanNumeral($word)) {
                    $result[] = mb_strtoupper($word, 'UTF-8');
                } else {
                    // Normalisasi ke lowercase dulu
                    $wLower = mb_strtolower($word, 'UTF-8');

                    if ($capitalizeNext || ! $this->inArrayCi($wLower, $lowerWords)) {
                        // TitleCase per kata gabungan (tangani tanda hubung/apostrof di dalam kata)
                        $result[] = $this->titleCaseCompound($wLower);
                    } else {
                        $result[] = $wLower;
                    }
                }

                // Setelah sebuah "kata", default next = false; akan diubah true kalau ketemu boundary
                $capitalizeNext = false;
            } else {
                // Delimiter: salin apa adanya
                $result[] = $token;

                // Jika delimiter mengandung boundary (.,:,/, -, newline, dsb) → kapitalisasi berikutnya
                if (preg_match($sentenceBoundaries, $token)) {
                    $capitalizeNext = true;
                }
            }
        }

        // Rapikan spasi berulang akibat delimiter
        $out = preg_replace('/\s+/u', ' ', implode('', $result));

        return trim($out);
    }

    /**
     * TitleCase untuk kata majemuk (contoh: "kota–kecamatan", "d'usaha", "citra-land")
     * - Kapitalisasi setiap segmen yang dipisah - – — '
     * - Simpan tanda pemisahnya apa adanya
     */
    protected function titleCaseCompound(string $word): string
    {
        // Pisah berdasarkan tanda hubung em/en hyphen dan apostrof
        preg_match_all('/([\p{L}\p{Mn}\d]+|[\'\-\xE2\x80\x93\xE2\x80\x94])/u', $word, $m);
        $parts = $m[0] ?: [$word];

        foreach ($parts as $i => $part) {
            if ($this->isWord($part)) {
                $parts[$i] = $this->ucfirstUnicode($part);
            }
        }

        return implode('', $parts);
    }

    /** Helper: cek token adalah “kata” (mengandung huruf/angka), bukan delimiter. */
    protected function isWord(string $token): bool
    {
        return (bool) preg_match('/[\p{L}\d]/u', $token);
    }

    /** Helper: case-insensitive in_array untuk UTF-8. */
    protected function inArrayCi(string $needle, array $haystack): bool
    {
        $n = mb_strtolower($needle, 'UTF-8');
        foreach ($haystack as $h) {
            if ($n === mb_strtolower($h, 'UTF-8')) {
                return true;
            }
        }

        return false;
    }

    /** Helper: deteksi ROMAWI sederhana (I,V,X,L,C,D,M). */
    protected function isRomanNumeral(string $s): bool
    {
        return (bool) preg_match('/^(?=[ivxlcdm]+$)i{1,3}|iv|vi{0,3}|ix|x{1,3}|xl|l(x{0,3})?|xc|c{1,3}|cd|d(c{0,3})?|cm|m{1,6}$/i', $s);
    }

    /** Helper: ucfirst untuk Unicode. */
    protected function ucfirstUnicode(string $s): string
    {
        $first = mb_substr($s, 0, 1, 'UTF-8');
        $rest = mb_substr($s, 1, null, 'UTF-8');

        return mb_strtoupper($first, 'UTF-8').$rest;
    }
}
