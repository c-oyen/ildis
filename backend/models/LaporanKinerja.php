<?php

namespace backend\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Figures and answers staff enter for one year's JDIHN performance report, as key => value.
 *
 * @property int $tahun
 * @property string $kunci
 * @property string|null $nilai
 * @property string|null $updated_at
 * @property string|null $_updated_by
 */
class LaporanKinerja extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%laporan_kinerja}}';
    }

    /** @return array<string, string> */
    public static function values(int $tahun): array
    {
        return static::find()->select(['nilai', 'kunci'])->where(['tahun' => $tahun])->indexBy('kunci')->column();
    }

    /** @param array<string, string> $values key => value; an empty value removes the key */
    public static function store(int $tahun, array $values): void
    {
        $user = Yii::$app->user->identity->username ?? null;
        Yii::$app->db->transaction(static function () use ($tahun, $values, $user) {
            foreach ($values as $kunci => $nilai) {
                $nilai = trim((string) $nilai);
                $row = static::findOne(['tahun' => $tahun, 'kunci' => $kunci]);
                if ($nilai === '') {
                    $row?->delete();
                    continue;
                }
                $row ??= new static(['tahun' => $tahun, 'kunci' => (string) $kunci]);
                $row->nilai = $nilai;
                $row->updated_at = date('Y-m-d H:i:s');
                $row->_updated_by = $user;
                $row->save(false);
            }
        });
    }
}
