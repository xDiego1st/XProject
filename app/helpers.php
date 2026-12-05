<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/*
 * Global helpers file with misc functions.
 */
if (! function_exists('app_name')) {
    /**
     * Helper to grab the application name.
     *
     * @return mixed
     */
    function app_name()
    {
        return config('app.name');
    }
}

if (! function_exists('ui_trans')) {
    /**
     * Safely translate structured Laravel keys or human-readable UI strings via JSON dictionaries.
     *
     * Prevents sentences containing periods from colliding with PHP translation group filenames.
     *
     * @param  array<string, mixed>  $replace
     */
    function ui_trans(?string $text, array $replace = []): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        if (! function_exists('app') || ! app()->bound('translator')) {
            return $text;
        }

        $trimmed = trim($text);
        if ($trimmed === '') {
            return $text;
        }

        if (preg_match('/^(auth|pagination|passwords|validation|common|navigation|table|dashboard|profile|errors)\.\s/i', $trimmed) === 1) {
            return $text;
        }

        $translated = __($trimmed, $replace);

        return is_string($translated) ? $translated : $text;
    }
}

if (! function_exists('format_number')) {
    /**
     * Format numbers using locale-appropriate thousand and decimal separators.
     */
    function format_number(int|float|null $number, int $decimals = 0): string
    {
        $numeric = (float) ($number ?? 0);
        $locale = function_exists('app') ? app()->getLocale() : 'id';

        if ($locale === 'en') {
            return number_format($numeric, $decimals, '.', ',');
        }

        return number_format($numeric, $decimals, ',', '.');
    }
}
/*
 *
 * Return Date with weekday
 *
 * ------------------------------------------------------------------------
 */
if (! function_exists('date_today')) {

    /**
     * Return Date with weekday.
     *
     * Carbon Locale will be considered here
     * Example:
     * শুক্রবার, ২৪ জুলাই ২০২০
     * Friday, July 24, 2020
     */
    function date_today()
    {
        $str = \Carbon\Carbon::now()->isoFormat('dddd, LL');

        return $str;
    }
}

if (! function_exists('carbon')) {
    function carbon($time = null)
    {
        return new Carbon($time);
    }
}

if (! function_exists('getTimeHighlightClass')) {
    function getTimeHighlightClass($model)
    {
        // Prioritas pertama: jika soft delete
        if (! is_null($model->deleted_at)) {
            return 'bg-danger-dim text-white';
        }

        // Karena Eloquent otomatis cast ke Carbon
        $diffInMinutes = $model->created_at->diffInMinutes(now());

        // Data sangat baru (≤ 1 menit)
        if ($diffInMinutes <= 1) {
            return 'bg-success-dim';
        }

        // Data baru (≤ 5 menit)
        if ($diffInMinutes <= 5) {
            return 'bg-warning-dim text-black';
        }

        return '';
    }
}
if (! function_exists('convert_date')) {

    /**
     * Return Date with weekday.
     *
     * Carbon Locale will be considered here
     * Example:
     * শুক্রবার, ২৪ জুলাই ২০২০
     * Friday, July 24, 2020
     */
    function convert_date($date)
    {
        $formattedDate =
        Carbon::parse($date)->diffInDays() > 1
            ? Carbon::parse($date)->isoFormat('dddd | D MMMM Y, h:mm a')
            : Carbon::parse($date)->diffForHumans();

        return $formattedDate;
    }
}
if (! function_exists('convert_date2')) {

    /**
     * Return Date with weekday.
     *
     * Carbon Locale will be considered here
     * Example:
     * শুক্রবার, ২৪ জুলাই ২০২০
     * Friday, July 24, 2020
     */
    function convert_date2($date)
    {
        $formattedDate = Carbon::parse($date)->translatedFormat('l, d F Y');

        return $formattedDate;
    }
}
if (! function_exists('convert_date3')) {

    /**
     * Return Date with weekday.
     *
     * Carbon Locale will be considered here
     * Example:
     * শুক্রবার, ২৪ জুলাই ২০২০
     * Friday, July 24, 2020
     */
    function convert_date3($date)
    {
        $formattedDate = Carbon::parse($date)->translatedFormat('d F Y');

        return $formattedDate;
    }
}
if (! function_exists('convert_date4')) {

    /**
     * Return Date with weekday.
     *
     * Carbon Locale will be considered here
     * Example:
     * শুক্রবার, ২৪ জুলাই ২০২০
     * Friday, July 24, 2020
     */
    function convert_date4($date)
    {
        $formattedDate = Carbon::parse($date)->translatedFormat('l, d F Y | H:i');

        return $formattedDate;
    }
}
if (! function_exists('convertPhoneNumber')) {
    function convertPhoneNumber($phoneNumber)
    {
        // Menghapus karakter non-digit
        $phoneNumber = preg_replace('/\D/', '', $phoneNumber);

        // Memastikan nomor dimulai dengan '62' atau '0'
        if (strpos($phoneNumber, '62') === 0) {
            $phoneNumber = '0'.substr($phoneNumber, 2);
        }

        // Memastikan nomor memiliki panjang yang valid
        $length = strlen($phoneNumber);
        if ($length < 11 || $length > 15) {
            return 'Nomor HP tidak valid';
        }

        // Memformat nomor dengan tanda hubung
        // Bagian format akan bervariasi tergantung pada panjang nomor
        $formattedNumber = '';
        if ($length <= 12) {
            $formattedNumber = substr($phoneNumber, 0, 4).'-'.
            substr($phoneNumber, 4, 4).'-'.
            substr($phoneNumber, 8);
        } elseif ($length <= 13) {
            $formattedNumber = substr($phoneNumber, 0, 4).'-'.
            substr($phoneNumber, 4, 4).'-'.
            substr($phoneNumber, 8, 5);
        } elseif ($length <= 15) {
            $formattedNumber = substr($phoneNumber, 0, 4).'-'.
            substr($phoneNumber, 4, 4).'-'.
            substr($phoneNumber, 8, 5).'-'.
            substr($phoneNumber, 13);
        }

        return $formattedNumber;
    }
}

