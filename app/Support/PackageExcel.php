<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Reads and writes the package workbook (.xlsx = ZIP of XML files)
 * using only PHP's zip and SimpleXML extensions. No database code here.
 */
class PackageExcel
{
    private const MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const MAX_PART = 20 * 1024 * 1024;
    private const NUMERIC = ['days', 'nights', 'default_price', 'price', 'day_number', 'booking_cutoff_days'];

    public const SHEETS = [
        'Packages' => [
            'package_code', 'slug', 'title', 'category', 'subcategory', 'objective', 'location', 'days', 'nights',
            'default_price', 'tagline', 'short_description', 'overview', 'treatment_note',
            'is_featured', 'is_senior_friendly', 'booking_cutoff_days',
        ],
        'Tiers'       => ['package_code', 'name', 'price', 'description', 'highlights'],
        'Itineraries' => ['package_code', 'tier', 'day_number', 'title', 'description'],
        'Inclusions'  => ['package_code', 'tier', 'type', 'item'],
        'Seasons'     => ['package_code', 'name', 'start_date', 'end_date', 'price', 'booking_cutoff_days'],
        'Facts'       => ['package_code', 'label', 'value'],
        'GoodToKnow'  => ['package_code', 'title', 'text'],
    ];

    private const HELP = [
        'Add one row per package in the Packages sheet. package_code links the other sheets to it (any short code, e.g. NEW-1).',
        'slug: leave empty for a new package. Do not change it in an exported file.',
        'category, subcategory, objective: copy the names from the Lists sheet.',
        'Travel packages: add Tiers, and fill the tier column in Itineraries and Inclusions.',
        'Other categories: leave Tiers and the tier column empty.',
        'Inclusions type: included or excluded. Dates: YYYY-MM-DD. Yes/no columns: yes or no.',
        'Tier highlights: one per line in the same cell (Alt+Enter).',
        'Importing an existing package replaces its tiers, itinerary, inclusions, seasons and facts with the rows in this file.',
        'Images are not part of this file. Add them on the package edit page. Every imported package is saved as Draft (unpublished). Publish it after checking.',
    ];

    /**
     * @param array<string, list<array>> $sheets rows per sheet, keyed by column name
     * @param list<array{0:string,1:string}> $categories [category, subcategory]
     * @param list<string> $objectives
     */
    public function write(string $path, array $sheets, array $categories, array $objectives): void
    {
        $tables = ['Instructions' => $this->sheetXml(array_map(fn ($line) => [$line], self::HELP), 120, false)];

        foreach (self::SHEETS as $name => $columns) {
            $rows = [$columns];
            foreach ($sheets[$name] ?? [] as $row) {
                $rows[] = array_map(fn ($column) => $row[$column] ?? null, $columns);
            }
            $tables[$name] = $this->sheetXml($rows, 22, true);
        }

        $lists = [['category', 'subcategory', 'objective']];
        for ($i = 0; $i < max(count($categories), count($objectives)); $i++) {
            $lists[] = [$categories[$i][0] ?? null, $categories[$i][1] ?? null, $objectives[$i] ?? null];
        }
        $tables['Lists'] = $this->sheetXml($lists, 30, true);

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the Excel file.');
        }

        $types = $book = $rels = '';
        $id = 0;
        foreach ($tables as $name => $xml) {
            $id++;
            $zip->addFromString("xl/worksheets/sheet{$id}.xml", $xml);
            $types .= '<Override PartName="/xl/worksheets/sheet' . $id . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $book .= '<sheet name="' . $name . '" sheetId="' . $id . '" r:id="rId' . $id . '"/>';
            $rels .= '<Relationship Id="rId' . $id . '" Type="' . self::REL . '/worksheet" Target="worksheets/sheet' . $id . '.xml"/>';
        }
        $rels .= '<Relationship Id="rId' . ($id + 1) . '" Type="' . self::REL . '/styles" Target="styles.xml"/>';

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $package = 'http://schemas.openxmlformats.org/package/2006';

        $zip->addFromString('[Content_Types].xml', $xml . '<Types xmlns="' . $package . '/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $types . '</Types>');
        $zip->addFromString('_rels/.rels', $xml . '<Relationships xmlns="' . $package . '/relationships">'
            . '<Relationship Id="rId1" Type="' . self::REL . '/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', $xml . '<workbook xmlns="' . self::MAIN . '" xmlns:r="' . self::REL . '"><sheets>' . $book . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $xml . '<Relationships xmlns="' . $package . '/relationships">' . $rels . '</Relationships>');
        // Style 0 = normal, style 1 = bold header
        $zip->addFromString('xl/styles.xml', $xml . '<styleSheet xmlns="' . self::MAIN . '">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');

        if (! $zip->close()) {
            throw new RuntimeException('Could not save the Excel file.');
        }
    }

    private function sheetXml(array $rows, int $width, bool $header): string
    {
        $data = '';
        foreach ($rows as $r => $row) {
            $data .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($row) as $c => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $cell = 'r="' . $this->letter($c) . ($r + 1) . '"' . ($header && $r === 0 ? ' s="1"' : '');

                if (is_int($value) || is_float($value)) {
                    $data .= "<c {$cell}><v>{$value}</v></c>";
                    continue;
                }
                // Text is stored as text, so "=..." is never run as a formula.
                $text = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value);
                $text = htmlspecialchars(str_replace("\r", '', (string) $text), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $data .= "<c {$cell} t=\"inlineStr\"><is><t xml:space=\"preserve\">{$text}</t></is></c>";
            }
            $data .= '</row>';
        }

