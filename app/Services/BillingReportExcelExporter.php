<?php

namespace App\Services;

use App\Models\Invoice;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class BillingReportExcelExporter
{
    public function export(array $report, Collection $invoices): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión PHP ZIP es necesaria para exportar Excel.');
        }

        $rates = $report['taxes'];
        $summaryRows = $this->summaryRows($report, $rates);
        $detailRows = $this->detailRows($report, $invoices, $rates);
        $summaryLastColumn = $this->columnName(count($rates) * 3 + 2);
        $detailLastColumn = $this->columnName(count($rates) * 2 + 13);

        $path = tempnam(sys_get_temp_dir(), 'billing-report-');
        if ($path === false) {
            throw new RuntimeException('No se pudo preparar el archivo Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            @unlink($path);
            throw new RuntimeException('No se pudo crear el archivo Excel.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelationshipsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationshipsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $summaryMerges = ['A1:' . $summaryLastColumn . '1', 'A2:A3'];
        $column = 2;
        foreach ($rates as $_tax) {
            $start = $this->columnName($column);
            $end = $this->columnName($column + 2);
            $summaryMerges[] = $start . '2:' . $end . '2';
            $column += 3;
        }
        $summaryMerges[] = $summaryLastColumn . '2:' . $summaryLastColumn . '3';

        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            $this->worksheetXml($summaryRows, $summaryMerges, 3, $summaryLastColumn, false, true),
        );
        $zip->addFromString(
            'xl/worksheets/sheet2.xml',
            $this->worksheetXml($detailRows, [], 1, $detailLastColumn, true),
        );
        $zip->close();

        return $path;
    }

    private function summaryRows(array $report, array $rates): array
    {
        $generated = 'Generado: ' . $report['generated_at']->format('d/m/Y H:i')
            . ' · Periodo: ' . CarbonImmutable::parse($report['period']['from'])->format('d/m/Y')
            . ' - ' . CarbonImmutable::parse($report['period']['to'])->format('d/m/Y');
        $rows = [
            [$this->cell($generated, 4)],
            [],
            [],
        ];

        $headerRow = [];
        $childRow = [];
        $headerRow[] = $this->cell('Establecimiento', 1);
        $childRow[] = $this->cell('', 1);
        foreach ($rates as $tax) {
            $headerRow[] = $this->cell($this->formatRate($tax['rate']) . '%', 1);
            $headerRow[] = $this->cell('', 1);
            $headerRow[] = $this->cell('', 1);
            foreach (['Base', 'Impuesto', 'Total'] as $label) {
                $childRow[] = $this->cell($label, 1);
            }
        }
        $headerRow[] = $this->cell('Total', 1);
        $childRow[] = $this->cell('', 1);
        $rows[1] = $headerRow;
        $rows[2] = $childRow;

        $dataRow = [$this->cell($report['business_name'], 5)];
        $taxRowByRate = collect($rates)->keyBy('rate');
        foreach ($rates as $tax) {
            $taxRow = $taxRowByRate->get($tax['rate']);
            $dataRow[] = $this->cell($taxRow['base'], 6);
            $dataRow[] = $this->cell($taxRow['tax'], 6);
            $dataRow[] = $this->cell($taxRow['total'], 6);
        }
        $dataRow[] = $this->cell($report['summary']['total_fiscal'], 6);
        $rows[3] = $dataRow;

        return $rows;
    }

    private function detailRows(array $report, Collection $invoices, array $rates): array
    {
        $headers = [
            'Factura', 'Fecha', 'Cliente', 'RTN', 'Subtotal', 'Descuento',
        ];
        foreach ($rates as $tax) {
            $rate = $this->formatRate($tax['rate']) . '%';
            $headers[] = 'Base ' . $rate;
            $headers[] = 'Impuesto ' . $rate;
        }
        array_push(
            $headers,
            'Total impuestos', 'Propina', 'Total fiscal', 'Total cobrado', 'Forma(s) de pago', 'Cajero', 'Estado',
        );

        $rows = [[...array_map(fn ($value) => $this->cell($value, 1), $headers)]];
        $timezone = $report['period']['timezone'];

        foreach ($invoices as $invoice) {
            if (!$invoice instanceof Invoice) {
                continue;
            }
            $payload = is_array($invoice->payload) ? $invoice->payload : [];
            $client = is_array($payload['client'] ?? null) ? $payload['client'] : [];
            $paymentMethods = collect($payload['payments'] ?? [])
                ->pluck('method')
                ->filter()
                ->unique()
                ->implode(', ');
            $basesByRate = $this->rateMap($payload['imports_by_rate'] ?? []);
            $taxesByRate = $this->rateMap($payload['taxes_by_rate'] ?? []);
            $row = [
                $this->cell($invoice->invoice_number),
                $this->cell($invoice->issued_at?->setTimezone($timezone)->format('d/m/Y H:i') ?? ''),
                $this->cell($client['name'] ?? 'Consumidor final'),
                $this->cell($client['rtn'] ?? ''),
                $this->cell((float) ($payload['subtotal'] ?? 0), 2),
                $this->cell((float) ($payload['discount'] ?? 0), 2),
            ];

            foreach ($rates as $tax) {
                $key = $tax['rate'];
                $row[] = $this->cell((float) ($basesByRate[$key] ?? 0), 2);
                $row[] = $this->cell((float) ($taxesByRate[$key] ?? 0), 2);
            }

            $row[] = $this->cell((float) ($payload['tax'] ?? 0), 2);
            $row[] = $this->cell((float) ($payload['tip_amount'] ?? 0), 2);
            $row[] = $this->cell((float) ($payload['total'] ?? 0), 2);
            $row[] = $this->cell((float) ($payload['payable_total'] ?? $payload['total'] ?? 0), 2);
            $row[] = $this->cell($paymentMethods);
            $row[] = $this->cell($payload['cashier'] ?? '');
            $row[] = $this->cell('Emitida');
            $rows[] = $row;
        }

        return $rows;
    }

    private function rateMap(array $values): array
    {
        $result = [];
        foreach ($values as $rate => $amount) {
            $result[number_format((float) $rate, 2, '.', '')] = (float) $amount;
        }
        return $result;
    }

    private function cell(mixed $value, int $style = 0): array
    {
        $numeric = is_int($value) || is_float($value);
        return [
            'value' => $numeric ? (string) $value : (string) ($value ?? ''),
            'numeric' => $numeric,
            'style' => $style,
        ];
    }

    private function worksheetXml(
        array $rows,
        array $merges,
        int $freezeRows,
        string $lastColumn,
        bool $withFilter = false,
        bool $fiscalSummary = false,
    ): string {
        $xmlRows = [];
        $maxColumn = 1;
        foreach ($rows as $rowIndex => $cells) {
            $rowNumber = $rowIndex + 1;
            $xmlCells = [];
            foreach ($cells as $columnIndex => $cell) {
                $columnNumber = $columnIndex + 1;
                $maxColumn = max($maxColumn, $columnNumber);
                if (!is_array($cell) || !array_key_exists('value', $cell)) {
                    continue;
                }
                $reference = $this->columnName($columnNumber) . $rowNumber;
                $style = isset($cell['style']) ? ' s="' . (int) $cell['style'] . '"' : '';
                if ($cell['numeric']) {
                    $number = is_numeric($cell['value']) ? $cell['value'] : '0';
                    $xmlCells[] = '<c r="' . $reference . '"' . $style . '><v>' . $number . '</v></c>';
                } else {
                    $text = htmlspecialchars($cell['value'], ENT_QUOTES | ENT_XML1, 'UTF-8');
                    $xmlCells[] = '<c r="' . $reference . '" t="inlineStr"' . $style . '><is><t xml:space="preserve">' . $text . '</t></is></c>';
                }
            }
            $xmlRows[] = '<row r="' . $rowNumber . '">' . implode('', $xmlCells) . '</row>';
        }

        $dimension = 'A1:' . ($lastColumn ?: $this->columnName($maxColumn)) . max(1, count($rows));
        $sheetView = $freezeRows > 0
            ? '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $freezeRows . '" topLeftCell="A' . ($freezeRows + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            : '<sheetViews><sheetView workbookViewId="0"/></sheetViews>';
        $filterXml = $withFilter && count($rows) > 1
            ? '<autoFilter ref="A1:' . $lastColumn . count($rows) . '"/>'
            : '';
        $columnsXml = '';
        if ($fiscalSummary) {
            $widths = [32, ...array_fill(0, max(0, $this->columnIndex($lastColumn) - 1), 15)];
            $columnXml = [];
            foreach ($widths as $index => $width) {
                $column = $index + 1;
                $columnXml[] = '<col min="' . $column . '" max="' . $column . '" width="' . $width . '" customWidth="1"/>';
            }
            $columnsXml = '<cols>' . implode('', $columnXml) . '</cols>';
        }
        $mergeXml = $merges
            ? '<mergeCells count="' . count($merges) . '">' . implode('', array_map(fn ($merge) => '<mergeCell ref="' . $merge . '"/>', $merges)) . '</mergeCells>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<dimension ref="' . $dimension . '"/>' . $sheetView
            . '<sheetFormatPr defaultRowHeight="20"/>' . $columnsXml
            . '<sheetData>' . implode('', $xmlRows) . '</sheetData>'
            . $filterXml . $mergeXml . '</worksheet>';
    }

    private function columnName(int $column): string
    {
        $name = '';
        while ($column > 0) {
            $remainder = ($column - 1) % 26;
            $name = chr(65 + $remainder) . $name;
            $column = intdiv($column - 1, 26);
        }
        return $name;
    }

    private function columnIndex(string $name): int
    {
        $number = 0;
        foreach (str_split($name) as $letter) {
            $number = $number * 26 + (ord($letter) - 64);
        }
        return $number;
    }

    private function formatRate(string $rate): string
    {
        return rtrim(rtrim(number_format((float) $rate, 2, '.', ''), '0'), '.');
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Resumen fiscal" sheetId="1" r:id="rId1"/><sheet name="Detalle facturas" sheetId="2" r:id="rId2"/></sheets>'
            . '</workbook>';
    }

    private function workbookRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
            . '<fonts count="2"><font><sz val="11"/><name val="Aptos"/></font><font><b/><sz val="11"/><name val="Aptos"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFD9D9D9"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="164" fontId="1" fillId="2" borderId="1" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }
}
