<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class ThreeDigit implements Rule
{
    public function passes($attribute, $value)
    {
        // Validasi agar nilai terdiri dari 3 digit angka
        return preg_match('/^\d{3}$/', $value);
    }

    public function message()
    {
        return ':attribute harus terdiri dari 3 digit angka, contoh: 001, 002, 010, dst.';
    }
}
