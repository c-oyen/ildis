<?php

namespace backend\controllers;

use backend\models\FrontendConfig;
use backend\models\LogPustakawan;
use backend\models\ProfilInstansi;
use backend\web\components\FileHelper;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

/** Everything about the institution in one place: identity, contact, social media, logo and profile pages. */
class ProfilController extends Controller
{
    /** id => [title, page on the portal, text or image] */
    public const PAGES = [
        FrontendConfig::PROFIL => ['Profil', '/site/profil', 'html'],
        FrontendConfig::VISI => ['Visi', '/site/visi', 'html'],
        FrontendConfig::MISI => ['Misi', '/site/misi', 'html'],
        FrontendConfig::TUGAS => ['Tugas dan fungsi', '/site/tugas-fungsi', 'html'],
        FrontendConfig::STRUKTUR_JDIH => ['Struktur organisasi JDIH', '/site/sto', 'image'],
        FrontendConfig::STRUKTUR_UNIT => ['Struktur biro atau bagian hukum', '/site/stoinstansi', 'image'],
        FrontendConfig::TIM_PENGELOLA => ['Tim pengelola', '/site/pengelola', 'html'],
        FrontendConfig::SOP => ['Standar operasional prosedur', '/site/sop', 'image'],
        FrontendConfig::DASAR_HUKUM => ['Dasar hukum', '/site/dasar-hukum', 'html'],
        FrontendConfig::SEJARAH => ['Sekilas sejarah', '/site/sekilas-sejarah', 'html'],
        FrontendConfig::LOGO => ['Logo di bagian atas portal', '/', 'image'],
    ];

    public function actionIndex()
    {
        $model = new ProfilInstansi();
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            $this->log('identitas dan kontak');
            Yii::$app->session->setFlash('success', 'Profil instansi tersimpan.');

            return $this->redirect(['index']);
        }

        return $this->render('index', [
            'model' => $model,
            'rows' => FrontendConfig::find()->where(['id' => array_keys(self::PAGES)])->indexBy('id')->all(),
        ]);
    }

    public function actionHalaman($id)
    {
        $page = self::PAGES[$id] ?? null;
        $model = FrontendConfig::findOne($id);
        if ($page === null || $model === null) {
            throw new NotFoundHttpException('Halaman yang dicari tidak ada.');
        }

        $old = $model->isi_konfig;
        if ($model->load(Yii::$app->request->post())) {
            if ($page[2] === 'image') {
                $image = UploadedFile::getInstance($model, 'isi_konfig');
                $model->isi_konfig = $old; // without a new file the current one stays
                if ($image !== null) {
                    $name = FileHelper::sanitizeFilename($image->name);
                    if ($image->saveAs(Yii::getAlias('@common/dokumen/') . $name)) {
                        $model->isi_konfig = $name;
                    } else {
                        $model->addError('isi_konfig', 'Gambar gagal disimpan. Coba lagi.');
                    }
                }
            } else {
                $model->isi_konfig = FileHelper::storeInlineImages((string) $model->isi_konfig);
            }
            if (!$model->hasErrors() && $model->save()) {
                $this->log($page[0]);
                Yii::$app->session->setFlash('success', "$page[0] tersimpan.");

                return $this->redirect(['index']);
            }
        } elseif ($page[2] === 'html' && $model->isEmptyOrSample()) {
            $model->isi_konfig = ''; // start with an empty page instead of the sample of another institution
        }

        return $this->render('halaman', ['model' => $model, 'title' => $page[0], 'isImage' => $page[2] === 'image']);
    }

    private function log(string $what): void
    {
        (new LogPustakawan([
            'controller' => 'Profil Instansi',
            'aksi' => 'Ubah Profil Instansi',
            'keterangan' => 'User ' . Yii::$app->user->identity->username . " mengubah $what",
        ]))->save();
    }
}
