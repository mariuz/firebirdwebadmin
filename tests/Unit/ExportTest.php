<?php

use PHPUnit\Framework\TestCase;

class ExportTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['s_tables'] = ['ITEMS' => []];
        $GLOBALS['s_login'] = ['database' => 'test.fdb', 'host' => 'localhost', 'dialect' => 3, 'charset' => 'UTF8'];
        $GLOBALS['warning'] = '';
        $GLOBALS['s_fields'] = [
            'ITEMS' => [
                ['name' => 'ID', 'type' => 'INTEGER'],
                ['name' => 'TITLE', 'type' => 'VARCHAR'],
                ['name' => 'NOTES', 'type' => 'BLOB', 'stype' => 1],
                ['name' => 'PHOTO', 'type' => 'BLOB', 'stype' => 0],
            ],
            'ONLY_BLOBS' => [
                ['name' => 'DATA', 'type' => 'BLOB', 'stype' => 1],
            ],
        ];
    }

    public function testExportDefaultsIncludeIgnoreBlobsAndModernDateFormats()
    {
        $defaults = get_export_defaults();
        $this->assertArrayHasKey('ignore_blobs', $defaults['general']);
        $this->assertFalse($defaults['general']['ignore_blobs']);
        $this->assertNotEmpty($defaults['general']['date']);
        $this->assertNotEmpty($defaults['general']['time']);
    }

    public function testExportTableQueryIncludesTextBlobsByDefault()
    {
        $export = get_export_defaults();
        $export['source']['table'] = 'ITEMS';

        $query = export_table_query('ITEMS', $export);
        $this->assertEquals('SELECT "ID","TITLE","NOTES" FROM "ITEMS"', $query);
        $this->assertNotEmpty($GLOBALS['warning']);
    }

    public function testExportTableQueryIgnoresAllBlobsWhenOptionEnabled()
    {
        $export = get_export_defaults();
        $export['source']['table'] = 'ITEMS';
        $export['general']['ignore_blobs'] = true;

        $query = export_table_query('ITEMS', $export);
        $this->assertEquals('SELECT "ID","TITLE" FROM "ITEMS"', $query);
        $this->assertEquals('', $GLOBALS['warning']);
    }

    public function testExportTableQueryReturnsEmptyWhenAllColumnsIgnored()
    {
        $export = get_export_defaults();
        $export['source']['table'] = 'ONLY_BLOBS';
        $export['general']['ignore_blobs'] = true;

        $this->assertEquals('', export_table_query('ONLY_BLOBS', $export));
        $this->assertEquals([], export_queries($export));
    }

    public function testExportQueriesHandlesTableSource()
    {
        $export = get_export_defaults();
        $export['source']['option'] = 'table';
        $export['source']['table'] = 'ITEMS';
        $export['general']['ignore_blobs'] = true;

        $queries = export_queries($export);
        $this->assertCount(1, $queries);
        $this->assertEquals('SELECT "ID","TITLE" FROM "ITEMS"', $queries[0]);
    }

    public function testExportReplacePlaceholders()
    {
        $ts = mktime(14, 30, 5, 12, 20, 2026);
        $result = export_replace_placeholders('__DB__-__TABLE__-%Y%m%d-%H%M%S.csv', 'mydb', 'ITEMS', $ts);
        $this->assertEquals('mydb-ITEMS-20261220-143005.csv', $result);
    }
}
