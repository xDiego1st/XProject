<?php

declare(strict_types=1);

namespace App\Services\DinamisForm;

class DynamicFormRuleParser
{
    /**
     * Memecah string/array rules menjadi daftar token rule tanpa merusak pola regex yang mengandung '|'.
     *
     * @param  string|array<int, mixed>|null  $rules
     * @return array<int, string>
     */
    public static function tokenize(string|array|null $rules): array
    {
        if (empty($rules)) {
            return [];
        }

        if (is_array($rules)) {
            $tokens = [];
            foreach ($rules as $rule) {
                $trimmed = trim((string) $rule);
                if ($trimmed !== '') {
                    $tokens[] = $trimmed;
                }
            }

            return $tokens;
        }

        $input = (string) $rules;
        $tokens = [];
        $length = strlen($input);
        $current = '';
        $inRegex = false;
        $regexDelimiter = null;
        $regexStarted = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $input[$i];

            if ($inRegex) {
                $current .= $char;

                if (! $regexStarted) {
                    $regexDelimiter = $char;
                    $regexStarted = true;

                    continue;
                }

                $prev = $i > 0 ? $input[$i - 1] : '';
                if ($char === $regexDelimiter && $prev !== '\\') {
                    // Consume optional regex modifiers until '|' or end
                    while ($i + 1 < $length && ctype_alpha($input[$i + 1])) {
                        $i++;
                        $current .= $input[$i];
                    }
                    $inRegex = false;
                    $regexDelimiter = null;
                    $regexStarted = false;
                }

                continue;
            }

            if ($char === '|') {
                $trimmed = trim($current);
                if ($trimmed !== '') {
                    $tokens[] = $trimmed;
                }
                $current = '';

                continue;
            }

            $current .= $char;

            if ($current === 'regex:' || str_ends_with(ltrim($current), 'regex:')) {
                $inRegex = true;
                $regexStarted = false;
            }
        }

        $trimmed = trim($current);
        if ($trimmed !== '') {
            $tokens[] = $trimmed;
        }

