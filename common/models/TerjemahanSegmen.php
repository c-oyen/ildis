<?php

namespace common\models;

use yii\db\ActiveRecord;

/**
 * One unit of a document translation: a heading, an ayat or a paragraph.
 *
 * @property int $id
 * @property int $id_terjemahan
 * @property int $urutan
 * @property int $halaman
 * @property string $sumber Indonesian text
 * @property string $sumber_hash
 * @property string|null $mesin what LibreTranslate gave
 * @property string|null $hasil the translation shown and published
 * @property string $status mesin or ditinjau
 * @property int $dari_memori
 * @property string|null $peringatan JSON list of review warnings
 * @property string|null $updated_at
 * @property string|null $_updated_by
 */
class TerjemahanSegmen extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%terjemahan_segmen}}';
    }

    /** @return string[] */
    public function daftarPeringatan(): array
    {
        $list = json_decode((string) $this->peringatan, true);

        return is_array($list) ? $list : [];
    }
}
