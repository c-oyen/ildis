<?php

namespace console\migrations;

use yii\db\Migration;

/**
 * Removes the menu entries and access routes of the physical library module
 * (loans, copies, barcodes, stock taking, library members). See docs/adr/ADR-0002.
 * The library tables and their rows are kept.
 */
class m261214_120000_remove_library_module_menu extends Migration
{
    private const CONTROLLERS = [
        'circulation', 'eksemplar', 'gmd', 'inisialisasi', 'kala-terbit', 'member', 'member-type', 'pola-eksemplar',
        'sirkulasi', 'stock-opname-eksemplar', 'stock-opname-monografi', 'stock-opname-tahun', 'tipe-koleksi',
        'user-member',
    ];

    private const ROUTES = [
        '/counter/barcode',
        '/dokumen-pembentukan-puu/cetak',
        '/dokumen-pembentukan-puu/hapus-eksemplar',
        '/dokumen-pembentukan-puu/tambah-eksemplar',
        '/dokumen-pembentukan-puu/ubah-eksemplar',
        '/laporan/monografi',
        '/laporan/peminjaman',
        '/laporan/stockopname',
        '/monografi/cetak',
        '/monografi/eksemplar',
        '/monografi/hapus-eksemplar',
        '/monografi/hapus-eksemplar2',
        '/monografi/tambah-eksemplar',
        '/monografi/ubah-eksemplar',
    ];

    // These rows stored JSON or serialized data where the sidebar expects a CSS class
    private const ICONS = [
        'Statistik Pengunjung' => 'fa fa-bar-chart',
        'Survey Kepuasan' => 'fa fa-smile-o',
        'Footer' => 'fa fa-columns',
        'Bagian Footer' => 'fa fa-th-list',
        'Link Footer' => 'fa fa-link',
        'Dokumen Penyusunan PUU' => 'fa fa-file-text-o',
        'Dokumen Pembentukan PUU' => 'fa fa-file-text-o',
    ];

    public function safeUp()
    {
        $this->delete('{{%menu}}', $this->routeCondition('route'));

        // "Sirkulasi" is now an empty group; "TEU" never had a page or children
        $groups = $this->db->createCommand(
            "SELECT id FROM {{%menu}} WHERE name IN ('Sirkulasi', 'TEU') AND route IS NULL"
            . ' AND id NOT IN (SELECT parent FROM (SELECT parent FROM {{%menu}} WHERE parent IS NOT NULL) p)'
        )->queryColumn();
        $this->delete('{{%menu}}', ['id' => $groups]);

        $this->delete('{{%auth_item_child}}', $this->routeCondition('child'));
        $this->delete('{{%auth_assignment}}', $this->routeCondition('item_name'));
        $this->delete('{{%auth_item}}', ['and', ['type' => 2], $this->routeCondition('name')]);

        foreach (self::ICONS as $name => $icon) {
            $this->update('{{%menu}}', ['data' => $icon], ['name' => $name]);
        }
    }

    public function safeDown()
    {
        echo "The library pages no longer exist, so their menu entries cannot be restored.\n";

        return false;
    }

    private function routeCondition(string $column): array
    {
        $condition = ['or', [$column => self::ROUTES]];
        foreach (self::CONTROLLERS as $controller) {
            $condition[] = ['like', $column, "/$controller/%", false];
        }

        return $condition;
    }
}
