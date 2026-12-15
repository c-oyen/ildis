<?php

namespace console\migrations;

use yii\db\Migration;
use yii\db\Query;

/**
 * Arranges the admin menu around JDIH work instead of library work and
 * removes the entries of retired pages. Their tables and rows are kept.
 */
class m261215_120000_restructure_jdih_menu extends Migration
{
    private const RETIRED = ['buku-tamu', 'counter', 'klasifikasi', 'saran'];

    public function safeUp()
    {
        foreach (self::RETIRED as $controller) {
            $like = "/$controller/%";
            $this->delete('{{%menu}}', ['like', 'route', $like, false]);
            $this->delete('{{%auth_item_child}}', ['like', 'child', $like, false]);
            $this->delete('{{%auth_assignment}}', ['like', 'item_name', $like, false]);
            $this->delete('{{%auth_item}}', ['and', ['type' => 2], ['like', 'name', $like, false]]);
        }

        $this->rename('/verifikasi/index', 'Verifikasi & Publikasi', 2);
        $this->rename('/laporan/koleksi', 'Kelengkapan Dokumen', 1);
        $this->rename('/visitor-report/index', 'Statistik Pengunjung', 2);
        $this->rename('/survey-kepuasan/index', 'Survei Kepuasan', 3);
        $this->rename('/log-pustakawan/index', 'Audit Aktivitas', 96);
        $this->rename('/tipe-dokumen/index', 'Tipe & Jenis Dokumen', 1);
        $this->rename('/bidang-hukum/index', 'Bidang Hukum', 2);
        $this->rename('/urusan-pemerintahan/index', 'Urusan Pemerintahan', 3);
        $this->rename('/daerah/index', 'Tempat Penetapan', 4);
        $this->rename('/bahasa/index', 'Bahasa', 5);
        $this->rename('/tipe-kata-kunci/index', 'Tipe Kata Kunci', 6);

        $this->renameGroup('Master Data', 'Master Metadata Hukum', 4);
        $this->renameGroup('Laporan', 'Laporan & Integrasi JDIHN', 6);
        $this->renameGroup('Akses Kontrol', 'Akses Kontrol & Audit', 9);

        $this->move(['/visitor-report/index', '/survey-kepuasan/index'], $this->groupId('Laporan & Integrasi JDIHN'));

        $portal = $this->addGroup('Berita & Profil Portal', null, 5, 'fa fa-newspaper-o');
        $this->move(['/berita/index', '/frontend-config/index'], $portal);
        $this->update('{{%menu}}', ['parent' => $portal], ['name' => 'Footer', 'route' => null]);
        $this->rename('/berita/index', 'Berita', 1);
        $this->rename('/frontend-config/index', 'Konfigurasi Portal', 2);
        $this->update('{{%menu}}', ['order' => 3], ['name' => 'Footer', 'route' => null]);

        $reference = $this->addGroup('Referensi Monografi/Artikel', $this->groupId('Master Metadata Hukum'), 7, null);
        $this->move(['/pengarang/index', '/penerbit/index', '/jenis-pengarang/index', '/tipe-pengarang/index'], $reference);

        // The court-ruling form used to store this misspelled value
        $this->update('{{%document}}', ['sub_klasifikasi' => 'Pertama'], ['sub_klasifikasi' => 'Perama']);
    }

    public function safeDown()
    {
        echo "The retired pages no longer exist, so the old menu cannot be restored.\n";

        return false;
    }

    private function rename(string $route, string $name, int $order): void
    {
        $this->update('{{%menu}}', ['name' => $name, 'order' => $order], ['route' => $route]);
    }

    private function renameGroup(string $from, string $to, int $order): void
    {
        $this->update('{{%menu}}', ['name' => $to, 'order' => $order], ['name' => $from, 'route' => null, 'parent' => null]);
    }

    private function groupId(string $name): ?int
    {
        $id = (new Query())->select('id')->from('{{%menu}}')->where(['name' => $name, 'route' => null])->scalar($this->db);

        return $id ? (int) $id : null;
    }

    private function addGroup(string $name, ?int $parent, int $order, ?string $icon): int
    {
        $this->insert('{{%menu}}', ['name' => $name, 'parent' => $parent, 'order' => $order, 'data' => $icon]);

        return (int) $this->db->getLastInsertID();
    }

    private function move(array $routes, ?int $parent): void
    {
        $this->update('{{%menu}}', ['parent' => $parent], ['route' => $routes]);
    }
}
