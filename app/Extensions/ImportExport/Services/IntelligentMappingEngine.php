<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Services;

use App\Extensions\ImportExport\DTO\ColumnProfile;
use App\Extensions\ImportExport\DTO\FieldSchema;
use App\Extensions\ImportExport\DTO\FieldSchemaRegistry;
use App\Extensions\ImportExport\DTO\MappingSuggestion;
use App\Extensions\ImportExport\Enums\FieldDataType;
use App\Extensions\ImportExport\Enums\MappingConfidenceTier;
use App\Extensions\ImportExport\Models\ImportMappingProfileVersion;

class IntelligentMappingEngine
{
    /**
     * Bilingual Indonesian/English synonym dictionary (brand & domain neutral).
     *
     * @var array<string, array<int, string>>
     */
    private const GLOBAL_SYNONYMS = [
        'name' => ['nama', 'nama lengkap', 'full name', 'fullname', 'display name'],
        'username' => ['username', 'user name', 'akun', 'id login', 'login', 'user id'],
        'email' => ['email', 'e mail', 'alamat email', 'surel', 'mail', 'email address'],
        'phone_e164' => ['phone', 'phone number', 'phone_e164', 'mobile', 'hp', 'no hp', 'nomor hp', 'telepon', 'no telp', 'telp', 'handphone', 'whatsapp', 'kontak'],
        'password' => ['password', 'kata sandi', 'sandi', 'pass', 'pwd'],
        'alamat' => ['alamat', 'almt', 'alamat lengkap', 'address', 'domisili'],
        'keterangan_alamat' => ['keterangan alamat', 'catatan alamat', 'address note', 'address details'],
        'status_account' => ['status', 'aktif', 'status aktif', 'status akun', 'is active', 'active', 'account status'],
    ];

    /**
     * @var array<int, string>
     */
    private const NUMBERING_HEADERS = ['no', 'no urut', 'nomor urut', 'urut', 'num', 'number', '#'];

    public function __construct(
        private readonly HeaderDetectionEngine $headerEngine,
    ) {}

