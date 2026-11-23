<?php

function write_scholarship_workbook(string $path, iterable $rows): void
{
    $spreadsheet = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $relationships = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $package = 'http://schemas.openxmlformats.org/package/2006/relationships';
    $contentTypes = 'http://schemas.openxmlformats.org/package/2006/content-types';

    $xml = new XMLWriter();
    $xml->openMemory();
    $xml->startDocument('1.0', 'UTF-8');
    $xml->startElementNs(null, 'worksheet', $spreadsheet);
    $xml->startElement('sheetData');
    $rowNumber = 0;
    foreach ($rows as $row) {
        $xml->startElement('row');
        $xml->writeAttribute('r', (string)++$rowNumber);
        foreach (array_values($row) as $index => $value) {
            $column = '';
            for ($number = $index + 1; $number > 0; $number = intdiv($number - 1, 26)) {
                $column = chr(65 + ($number - 1) % 26) . $column;
            }
            $xml->startElement('c');
            $xml->writeAttribute('r', $column . $rowNumber);
            $xml->writeAttribute('t', 'inlineStr');
            $xml->startElement('is');
            $xml->startElement('t');
            $xml->writeAttribute('xml:space', 'preserve');
            $xml->text(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string)$value));
            $xml->endElement();
            $xml->endElement();
            $xml->endElement();
        }
        $xml->endElement();
    }
    $xml->endDocument();

    $parts = [
        '[Content_Types].xml' => '<Types xmlns="' . $contentTypes . '">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>',
        '_rels/.rels' => '<Relationships xmlns="' . $package . '">'
            . '<Relationship Id="rId1" Type="' . $relationships . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml' => '<workbook xmlns="' . $spreadsheet . '" xmlns:r="' . $relationships . '">'
            . '<sheets><sheet name="Scholarships" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="' . $package . '">'
            . '<Relationship Id="rId1" Type="' . $relationships . '/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
        'xl/worksheets/sheet1.xml' => $xml->outputMemory(),
    ];
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Could not create the Excel workbook.');
    }
    $complete = true;
    foreach ($parts as $name => $content) {
        $complete = $zip->addFromString($name, $content) && $complete;
    }
    if (!$zip->close() || !$complete) {
        throw new RuntimeException('Could not write the Excel workbook.');
    }
}
