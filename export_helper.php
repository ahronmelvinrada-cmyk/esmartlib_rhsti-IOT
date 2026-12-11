<?php

function export_xml_escape($value)
{
    return htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function export_excel_column_name($number)
{
    $name = '';
    while ($number > 0) {
        $number--;
        $name = chr(65 + ($number % 26)) . $name;
        $number = intdiv($number, 26);
    }
    return $name;
}

function export_excel_sheet_xml($headers, $rows)
{
    $columnCount = count($headers);
    $lastColumn = export_excel_column_name($columnCount);
    $lastRow = count($rows) + 1;
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
        . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2"'
        . ' activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A2"'
        . ' sqref="A2"/></sheetView></sheetViews><sheetFormatPr defaultRowHeight="18"/>'
        . '<sheetData>';

    foreach (array_merge([$headers], $rows) as $rowIndex => $row) {
        $excelRow = $rowIndex + 1;
        $xml .= '<row r="' . $excelRow . '">';
        for ($columnIndex = 0; $columnIndex < $columnCount; $columnIndex++) {
            $cell = $row[$columnIndex] ?? '';
            $reference = export_excel_column_name($columnIndex + 1) . $excelRow;
            $style = $rowIndex === 0 ? ' s="1"' : '';
            $xml .= '<c r="' . $reference . '" t="inlineStr"' . $style . '><is><t xml:space="preserve">'
                . export_xml_escape($cell) . '</t></is></c>';
        }
        $xml .= '</row>';
    }

    return $xml . '</sheetData><autoFilter ref="A1:' . $lastColumn . $lastRow
        . '"/></worksheet>';
}

function export_excel_download($filename, $headers, $rows)
{
    if (!$headers) {
        throw new InvalidArgumentException('An export must include at least one column.');
    }

    $filename = preg_replace('/[^A-Za-z0-9_-]/', '_', $filename);
    if (!class_exists('ZipArchive')) {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        $output = fopen('php://output', 'wb');
        if ($output === false) {
            throw new RuntimeException('Could not open the CSV download stream.');
        }
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $headers, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($output, $row, ',', '"', '');
        }
        fclose($output);
        exit;
    }

    $temporaryFile = tempnam(sys_get_temp_dir(), 'esmartlib-export-');
    if ($temporaryFile === false) {
        throw new RuntimeException('Could not create a temporary Excel file.');
    }

    try {
        $archive = new ZipArchive();
        if ($archive->open($temporaryFile, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the Excel workbook archive.');
        }

        $columnCount = count($headers);
        $worksheetXml = export_excel_sheet_xml($headers, $rows);
        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
                . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="Records" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/>'
                . '<sz val="11"/><name val="Calibri"/></font></fonts>'
                . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FF287653"/><bgColor indexed="64"/></patternFill></fill></fills>'
                . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
                . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
            'xl/worksheets/sheet1.xml' => $worksheetXml,
        ];

        foreach ($files as $path => $contents) {
            if (!$archive->addFromString($path, $contents)) {
                $archive->close();
                throw new RuntimeException('Could not write part of the Excel workbook.');
            }
        }
        if (!$archive->close()) {
            throw new RuntimeException('Could not finish the Excel workbook.');
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '.xlsx"');
        header('Content-Length: ' . filesize($temporaryFile));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        readfile($temporaryFile);
    } finally {
        if (is_file($temporaryFile)) {
            unlink($temporaryFile);
        }
    }
    exit;
}