    /**
     * @param  array<string, ColumnProfile>  $profiles
     * @return array<string, MappingSuggestion>
     */
    public function suggestMappings(
        array $profiles,
        FieldSchemaRegistry $schema,
        ?ImportMappingProfileVersion $profileVersion = null
    ): array {
        $profileMap = [];
        $versionFingerprint = (string) (($profileVersion?->options ?? [])['schema_fingerprint'] ?? '');
        if ($profileVersion !== null && ($versionFingerprint === '' || $versionFingerprint === $schema->fingerprint())) {
            foreach ((array) $profileVersion->mappings as $item) {
                $nh = (string) ($item['normalized_header'] ?? '');
                if ($nh !== '') {
                    $profileMap[$nh] = $item;
                }
            }
        }

        $autoSkips = [];
        $candidatePairs = [];

        foreach ($profiles as $colLetter => $profile) {
            if ($this->shouldAutoSkipColumn($profile, $profileMap)) {
                $autoSkips[$colLetter] = new MappingSuggestion(
                    columnIndex: $profile->columnIndex,
                    columnLetter: $colLetter,
                    sourceHeader: $profile->rawHeader,
                    normalizedHeader: $profile->normalizedHeader,
                    action: 'SKIP',
                    targetFieldKey: null,
                    suggestedFieldKey: null,
                    confidenceScore: 95,
                    confidenceTier: MappingConfidenceTier::High,
                    matchReason: 'Kolom nomor urut tabel (otomatis dilewati)',
                    inferredType: $profile->inferredType,
                    sampleValues: $profile->sampleValues,
                    warnings: $this->buildProfileWarnings($profile),
                );

                continue;
            }

            if (isset($profileMap[$profile->normalizedHeader]) && ($profileMap[$profile->normalizedHeader]['action'] ?? '') === 'SKIP') {
                $autoSkips[$colLetter] = new MappingSuggestion(
                    columnIndex: $profile->columnIndex,
                    columnLetter: $colLetter,
                    sourceHeader: $profile->rawHeader,
                    normalizedHeader: $profile->normalizedHeader,
                    action: 'SKIP',
                    targetFieldKey: null,
                    suggestedFieldKey: null,
                    confidenceScore: 98,
                    confidenceTier: MappingConfidenceTier::High,
                    matchReason: 'Mapping Profile (Dilewati)',
                    inferredType: $profile->inferredType,
                    sampleValues: $profile->sampleValues,
                    warnings: $this->buildProfileWarnings($profile),
                );

                continue;
            }

            foreach ($schema->all() as $field) {
                $eval = $this->evaluateColumnToField($profile, $field, $profileMap);
                if ($eval['score'] > 0) {
                    $candidatePairs[] = [
                        'col' => $colLetter,
                        'field' => $field->key,
                        'score' => $eval['score'],
                        'reason' => $eval['reason'],
                    ];
                }
            }
        }

        usort($candidatePairs, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $assignedCol = [];
        $assignedField = [];
        $bestFallbackByCol = [];

        foreach ($candidatePairs as $pair) {
            $col = $pair['col'];
            $fieldKey = $pair['field'];

            if (! isset($bestFallbackByCol[$col])) {
                $bestFallbackByCol[$col] = $pair;
            }

            if (isset($assignedCol[$col]) || isset($assignedField[$fieldKey])) {
                continue;
            }

            if ($pair['score'] >= 70) {
                $assignedCol[$col] = $pair;
                $assignedField[$fieldKey] = true;
            }
        }

        $suggestions = [];
        foreach ($profiles as $colLetter => $profile) {
            if (isset($autoSkips[$colLetter])) {
                $suggestions[$colLetter] = $autoSkips[$colLetter];

                continue;
            }

            if (isset($assignedCol[$colLetter])) {
                $picked = $assignedCol[$colLetter];
                $score = (int) $picked['score'];
                $suggestions[$colLetter] = new MappingSuggestion(
                    columnIndex: $profile->columnIndex,
                    columnLetter: $colLetter,
                    sourceHeader: $profile->rawHeader,
                    normalizedHeader: $profile->normalizedHeader,
                    action: 'MAP',
                    targetFieldKey: $picked['field'],
                    suggestedFieldKey: $picked['field'],
                    confidenceScore: $score,
                    confidenceTier: MappingConfidenceTier::fromScore($score, true),
                    matchReason: $picked['reason'],
                    inferredType: $profile->inferredType,
                    sampleValues: $profile->sampleValues,
                    warnings: $this->buildProfileWarnings($profile),
                );

                continue;
            }

            $fallback = $bestFallbackByCol[$colLetter] ?? null;
            $lowScore = $fallback !== null ? min(69, (int) $fallback['score']) : 0;

            $suggestions[$colLetter] = new MappingSuggestion(
                columnIndex: $profile->columnIndex,
                columnLetter: $colLetter,
                sourceHeader: $profile->rawHeader,
                normalizedHeader: $profile->normalizedHeader,
                action: 'SKIP',
                targetFieldKey: null,
                suggestedFieldKey: $lowScore >= 35 ? $fallback['field'] : null,
                confidenceScore: $lowScore,
                confidenceTier: $lowScore >= 35 ? MappingConfidenceTier::Low : MappingConfidenceTier::Unmapped,
                matchReason: $lowScore >= 35
                    ? ($fallback['reason'].' (Butuh pilihan manual)')
                    : 'Tidak dikenali secara otomatis',
                inferredType: $profile->inferredType,
                sampleValues: $profile->sampleValues,
                warnings: $this->buildProfileWarnings($profile),
            );
        }

        return $suggestions;
    }

    /**
     * @param  array<string, array<string, mixed>>  $profileMap
     * @return array{score: int, reason: string}
     */
    private function evaluateColumnToField(ColumnProfile $profile, FieldSchema $field, array $profileMap): array
    {
        $normHeader = $profile->normalizedHeader;
        $rawLower = mb_strtolower(trim($profile->rawHeader));
        $expandedHeader = $this->expandAbbreviations($normHeader);

        $score = 0;
        $reason = '';

        if (isset($profileMap[$normHeader]) && ($profileMap[$normHeader]['target_field_key'] ?? null) === $field->key) {
            $score = 99;
            $reason = 'Mapping Profile tersimpan';
        }

        if ($score === 0) {
            $exactCandidates = array_merge([$field->key, $field->label], $field->aliases);
            foreach ($exactCandidates as $cand) {
                if ($rawLower === mb_strtolower(trim($cand))) {
                    $score = 99;
                    $reason = "Exact match: {$cand}";
                    break;
                }
            }
        }

        if ($score === 0) {
            $normCandidates = array_map(
                fn (string $c): string => $this->headerEngine->normalizeHeaderText($c),
                array_merge([$field->key, $field->label], $field->aliases)
            );
            foreach ($normCandidates as $cand) {
                if ($cand !== '' && ($normHeader === $cand || $expandedHeader === $cand)) {
                    $score = 96;
                    $reason = "Normalized alias: {$cand}";
                    break;
                }
            }
        }

        if ($score === 0) {
            $dict = self::GLOBAL_SYNONYMS[$field->key] ?? [];
            foreach ($dict as $syn) {
                $normSyn = $this->headerEngine->normalizeHeaderText($syn);
                if ($normSyn !== '' && ($normHeader === $normSyn || $expandedHeader === $normSyn)) {
                    $score = 93;
                    $reason = "Sinonim kamus: {$syn}";
                    break;
                }
            }
        }

        if ($score === 0) {
            $allTerms = array_unique(array_filter(array_map(
                fn (string $t): string => $this->headerEngine->normalizeHeaderText($t),
                array_merge([$field->key, $field->label], $field->aliases, self::GLOBAL_SYNONYMS[$field->key] ?? [])
            )));

            $headerTokens = array_values(array_filter(explode(' ', $expandedHeader)));
            $bestTokenScore = 0.0;
            $bestTerm = '';

            foreach ($allTerms as $term) {
                $termTokens = array_values(array_filter(explode(' ', $this->expandAbbreviations($term))));
                if ($headerTokens === [] || $termTokens === []) {
                    continue;
                }

                $intersect = count(array_intersect($headerTokens, $termTokens));
                if ($intersect === 0) {
                    continue;
                }

                $union = count(array_unique(array_merge($headerTokens, $termTokens)));
                $jaccard = $intersect / max(1, $union);
                $contain = $intersect / min(count($headerTokens), count($termTokens));
                $blended = ($jaccard * 0.65) + ($contain * 0.35);

                if ($blended > $bestTokenScore) {
                    $bestTokenScore = $blended;
                    $bestTerm = $term;
                }
            }

            if ($bestTokenScore >= 0.65) {
                $score = (int) min(89, max(76, round($bestTokenScore * 92)));
                $reason = "Kemiripan token: {$bestTerm} ({$score}%)";
            }
        }

        if ($score === 0 && strlen($normHeader) >= 4) {
            $allTerms = array_unique(array_filter(array_map(
                fn (string $t): string => $this->headerEngine->normalizeHeaderText($t),
                array_merge([$field->label], $field->aliases, self::GLOBAL_SYNONYMS[$field->key] ?? [])
            )));

            $bestPct = 0.0;
            $bestTerm = '';
            foreach ($allTerms as $term) {
                if (strlen($term) < 4) {
                    continue;
                }
                similar_text($normHeader, $term, $pct);
                if ($pct > $bestPct) {
                    $bestPct = $pct;
                    $bestTerm = $term;
                }
            }

            if ($bestPct >= 78.0) {
                $score = (int) min(85, max(70, round($bestPct * 0.92)));
                $reason = "Fuzzy header: {$bestTerm} (".round($bestPct).'%)';
            }
        }

        return $this->applyDataTypeGate($profile, $field, $score, $reason);
    }

    /**
     * @return array{score: int, reason: string}
     */
    private function applyDataTypeGate(ColumnProfile $profile, FieldSchema $field, int $score, string $reason): array
    {
        $inferred = $profile->inferredType;

        if ($inferred === 'phone_e164' && in_array($field->type, [FieldDataType::Email, FieldDataType::Date], true)) {
            return ['score' => min($score, 30), 'reason' => 'Diblokir: pola nomor telepon tidak cocok dengan tipe field'];
        }

        if ($inferred === 'email' && $field->type !== FieldDataType::Email && $field->key !== 'username') {
            return ['score' => min($score, 40), 'reason' => 'Diblokir: pola nilai berupa alamat email'];
        }

        if (in_array($profile->normalizedHeader, ['nomor', 'no', 'id', 'angka', 'kode'], true) && $score > 0) {
            if ($inferred === 'phone_e164' && $field->type === FieldDataType::Phone) {
                return ['score' => 76, 'reason' => 'Deteksi pola data nomor telepon (konfirmasi)'];
            }

            return ['score' => min($score, 45), 'reason' => 'Header terlalu umum; pilih field tujuan secara manual'];
        }

        if ($score > 0) {
            $aligned = match ($field->type) {
                FieldDataType::Phone => $inferred === 'phone_e164',
                FieldDataType::Email => $inferred === 'email',
                FieldDataType::Date => $inferred === 'date',
                FieldDataType::Boolean => $inferred === 'boolean',
                FieldDataType::Integer => $inferred === 'integer',
                default => false,
            };

            if ($aligned) {
                $score = min(100, $score + 3);
                $reason .= ' + pola data cocok';
            }
        } elseif ($score === 0) {
            if ($inferred === 'email' && $field->type === FieldDataType::Email) {
                return ['score' => 62, 'reason' => 'Pola data menyerupai Email'];
            }
            if ($inferred === 'phone_e164' && $field->type === FieldDataType::Phone) {
                return ['score' => 58, 'reason' => 'Pola data menyerupai Nomor Telepon'];
            }
        }

        return ['score' => $score, 'reason' => $reason];
    }

    /**
     * @param  array<string, array<string, mixed>>  $profileMap
     */
    private function shouldAutoSkipColumn(ColumnProfile $profile, array $profileMap): bool
    {
        if (isset($profileMap[$profile->normalizedHeader])) {
            return false;
        }

        if (in_array($profile->normalizedHeader, self::NUMBERING_HEADERS, true)
            && ($profile->isSequentialNumber || $profile->inferredType === 'integer')) {
            return true;
        }

        return false;
    }

    private function expandAbbreviations(string $norm): string
    {
        $map = [
            'nm' => 'nama',
            'nmr' => 'nomor',
            'no' => 'nomor',
            'almt' => 'alamat',
            'telp' => 'telepon',
            'tlp' => 'telepon',
            'hp' => 'handphone',
            'wa' => 'whatsapp',
            'kd' => 'kode',
        ];

        $tokens = array_filter(explode(' ', $norm));
        $expanded = array_map(static fn (string $t): string => $map[$t] ?? $t, $tokens);

        return implode(' ', $expanded);
    }

    /**
     * @return array<int, string>
     */
    private function buildProfileWarnings(ColumnProfile $profile): array
    {
        $warnings = [];
        if ($profile->hasScientificNotationWarning) {
            $warnings[] = 'Terdeteksi format notasi ilmiah Excel yang berpotensi memotong digit angka.';
        }
        if ($profile->hasFormulaErrors) {
            $warnings[] = 'Kolom mengandung error formula spreadsheet (#REF!/#N/A/#VALUE!).';
        }
        if ($profile->isHiddenColumn) {
            $warnings[] = 'Kolom ini tersembunyi (hidden) di file spreadsheet asli.';
        }

        return $warnings;
    }
}
