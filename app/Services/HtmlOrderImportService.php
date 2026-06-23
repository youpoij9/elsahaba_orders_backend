<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use Exception;

class HtmlOrderImportService
{
    /**
     * Checks if the HTML file suffers from unrecoverable encoding corruption (U+FFFD).
     */
    public function isFileCorrupted(string $rawHtml): bool
    {
        $textOnly = strip_tags($rawHtml);
        $replacementCount = mb_substr_count($textOnly, "\u{FFFD}");
        $arabicCharCount = preg_match_all('/\p{Arabic}/u', $textOnly);

        // Meaningful text present, but almost none of it is real Arabic,
        // and replacement characters are present -> file is corrupted upstream.
        return $replacementCount > 5 && $arabicCharCount < $replacementCount;
    }

    /**
     * Normalizes Arabic text to improve matching accuracy.
     */
    public function normalizeArabic(string $text): string
    {
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $text); // strip tashkeel
        $text = str_replace('ـ', '', $text);                               // strip tatweel
        $text = preg_replace('/[إأآا]/u', 'ا', $text);                      // unify alef forms
        $text = str_replace('ى', 'ي', $text);                               // unify ya
        $text = str_replace('ة', 'ه', $text);                               // unify ta marbuta
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        return mb_strtolower($text);
    }

    /**
     * Cleans the product name by removing pack size suffixes like '*24'
     */
    public function cleanProductName(string $rawName): string
    {
        // Strip trailing *NN pack suffixes
        $cleanName = preg_replace('/\s*\*\s*\d+\s*$/u', '', $rawName);
        return trim(preg_replace('/\s+/u', ' ', $cleanName));
    }

    /**
     * Main parse function. Takes raw HTML, guards against corruption/encoding issues, 
     * and extracts a list of parsed rows: {raw_name, clean_name, quantity}
     */
    public function parseHtmlReport(string $rawHtml): array
    {
        // 1. Fallback for Windows-1256 if no charset is present
        if (!str_contains($rawHtml, 'charset')) {
            $converted = mb_convert_encoding($rawHtml, 'UTF-8', 'Windows-1256');
            if (!$this->isFileCorrupted($converted)) {
                $rawHtml = $converted;
            }
        }

        // 2. Check for byte-level corruption
        if ($this->isFileCorrupted($rawHtml)) {
            throw new Exception('corrupted_encoding');
        }

        // 3. Parse HTML
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        // Provide charset hint to DOMDocument if missing
        if (!str_contains($rawHtml, '<?xml encoding="UTF-8">')) {
            $rawHtml = '<?xml encoding="UTF-8">' . $rawHtml;
        }
        $dom->loadHTML($rawHtml, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $rows = $xpath->query('//tr');

        if ($rows->length === 0) {
            throw new Exception('no_rows_found');
        }

        // 4. Find column indexes dynamically from the header row
        $nameColIndex     = -1;
        $qtyColIndex      = -1;
        $externalIdColIndex = -1;

        $firstRow = $rows->item(0);
        $cells = $xpath->query('td | th', $firstRow);

        foreach ($cells as $index => $cell) {
            $text = trim($cell->textContent);
            // "كود الصنف" — the external product code column
            if (mb_strpos($text, 'كود') !== false && mb_strpos($text, 'الصنف') !== false) {
                $externalIdColIndex = $index;
            } elseif (mb_strpos($text, 'الصنف') !== false && mb_strpos($text, 'كود') === false && mb_strpos($text, 'كمية') === false) {
                $nameColIndex = $index;
            } elseif (mb_strpos($text, 'الكمية') !== false || mb_strpos($text, 'كمية') !== false) {
                // Ensure it's not "كمية الصنف" which is column 0 and usually blank
                if (mb_strpos($text, 'كمية الصنف') === false) {
                    $qtyColIndex = $index;
                }
            }
        }

        if ($nameColIndex === -1 || $qtyColIndex === -1) {
            // Fallback to strict expected index if headers are slightly off
            // From table: 7 is quantity, 8 is name
            $nameColIndex = 8;
            $qtyColIndex  = 7;
        }

        $parsedItems = [];

        // 5. Extract data rows
        for ($i = 1; $i < $rows->length; $i++) {
            $row   = $rows->item($i);
            $cells = $xpath->query('td', $row);

            if ($cells->length <= max($nameColIndex, $qtyColIndex)) {
                continue;
            }

            // Extract Name
            $rawName = trim(str_replace("\u{00A0}", ' ', $cells->item($nameColIndex)->textContent));
            // Extract Quantity
            $rawQty  = trim(str_replace("\u{00A0}", ' ', $cells->item($qtyColIndex)->textContent));
            // Extract External ID (كود الصنف) if column was found
            $externalId = null;
            if ($externalIdColIndex !== -1 && $cells->length > $externalIdColIndex) {
                $rawCode = trim(str_replace("\u{00A0}", ' ', $cells->item($externalIdColIndex)->textContent));
                if ($rawCode !== '') {
                    $externalId = $rawCode;
                }
            }

            if (empty($rawName) || empty($rawQty)) {
                continue;
            }

            // Parse quantity (could be decimal)
            $quantity = (float) $rawQty;

            if ($quantity <= 0) {
                continue;
            }

            $cleanName = $this->cleanProductName($rawName);

            if (!empty($cleanName)) {
                $parsedItems[] = [
                    'raw_name'    => $rawName,
                    'clean_name'  => $cleanName,
                    'external_id' => $externalId,
                    'quantity'    => $quantity,
                ];
            }
        }

        return $parsedItems;
    }
}
