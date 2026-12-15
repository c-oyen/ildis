<?php

namespace backend\models;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Expression;
use yii\behaviors\SluggableBehavior;
use yii\behaviors\BlameableBehavior;

/**
 * This is the model class for table "document_type".
 *
 * @property int $id
 * @property string $second_id
 * @property int $parent_id
 * @property string $name
 * @property string $singkatan
 * @property string|null $document_group_label
 * @property string|null $slug
 * @property string|null $status
 * @property int|null $integrasi
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class TipeDokumen extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'document_type';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['second_id', 'parent_id', 'name', 'singkatan'], 'required'],
            [['parent_id', 'integrasi', 'created_by', 'updated_by'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['second_id', 'name', 'singkatan', 'status'], 'string', 'max' => 255],
            [['document_group_label'], 'string', 'max' => 64],
            [['slug'], 'string', 'max' => 128],
            [['slug'], 'match', 'pattern' => '/^[\w-]+$/'],
            [['slug'], 'unique'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'second_id' => 'Second ID',
            'parent_id' => 'Induk',
            'name' => 'Nama',
            'singkatan' => 'Singkatan',
            'document_group_label' => 'Document Group',
            'slug' => 'Slug',
            'status' => 'Status',
            'integrasi' => 'Integrasi',
            'created_by' => 'Dibuat oleh',
            'updated_by' => 'Diubah oleh',
            'created_at' => 'Dibuat pada',
            'updated_at' => 'Diubah pada',
        ];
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
                'createdByAttribute' => 'created_by',
                'updatedByAttribute' => 'updated_by',
            ],
        ];
    }

    public function getTanggal($tanggal)  // fungsi atau method untuk mengubah hari, tanggal ke format indonesia
    {
        $BulanIndo = array("","Januari", "Februari", "Maret","April", "Mei", "Juni","Juli", "Agustus", "September","Oktober", "November", "Desember");
        $HariIndo= array("Minggu","Senin","Selasa","Rabu","Kamis","Jumat","Sabtu");
        $sepparator = '-';
        $parts = explode($sepparator, $tanggal);

        //$hari = $HariIndo[date("w", mktime(0, 0, 0, $parts[1], $parts[2], $parts[0]))]; //mendapatkan hari indonesia
        $tgl   = substr($tanggal, 8, 2); // memisahkan format tanggal menggunakan substring
        $bulan = substr($tanggal, 5, 2); // memisahkan format bulan menggunakan substring   
        $tahun = substr($tanggal, 0, 4); // memisahkan format tahun menggunakan substring

        //$result = $hari .", " .$tgl . " " . $BulanIndo[(int)$bulan] . " ". $tahun;
        $result = $tgl . " " . $BulanIndo[(int)$bulan] . " ". $tahun;
        return($result);
    }


    public function getJumlahKoleksi($id)  // fungsi atau method untuk mengubah hari, tanggal ke format indonesia
    {
        $peraturan= DokumenJdih::find()->where(['singkatan_jenis'=>$id])->count();

        return $peraturan;
    }
}
