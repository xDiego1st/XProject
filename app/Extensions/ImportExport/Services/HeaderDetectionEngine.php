<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Services;

use App\Extensions\ImportExport\DTO\FieldSchemaRegistry;

class HeaderDetectionEngine
{
    /**
     * @param  array<int, array<string, mixed>>  $rows  Keyed by 1-based row number
     * @return array{
     *     header_row: int,
     *     confidence: int,
     *     requires_confirmation: bool,
     *     candidates: array<int, array{row: int, score: int, non_empty: int, matched_aliases: int, preview: string}>,
     *     headers: array<string, string>,
     *     duplicate_headers: array<int, string>
     * }
     */
    public function detect(array $rows, FieldSchemaRegistry $schema): array
    {
        if ($rows === []) {
            return [
                'header_row' => 1,
                'confidence' => 0,
                'requires_confirmation' => true,
                'candidates' => [],
                'headers' => [],
                'duplicate_headers' => [],
            ];
        }

        $aliasLookup = $this->buildNormalizedAliasSet($schema);
        $maxScanRow = 30;

        $maxRowWidth = 1;
        foreach ($rows as $rowNum => $cells) {
            if ($rowNum > $maxScanRow) {
                break;
            }
            $nonEmpty = $this->countNonEmpty($cells);
            if ($nonEmpty > $maxRowWidth) {
                $maxRowWidth = $nonEmpty;
            }
        }

        $candidates = [];
        $bestRow = (int) array_key_first($rows);
        $bestScore = -1000;

        foreach ($rows as $rowNum => $cells) {
            if ($rowNum > $maxScanRow) {
                break;
            }

            $nonEmptyCells = [];
            foreach ($cells as $col => $val) {
                $s = trim((string) $val);
                if ($s !== '') {
                    $nonEmptyCells[$col] = $s;
                }
            }

            $nonEmptyCount = count($nonEmptyCells);
            if ($nonEmptyCount === 0) {
                continue;
            }

            $score = 0;
            $matchedAliases = 0.0;
            $textLike = 0;
            $dataLike = 0;
            $seenNormalized = [];

            foreach ($nonEmptyCells as $cellText) {
                $norm = $this->normalizeHeaderText($cellText);
                if ($norm !== '') {
                    $seenNormalized[$norm] = true;
                }

                if ($this->looksLikeDataValue($cellText)) {
                    $dataLike++;
                } elseif (mb_strlen($cellText) <= 45) {
                    $textLike++;
                }

                if ($norm !== '' && isset($aliasLookup[$norm])) {
                    $matchedAliases += 1.0;
                } elseif ($norm !== '') {
                    foreach ($aliasLookup as $aliasKey => $_) {
                        if (strlen($aliasKey) >= 4 && (str_contains($norm, $aliasKey) || str_contains($aliasKey, $norm))) {
                            $matchedAliases += 0.5;
                            break;
                        }
                    }
                }
            }

            $widthRatio = $nonEmptyCount / max(1, $maxRowWidth);
            if ($nonEmptyCount === 1 && $maxRowWidth >= 3) {
                $score -= 40;
            } elseif ($nonEmptyCount <= 2 && $maxRowWidth >= 5) {
                $score -= 25;
            } else {
                $score += (int) round($widthRatio * 20);
            }

            $score += (int) round(($textLike / $nonEmptyCount) * 20);
            $score -= (int) round(($dataLike / $nonEmptyCount) * 45);

            $uniqueRatio = count($seenNormalized) / $nonEmptyCount;
            $score += (int) round($uniqueRatio * 12);

            $aliasScore = min(48, (int) round($matchedAliases * 11));
            $score += $aliasScore;

            $nextRow = $rows[$rowNum + 1] ?? null;
            if (is_array($nextRow) && $this->rowLooksLikeData($nextRow)) {
                $score += 12;
            }

            if ($rowNum === 1) {
                $score += 1;
            }

            $boundedScore = max(0, min(100, $score));
            $preview = implode(' | ', array_slice(array_values($nonEmptyCells), 0, 5));

            $candidates[] = [
                'row' => $rowNum,
                'score' => $boundedScore,
                'non_empty' => $nonEmptyCount,
                'matched_aliases' => (int) floor($matchedAliases),
                'preview' => $preview,
            ];

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestRow = $rowNum;
            }
        }

