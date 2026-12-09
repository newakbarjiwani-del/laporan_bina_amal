<?php

use App\Support\SimpleXlsx;

test('reads xlsx that uses sharedStrings like microsoft excel', function () {
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'excel-shared-'.uniqid('', true).'.xlsx';

    $shared = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="3" uniqueCount="3">'
        .'<si><t>NIS</t></si>'
        .'<si><t>Anak Testing 1</t></si>'
        .'<si><t>L</t></si>'
        .'</sst>';

    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        .'<sheetData>'
        .'<row r="1">'
        .'<c r="A1" t="s"><v>0</v></c>'
        .'<c r="B1" t="s"><v>1</v></c>'
        .'<c r="C1" t="s"><v>2</v></c>'
        .'</row>'
        .'</sheetData></worksheet>';

    $zip = new ZipArchive;
    expect($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>');
    $zip->addFromString('xl/sharedStrings.xml', $shared);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $zip->close();

    $rows = SimpleXlsx::read($path);
    @unlink($path);

    expect($rows[0] ?? null)->toBe(['NIS', 'Anak Testing 1', 'L']);
});

test('reads worksheet with excel markup compatibility attributes', function () {
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'excel-mc-'.uniqid('', true).'.xlsx';

    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
        .'xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006" '
        .'xmlns:x14ac="http://schemas.microsoft.com/office/spreadsheetml/2009/9/ac" '
        .'mc:Ignorable="x14ac">'
        .'<sheetData>'
        .'<row r="1">'
        .'<c r="A1" t="inlineStr"><is><t>Anak Testing 1</t></is></c>'
        .'</row>'
        .'</sheetData></worksheet>';

    $zip = new ZipArchive;
    expect($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $zip->close();

    $rows = SimpleXlsx::read($path);
    @unlink($path);

    expect($rows[0][0] ?? null)->toBe('Anak Testing 1');
});

test('reads inlineStr xlsx written by SimpleXlsx', function () {
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'excel-inline-'.uniqid('', true).'.xlsx';

    SimpleXlsx::write($path, [
        ['NIS', 'NAMA'],
        ['240100001', 'Anak Testing 1'],
    ]);

    $rows = SimpleXlsx::read($path);
    @unlink($path);

    expect($rows[1][1] ?? null)->toBe('Anak Testing 1');
});