        $columns = max(array_map('count', $rows));
        $freeze = $header
            ? '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" state="frozen"/></sheetView></sheetViews>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="' . self::MAIN . '">' . $freeze
            . '<cols><col min="1" max="' . $columns . '" width="' . $width . '" customWidth="1"/></cols>'
            . '<sheetData>' . $data . '</sheetData></worksheet>';
    }

    private function letter(int $index): string
    {
        $letter = '';
        for ($index++; $index > 0; $index = intdiv($index - 1, 26)) {
            $letter = chr(65 + ($index - 1) % 26) . $letter;
        }

        return $letter;
    }

    /** @return array<string, list<array>> rows per sheet; '_row' is the Excel row number */
    public function read(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('The file could not be read as an Excel (.xlsx) file.');
        }

        try {
            $targets = [];
            foreach ($this->part($zip, 'xl/_rels/workbook.xml.rels')->children() as $rel) {
                $target = (string) $rel['Target'];
                $targets[(string) $rel['Id']] = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . $target;
            }

            $paths = [];
            foreach ($this->part($zip, 'xl/workbook.xml')->children(self::MAIN)->sheets->sheet as $sheet) {
                $id = (string) $sheet->attributes(self::REL)['id'];
                $paths[(string) $sheet->attributes()['name']] = $targets[$id] ?? '';
            }

            $strings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                foreach ($this->part($zip, 'xl/sharedStrings.xml')->children(self::MAIN)->si as $item) {
                    $strings[] = $this->text($item);
                }
            }

            $result = [];
            foreach (self::SHEETS as $name => $columns) {
                if (! isset($paths[$name])) {
                    throw new RuntimeException("Sheet '{$name}' is missing. Start from the template.");
                }
                $result[$name] = $this->rows($this->part($zip, $paths[$name]), $strings, $name, $columns);
            }

            return $result;
        } finally {
            $zip->close();
        }
    }

    private function part(ZipArchive $zip, string $name): SimpleXMLElement
    {
        $stat = $zip->statName($name);
        if (! $stat || $stat['size'] > self::MAX_PART) {
            throw new RuntimeException('The Excel file is damaged or too large.');
        }

        $xml = simplexml_load_string((string) $zip->getFromName($name), SimpleXMLElement::class, LIBXML_NONET);
        if ($xml === false) {
            throw new RuntimeException('The Excel file is damaged.');
        }

        return $xml;
    }

    /** Text of a cell or shared string, which may be split into formatted runs. */
    private function text(SimpleXMLElement $node): string
    {
        $main = $node->children(self::MAIN);
        $text = (string) $main->t;
        foreach ($main->r as $run) {
            $text .= (string) $run->children(self::MAIN)->t;
        }

        return $text;
    }

    private function rows(SimpleXMLElement $sheet, array $strings, string $name, array $columns): array
    {
        $header = null;
        $rows = [];
        $number = 0;

        foreach ($sheet->children(self::MAIN)->sheetData->row as $row) {
            $number = (int) ($row->attributes()['r'] ?? $number + 1);

            $cells = [];
            $index = 0;
            foreach ($row->children(self::MAIN)->c as $cell) {
                $attributes = $cell->attributes();
                // Empty cells are left out of the file, so the position comes from the reference (e.g. "C5").
                if (preg_match('/^[A-Z]+/', (string) $attributes['r'], $match)) {
                    $index = 0;
                    foreach (str_split($match[0]) as $char) {
                        $index = $index * 26 + ord($char) - 64;
                    }
                    $index--;
                }
                $value = (string) $cell->children(self::MAIN)->v;
                $cells[$index++] = trim(match ((string) $attributes['t']) {
                    's' => $strings[(int) $value] ?? '',
                    'inlineStr' => $this->text($cell->children(self::MAIN)->is),
                    default => $value,
                });
            }

            if ($header === null) {
                $header = array_map('strtolower', $cells);
                $missing = array_diff($columns, $header);
                if ($number !== 1 || $missing) {
                    throw new RuntimeException("Sheet '{$name}': the first row must contain the template's column names.");
                }
                continue;
            }

            $item = [];
            foreach ($columns as $column) {
                $value = $cells[array_search($column, $header, true)] ?? '';
                // Excel stores a typed date as the number of days since 1899-12-30.
                if (str_ends_with($column, '_date') && is_numeric($value)) {
                    $value = gmdate('Y-m-d', ((int) $value - 25569) * 86400);
                }
                if ($value !== '' && in_array($column, self::NUMERIC, true) && is_numeric($value)) {
                    $value += 0;
                }
                $item[$column] = $value === '' ? null : $value;
            }
            if (array_filter($item, fn ($v) => $v !== null)) {
                $rows[] = $item + ['_row' => $number];
            }
        }

        if ($header === null) {
            throw new RuntimeException("Sheet '{$name}' is empty.");
        }

        return $rows;
    }
}
