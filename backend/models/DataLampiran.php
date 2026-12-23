<?php

namespace backend\models;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Expression;
use yii\behaviors\SluggableBehavior;
use yii\behaviors\BlameableBehavior;

/**
 * This is the model class for table "data_lampiran".
 *
 * @property int $id
 * @property int $id_dokumen
 * @property string|null $judul_lampiran
 * @property string|null $url_lampiran
 * @property string|null $deskripsi_lampiran
 * @property string|null $fulltext
 * @property string|null $akses_lampiran
 * @property string|null $dokumen_lampiran
 * @property string|null $pembatasan_lampiran
 * @property int|null $status
 * @property int|null $integrasi
 * @property string|null $_created_by
 * @property string|null $_updated_by
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property int|null $urutan
 */
class DataLampiran extends \yii\db\ActiveRecord
{
    /** Order of a document's files everywhere: the first is the main file, the one the JDIHN feed sends. */
    public const ORDER = ['urutan' => SORT_ASC, 'id' => SORT_ASC];

    /** @return \yii\db\ActiveQuery the files of one document, main file first */
    public static function ofDocument(int $idDokumen)
    {
        return self::find()->where(['id_dokumen' => $idDokumen])->orderBy(self::ORDER);
    }

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'data_lampiran';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_dokumen'], 'required'],
            [['id_dokumen', 'status', 'integrasi', 'urutan'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['judul_lampiran', 'url_lampiran', 'deskripsi_lampiran', 'fulltext', 'akses_lampiran', 'dokumen_lampiran', 'pembatasan_lampiran', '_created_by', '_updated_by'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'id_dokumen' => 'Dokumen',
            'judul_lampiran' => 'Judul Lampiran',
            'url_lampiran' => 'URL lampiran',
            'deskripsi_lampiran' => 'Deskripsi Lampiran',
            'fulltext' => 'Fulltext',
            'akses_lampiran' => 'Akses Lampiran',
            'dokumen_lampiran' => 'Dokumen Lampiran',
            'pembatasan_lampiran' => 'Pembatasan Lampiran',
            'status' => 'Status',
            'integrasi' => 'Integrasi',
            '_created_by' => 'Dibuat oleh',
            '_updated_by' => 'Diubah oleh',
            'created_at' => 'Dibuat pada',
            'updated_at' => 'Diubah pada',
            'urutan' => 'Urutan',
        ];
    }


    public function getPeraturan()
    {
        return $this->hasOne(Peraturan::className(), ['id' => 'id_dokumen']);
    }
    public function behaviors()
    {
        return [
            'timestamp' => [
                'class' => 'yii\behaviors\TimestampBehavior',
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => ['created_at', 'updated_at'],
                    ActiveRecord::EVENT_BEFORE_UPDATE => ['updated_at'],
                ],
                'value' => new Expression('NOW()'),
            ],
            'blameable' => [
                'class' => BlameableBehavior::className(),
                'createdByAttribute' => '_created_by',
                'updatedByAttribute' => '_updated_by',
            ],
        ];
    }

    public function getTanggal($tanggal)  // fungsi atau method untuk mengubah hari, tanggal ke format indonesia
    {
        $BulanIndo = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
        $HariIndo = array("Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu");
        $sepparator = '-';
        $parts = explode($sepparator, $tanggal);

        //$hari = $HariIndo[date("w", mktime(0, 0, 0, $parts[1], $parts[2], $parts[0]))]; //mendapatkan hari indonesia
        $tgl   = substr($tanggal, 8, 2); // memisahkan format tanggal menggunakan substring
        $bulan = substr($tanggal, 5, 2); // memisahkan format bulan menggunakan substring   
        $tahun = substr($tanggal, 0, 4); // memisahkan format tahun menggunakan substring

        //$result = $hari .", " .$tgl . " " . $BulanIndo[(int)$bulan] . " ". $tahun;
        $result = $tgl . " " . $BulanIndo[(int)$bulan] . " " . $tahun;
        return ($result);
    }
    public function getUserInput($id)
    {
        if (empty($id)) {
            return '-';
        }
        $user = User::findOne($id);
        return $user ? $user->username : '-';
    }
}