        usort($candidates, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $bestConfidence = 0;
        $bestMatchedAliases = 0;
        foreach ($candidates as $cand) {
            if ($cand['row'] === $bestRow) {
                $bestConfidence = $cand['score'];
                $bestMatchedAliases = $cand['matched_aliases'];
                break;
            }
        }

        if ($bestMatchedAliases === 0) {
            $bestConfidence = min($bestConfidence, 55);
        }

        $extracted = $this->extractHeadersForRow($rows[$bestRow] ?? []);

        return [
            'header_row' => $bestRow,
            'confidence' => $bestConfidence,
            'requires_confirmation' => $bestConfidence < 75,
            'candidates' => array_slice($candidates, 0, 6),
            'headers' => $extracted['headers'],
            'duplicate_headers' => $extracted['duplicates'],
        ];
    }

    /**
     * @param  array<string, mixed>  $rowCells
     * @return array{headers: array<string, string>, duplicates: array<int, string>}
     */
    public function extractHeadersForRow(array $rowCells): array
    {
        $headers = [];
        $seenCounts = [];
        $duplicates = [];

        foreach ($rowCells as $colLetter => $val) {
            $label = trim((string) $val);
            if ($label === '') {
                continue;
            }

            $norm = $this->normalizeHeaderText($label);
            if (isset($seenCounts[$norm])) {
                $seenCounts[$norm]++;
                $disambiguated = "{$label} (Kolom {$colLetter})";
                $headers[$colLetter] = $disambiguated;
                $duplicates[] = $disambiguated;
            } else {
                $seenCounts[$norm] = 1;
                $headers[$colLetter] = $label;
            }
        }

        return [
            'headers' => $headers,
            'duplicates' => $duplicates,
        ];
    }

    public function normalizeHeaderText(string $text): string
    {
        $lower = mb_strtolower(trim($text));
        $clean = preg_replace('/[^a-z0-9\s]/u', ' ', $lower) ?? $lower;

        return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    }

    /**
     * @return array<string, bool>
     */
    private function buildNormalizedAliasSet(FieldSchemaRegistry $schema): array
    {
        $set = [
            'no' => true,
            'nomor' => true,
            'no urut' => true,
        ];

        foreach ($schema->all() as $field) {
            $set[$this->normalizeHeaderText($field->key)] = true;
            $set[$this->normalizeHeaderText($field->label)] = true;
            foreach ($field->aliases as $alias) {
                $norm = $this->normalizeHeaderText($alias);
                if ($norm !== '') {
                    $set[$norm] = true;
                }
            }
        }

        return $set;
    }

    /**
     * @param  array<string, mixed>  $cells
     */
    private function countNonEmpty(array $cells): int
    {
        $count = 0;
        foreach ($cells as $val) {
            if (trim((string) $val) !== '') {
                $count++;
            }
        }

        return $count;
    }

    private function looksLikeDataValue(string $text): bool
    {
        $t = trim($text);
        if ($t === '') {
            return false;
        }

        if (str_contains($t, '@') && str_contains($t, '.')) {
            return true;
        }

        $digits = preg_replace('/[\s\-\+\(\)]/', '', $t) ?? $t;
        if (preg_match('/^\d{5,}$/', $digits)) {
            return true;
        }

        if (preg_match('/^\d{1,4}[\/\-]\d{1,2}[\/\-]\d{1,4}$/', $t)) {
            return true;
        }

        if (mb_strlen($t) > 65) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $rowCells
     */
    private function rowLooksLikeData(array $rowCells): bool
    {
        $hits = 0;
        foreach ($rowCells as $val) {
            $s = trim((string) $val);
            if ($s === '') {
                continue;
            }
            if ($this->looksLikeDataValue($s) || preg_match('/^\d+$/', $s)) {
                $hits++;
            }
        }

        return $hits >= 1;
    }
}
