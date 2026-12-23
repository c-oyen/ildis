<?php

namespace backend\components;

use backend\models\Diseminasi;
use backend\models\DokumenJdih;
use backend\models\DokumenTerkait;
use Yii;
use yii\helpers\Html;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;

/**
 * The "Pembentukan & Diseminasi" tab of a regulation: which draft, explanatory text and minutes it came from,
 * and where it was disseminated. The JDIHN performance report reads both (KinerjaReport).
 * Needs BerkasActions in the same controller, for the log.
 */
trait PembentukanActions
{
    /** The tab on the regulation page, opened again after each action */
    private const TAB = 'tab_6';

    public function actionTautkanPembentukan($id)
    {
        $this->requirePost();
        $puu = DokumenJdih::findOne((int) $id) ?? throw new NotFoundHttpException('Dokumen tidak ditemukan.');
        $doc = DokumenJdih::findOne([
            'id' => (int) Yii::$app->request->post('dokumen'),
            'tipe_dokumen' => DokumenJdih::TYPE_MONOGRAFI,
            'jenis_peraturan' => self::pembentukanJenis(),
        ]);
        if ($doc === null) {
            Yii::$app->session->setFlash('error', 'Pilih dokumen pembentukan dari daftar.');
        } elseif (DokumenTerkait::find()->where(['id_dokumen' => $puu->id, 'id_dokumen_terkait' => $doc->id])->exists()) {
            Yii::$app->session->setFlash('warning', 'Dokumen itu sudah ditautkan.');
        } else {
            (new DokumenTerkait(['id_dokumen' => $puu->id, 'id_dokumen_terkait' => $doc->id]))->save(false);
            $this->logBerkas($puu->id, 'Tautkan Dokumen Pembentukan', "menautkan dokumen pembentukan #{$doc->id}");
            Yii::$app->session->setFlash('success', 'Dokumen pembentukan ditautkan.');
        }

        return $this->redirect(['view', 'id' => $puu->id, '#' => self::TAB]);
    }

    public function actionHapusPembentukan($id)
    {
        $link = DokumenTerkait::findOne((int) $id) ?? throw new NotFoundHttpException('Tautan tidak ditemukan.');
        $link->delete();
        $this->logBerkas((int) $link->id_dokumen, 'Lepas Dokumen Pembentukan', "melepas dokumen pembentukan #{$link->id_dokumen_terkait}");
        Yii::$app->session->setFlash('success', 'Tautan dilepas. Dokumennya tetap ada.');

        return $this->redirect(['view', 'id' => $link->id_dokumen, '#' => self::TAB]);
    }

    public function actionTambahDiseminasi($id)
    {
        $this->requirePost();
        $puu = DokumenJdih::findOne((int) $id) ?? throw new NotFoundHttpException('Dokumen tidak ditemukan.');
        $model = new Diseminasi();
        $model->load(Yii::$app->request->post());
        $model->id_dokumen = $puu->id;
        if ($model->save()) {
            $this->logBerkas($puu->id, 'Tambah Diseminasi', "menambah diseminasi #{$model->id}");
            Yii::$app->session->setFlash('success', 'Diseminasi ditambahkan.');
        } else {
            Yii::$app->session->setFlash('error', Html::encode('Diseminasi belum tersimpan: ' . implode(' ', $model->getFirstErrors())));
        }

        return $this->redirect(['view', 'id' => $puu->id, '#' => self::TAB]);
    }

    public function actionHapusDiseminasi($id)
    {
        $model = Diseminasi::findOne((int) $id) ?? throw new NotFoundHttpException('Diseminasi tidak ditemukan.');
        $model->delete();
        $this->logBerkas((int) $model->id_dokumen, 'Hapus Diseminasi', "menghapus diseminasi #{$model->id}");
        Yii::$app->session->setFlash('success', 'Diseminasi dihapus.');

        return $this->redirect(['view', 'id' => $model->id_dokumen, '#' => self::TAB]);
    }

    /** @return string[] the types of "dokumen hukum lain" a regulation can be linked to */
    public static function pembentukanJenis(): array
    {
        return array_merge(...array_column(KinerjaReport::LAIN, 2));
    }

    private function requirePost(): void
    {
        if (!Yii::$app->request->isPost) {
            Yii::$app->response->headers->set('Allow', 'POST');
            throw new MethodNotAllowedHttpException('Aksi ini hanya dapat dijalankan dari tombol di halaman admin.');
        }
    }
}