        return $tokens;
    }

    /**
     * Mem-parsing string / array rules menjadi kumpulan batasan terstruktur.
     *
     * @param  string|array<int, mixed>|null  $rules
     * @return array<string, mixed>
     */
    public static function parse(string|array|null $rules): array
    {
        $result = [
            'is_required' => false,
            'is_nullable' => false,
            'is_numeric' => false,
            'is_integer' => false,
            'is_decimal' => false,
            'decimal' => null,
            'is_string' => false,
            'is_email' => false,
            'is_url' => false,
            'is_accepted' => false,
            'is_boolean' => false,
            'is_unique_in_form' => false,
            'regex' => null,
            'digits' => null,
            'digits_between' => null,
            'min' => null,
            'max' => null,
            'max_size' => null,
            'mimes' => [],
            'in_options' => [],
            'date_constraint' => null, // 'past', 'future', 'any'
            'date_before' => null,
            'date_after' => null,
        ];

        $rulesList = self::tokenize($rules);

        foreach ($rulesList as $rule) {
            if ($rule === 'required') {
                $result['is_required'] = true;
            } elseif ($rule === 'nullable') {
                $result['is_nullable'] = true;
            } elseif ($rule === 'numeric') {
                $result['is_numeric'] = true;
            } elseif ($rule === 'integer') {
                $result['is_numeric'] = true;
                $result['is_integer'] = true;
            } elseif ($rule === 'decimal' || str_starts_with($rule, 'decimal:')) {
                $result['is_numeric'] = true;
                $result['is_decimal'] = true;
                $result['decimal'] = str_contains($rule, ':') ? substr($rule, 8) : '0,4';
            } elseif ($rule === 'string') {
                $result['is_string'] = true;
            } elseif ($rule === 'email') {
                $result['is_email'] = true;
            } elseif ($rule === 'url') {
                $result['is_url'] = true;
            } elseif ($rule === 'accepted') {
                $result['is_accepted'] = true;
            } elseif ($rule === 'boolean') {
                $result['is_boolean'] = true;
            } elseif ($rule === 'unique_in_form') {
                $result['is_unique_in_form'] = true;
            } elseif (str_starts_with($rule, 'regex:')) {
                $result['regex'] = substr($rule, 6);
            } elseif (str_starts_with($rule, 'digits:')) {
                $result['digits'] = (int) substr($rule, 7);
            } elseif (str_starts_with($rule, 'digits_between:')) {
                $parts = explode(',', substr($rule, 15));
                if (count($parts) === 2) {
                    $result['digits_between'] = [(int) $parts[0], (int) $parts[1]];
                }
            } elseif (str_starts_with($rule, 'min:')) {
                $val = substr($rule, 4);
                if (is_numeric($val)) {
                    $result['min'] = str_contains($val, '.') ? (float) $val : (int) $val;
                }
            } elseif (str_starts_with($rule, 'max:')) {
                $val = substr($rule, 4);
                if (is_numeric($val)) {
                    $result['max'] = str_contains($val, '.') ? (float) $val : (int) $val;
                }
            } elseif (str_starts_with($rule, 'max_size:')) {
                $val = substr($rule, 9);
                if (is_numeric($val)) {
                    $result['max_size'] = (int) $val;
                }
            } elseif (str_starts_with($rule, 'mimes:')) {
                $mimes = explode(',', substr($rule, 6));
                $result['mimes'] = array_values(array_filter(array_map('trim', $mimes)));
            } elseif (str_starts_with($rule, 'in:')) {
                $opts = explode(',', substr($rule, 3));
                $result['in_options'] = array_map('trim', $opts);
            } elseif ($rule === 'date' || str_starts_with($rule, 'date_format:')) {
                if (! $result['date_constraint']) {
                    $result['date_constraint'] = 'any';
                }
            } elseif (str_starts_with($rule, 'date_before:')) {
                $result['date_before'] = substr($rule, 12);
                $result['date_constraint'] = 'past';
            } elseif (str_starts_with($rule, 'before:') || str_starts_with($rule, 'before_or_equal:')) {
                $result['date_before'] = str_contains($rule, ':') ? explode(':', $rule, 2)[1] : null;
                $result['date_constraint'] = 'past';
            } elseif (str_starts_with($rule, 'date_after:')) {
                $result['date_after'] = substr($rule, 11);
                $result['date_constraint'] = 'future';
            } elseif (str_starts_with($rule, 'after:') || str_starts_with($rule, 'after_or_equal:')) {
                $result['date_after'] = str_contains($rule, ':') ? explode(':', $rule, 2)[1] : null;
                $result['date_constraint'] = 'future';
            }
        }

        return $result;
    }

    /**
     * Mengonversi token rule Dynamic Form ke rule Laravel Validator standar.
     *
     * @param  string|array<int, mixed>|null  $rules
     * @return array<int, string>
     */
    public static function toLaravelRules(
        string|array|null $rules,
        bool $includeRequired = true,
        bool $forceRequired = false,
        bool $isFileField = false
    ): array {
        $tokens = self::tokenize($rules);
        $compiled = [];
        $hasRequired = false;
        $hasNullable = false;

        foreach ($tokens as $token) {
            if ($token === 'unique_in_form') {
                continue;
            }

            if ($token === 'required') {
                if ($includeRequired) {
                    $compiled[] = 'required';
                    $hasRequired = true;
                }

                continue;
            }

            if ($token === 'nullable') {
                $hasNullable = true;
                $compiled[] = 'nullable';

                continue;
            }

            if ($token === 'decimal') {
                $compiled[] = 'numeric';

                continue;
            }

            if (str_starts_with($token, 'date_before:')) {
                $compiled[] = 'before:'.substr($token, 12);

                continue;
            }

            if (str_starts_with($token, 'date_after:')) {
                $compiled[] = 'after:'.substr($token, 11);

                continue;
            }

            if (str_starts_with($token, 'max_size:')) {
                $compiled[] = 'max:'.substr($token, 9);

                continue;
            }

            if ($token === 'required_with_siblings') {
                continue;
            }

            $compiled[] = $token;
        }

        if ($forceRequired && $includeRequired && ! $hasRequired) {
            array_unshift($compiled, 'required');
            $hasRequired = true;
            $compiled = array_values(array_filter($compiled, static fn (string $r): bool => $r !== 'nullable'));
            $hasNullable = false;
        }

        if (! $hasRequired && ! $hasNullable) {
            array_unshift($compiled, 'nullable');
        }

        if ($isFileField) {
            $hasFileRule = false;
            foreach ($compiled as $r) {
                if ($r === 'file' || $r === 'image') {
                    $hasFileRule = true;
                    break;
                }
            }
            // Note: do not force 'file' when value could be an existing stored file path string unless mimes/max are checked against UploadedFile
            unset($hasFileRule);
        }

        return array_values(array_unique($compiled));
    }
}
