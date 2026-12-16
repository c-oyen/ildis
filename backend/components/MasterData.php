<?php

namespace backend\components;

use Yii;

/**
 * The reference lists (Master Metadata Hukum) share one set of pages in views/master. A controller that uses this
 * trait only needs an entry here. Fields that the system fills in itself are left out on purpose.
 */
trait MasterData
{
    public function getViewPath()
    {
        return Yii::getAlias('@backend/views/master');
    }

    /**
     * title, one (what a single row is called), name (attribute with its name),
     * columns (more columns of the list), fields (of the form, in order)
     */
    public function master(): array
    {
        $simple = static fn (string $title, ?string $one = null) => ['title' => $title, 'one' => $one ?? mb_strtolower($title), 'name' => 'name', 'columns' => [], 'fields' => ['name', 'status']];

        return match ($this->id) {
            'bahasa' => $simple('Bahasa'),
            'bidang-hukum' => $simple('Bidang Hukum'),
            'jenis-pengarang' => $simple('Jenis Pengarang'),
            'penerbit' => $simple('Penerbit'),
            'pengarang' => $simple('Pengarang'),
            'tipe-kata-kunci' => $simple('Tipe Kata Kunci'),
            'tipe-pengarang' => $simple('Tipe Pengarang'),
            'urusan-pemerintahan' => $simple('Urusan Pemerintahan'),
            'daerah' => ['title' => 'Tempat Penetapan', 'one' => 'tempat penetapan', 'name' => 'nama', 'columns' => [], 'fields' => ['nama']],
            'tipe-dokumen' => ['title' => 'Tipe & Jenis Dokumen', 'one' => 'jenis dokumen', 'name' => 'name', 'columns' => ['singkatan', 'parent_id'], 'fields' => ['name', 'singkatan', 'parent_id', 'second_id', 'status']],
            'data-subjek' => ['title' => 'Subjek Dokumen', 'one' => 'subjek', 'name' => 'subyek', 'columns' => ['id_dokumen', 'tipe_subyek', 'jenis_subyek'], 'fields' => ['subyek', 'id_dokumen', 'tipe_subyek', 'jenis_subyek']],
        };
    }
}
