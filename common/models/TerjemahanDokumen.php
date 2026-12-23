<?php

namespace common\models;

use yii\db\ActiveRecord;

/**
 * A reviewed translation of one document into one language (TerjemahDokumen).
 *
 * @property int $id
 * @property int $id_dokumen
 * @property string $bahasa en or zh-CN
 * @property string $sumber the PDF it is read from
 * @property string $status antri, proses, siap, galat
 * @property string|null $galat
 * @property string|null $metode teks or ocr
 * @property int $jumlah segments
 * @property int $disetujui segments staff approved
 * @property int $terbit shown on the portal
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $_created_by
 */
class TerjemahanDokumen extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%terjemahan_dokumen}}';
    }

    public function selesai(): bool
    {
        return $this->jumlah > 0 && $this->disetujui >= $this->jumlah;
    }
}