if (! function_exists('convert062')) {
    function convert062($phoneNumber)
    {
        // Menghapus karakter non-digit
        $phoneNumber = preg_replace('/\D/', '', $phoneNumber);

        // Jika dimulai dengan 0, ubah jadi 62
        if (strpos($phoneNumber, '0') === 0) {
            $phoneNumber = '62'.substr($phoneNumber, 1);
        }

        return $phoneNumber;
    }
}

if (! function_exists('formatFileSize')) {
    function formatFileSize($sizeInKB)
    {
        $sizeInBytes = $sizeInKB * 1024;

        if ($sizeInBytes >= 1073741824) {
            return number_format($sizeInBytes / 1073741824, 2).' GB';
        } elseif ($sizeInBytes >= 1048576) {
            return number_format($sizeInBytes / 1048576, 2).' MB';
        } elseif ($sizeInBytes >= 1024) {
            return number_format($sizeInBytes / 1024, 2).' KB';
        } else {
            return $sizeInBytes.' bytes';
        }
    }
}
if (! function_exists('jk')) {
    function jk($jk)
    {
        return $jk == 'L' ? 'Laki-Laki' : 'Perempuan';
    }
}
if (! function_exists('title')) {
    function title($text)
    {
        return Str::title($text);
    }
}

if (! function_exists('terbilang_id')) {
    function terbilang_id($nilai)
    {
        $nilai = abs((float) $nilai);
        $huruf = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        $temp = '';

        if ($nilai < 12) {
            $temp = ' '.$huruf[(int) $nilai];
        } elseif ($nilai < 20) {
            $temp = terbilang_id($nilai - 10).' belas';
        } elseif ($nilai < 100) {
            $temp = terbilang_id($nilai / 10).' puluh'.terbilang_id($nilai % 10);
        } elseif ($nilai < 200) {
            $temp = ' seratus'.terbilang_id($nilai - 100);
        } elseif ($nilai < 1000) {
            $temp = terbilang_id($nilai / 100).' ratus'.terbilang_id($nilai % 100);
        } elseif ($nilai < 2000) {
            $temp = ' seribu'.terbilang_id($nilai - 1000);
        } elseif ($nilai < 1000000) {
            $temp = terbilang_id($nilai / 1000).' ribu'.terbilang_id($nilai % 1000);
        } elseif ($nilai < 1000000000) {
            $temp = terbilang_id($nilai / 1000000).' juta'.terbilang_id($nilai % 1000000);
        } elseif ($nilai < 1000000000000) {
            $temp = terbilang_id($nilai / 1000000000).' milyar'.terbilang_id(fmod($nilai, 1000000000));
        } elseif ($nilai < 1000000000000000) {
            $temp = terbilang_id($nilai / 1000000000000).' trilyun'.terbilang_id(fmod($nilai, 1000000000000));
        }

        return trim(ucwords($temp));
    }
}
