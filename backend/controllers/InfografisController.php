<?php

namespace backend\controllers;

use backend\components\InfografisKelola;
use backend\components\KinerjaReport;
use backend\models\DokumenJdih;
use backend\models\InfografisSearch;
use backend\web\components\FileHelper;
use common\components\LogService;
use common\models\Infografis;
use Yii;
use yii\db\Expression;
use yii\web\Controller;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

/**
 * Infographics: generated from the data of each regulation of a year and a summary of the portal, or uploaded by staff.
 * A published infographic of a regulation counts as its dissemination (Laporan Kinerja JDIHN).
 */
class InfografisController extends Controller
{
    private const GAMBAR = ['png', 'jpg', 'jpeg', 'webp'];

    public function actionIndex()
    {
        $searchModel = new InfografisSearch();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $searchModel->search(Yii::$app->request->queryParams),
        ]);
    }

    public function actionBuatPuu()
    {
        $this->requirePost();
        $tahun = $this->year(Yii::$app->request->post('tahun'));
        [$made, $left] = InfografisKelola::buatPuu($tahun, (bool) Yii::$app->request->post('terbit'));
        LogService::log(null, 'Infografis', "Buat Infografis PUU $tahun");
        Yii::$app->session->setFlash($made ? 'success' : 'info', $made
            ? "$made infografis peraturan tahun $tahun dibuat." . ($left > 0 ? " Masih ada $left: klik tombol yang sama lagi." : '')
            : "Semua peraturan tahun $tahun yang terpublikasi sudah punya infografis.");

        return $this->redirect(['index']);
    }

    public function actionBuatRingkasan()
    {
        $this->requirePost();
        $tahun = $this->year(Yii::$app->request->post('tahun'));
        InfografisKelola::buatRingkasan($tahun, (bool) Yii::$app->request->post('terbit'));
        LogService::log(null, 'Infografis', "Buat Infografis Ringkasan $tahun");
        Yii::$app->session->setFlash('success', "Infografis ringkasan tahun $tahun dibuat dari data terbaru.");

        return $this->redirect(['index']);
    }

    public function actionBuatUlang($id)
    {
        $this->requirePost();
        $model = $this->findModel($id);
        $done = InfografisKelola::buatUlang($model);
        Yii::$app->session->setFlash($done ? 'success' : 'error', $done
            ? 'Infografis digambar ulang dari data terbaru.'
            : 'Hanya infografis otomatis dari dokumen yang terpublikasi yang dapat digambar ulang.');

        return $this->redirect(['index']);
    }

    /** Staff's own design, e.g. from Canva */
    public function actionCreate()
    {
        $model = new Infografis(['tanggal' => date('Y-m-d'), 'sumber' => Infografis::UNGGAH, 'is_publish' => 0]);

        return $this->form($model);
    }

    public function actionUpdate($id)
    {
        return $this->form($this->findModel($id));
    }

    /** POST only (PostOnly) */
    public function actionPublish($id)
    {
        InfografisKelola::terbitkan($this->findModel($id), true);
        Yii::$app->session->setFlash('success', 'Infografis terbit di portal dan tercatat sebagai diseminasi peraturannya.');

        return $this->redirect(['index']);
    }

    /** POST only (PostOnly) */
    public function actionUnpublish($id)
    {
        InfografisKelola::terbitkan($this->findModel($id), false);
        Yii::$app->session->setFlash('success', 'Infografis disembunyikan dari portal.');

        return $this->redirect(['index']);
    }

    /** POST only (PostOnly) */
    public function actionHapus($id)
    {
        $model = $this->findModel($id);
        InfografisKelola::hapus($model);
        LogService::log($model->id_dokumen, 'Infografis', 'Hapus Infografis');
        Yii::$app->session->setFlash('success', 'Infografis dihapus. Gambarnya tetap ada di Penyimpanan Berkas sampai dihapus di sana.');

        return $this->redirect(['index']);
    }

    private function form(Infografis $model)
    {
        $request = Yii::$app->request;
        if ($request->isPost) {
            $post = (array) $request->post('Infografis', []);
            $model->setAttributes(array_intersect_key($post, array_flip(['judul', 'teks', 'tanggal'])));
            $doc = (int) ($post['id_dokumen'] ?? 0);
            $model->id_dokumen = $doc > 0 && DokumenJdih::find()->where(['id' => $doc, 'is_publish' => 1])->exists() ? $doc : null;
            $upload = UploadedFile::getInstanceByName('gambar');
            if ($upload !== null) {
                // UploadGuard (whole admin) already refused files whose content is not a real picture
                $ext = strtolower($upload->extension);
                if (!in_array($ext, self::GAMBAR, true)) {
                    $model->addError('gambar', 'Gambar harus PNG, JPG, atau WebP.');
                } else {
                    $name = FileHelper::sanitizeFilename($upload->name, self::GAMBAR);
                    if ($upload->saveAs(Yii::getAlias('@common/dokumen/') . $name)) {
                        $model->gambar = $name;
                        $model->gambar_kecil = null; // a new picture gets its own thumbnail
                        $model->sumber = Infografis::UNGGAH;
                        InfografisKelola::kecil($model);
                    } else {
                        $model->addError('gambar', 'Gambar tidak dapat disimpan.');
                    }
                }
            }
            if (!$model->gambar) {
                $model->addError('gambar', 'Pilih gambar infografis.');
            }
            if (!$model->hasErrors() && $model->save()) {
                InfografisKelola::sinkron($model);
                LogService::log($model->id_dokumen, 'Infografis', 'Simpan Infografis');
                Yii::$app->session->setFlash('success', 'Infografis disimpan.' . ($model->is_publish ? '' : ' Klik Terbitkan agar tampil di portal.'));

                return $this->redirect(['index']);
            }
        }

        return $this->render('form', ['model' => $model, 'peraturan' => $this->peraturan($model)]);
    }

    /** Published regulations of the last two years for the link, plus the one already linked */
    private function peraturan(Infografis $model): array
    {
        $year = new Expression('COALESCE(YEAR(tanggal_penetapan), tahun_terbit)');

        return DokumenJdih::find()->select(['judul', 'id'])->where(['is_publish' => 1, 'tipe_dokumen' => DokumenJdih::TYPE_PERATURAN, 'jenis_peraturan' => KinerjaReport::PUU_JENIS])
            ->andWhere(['or', ['>=', $year, (string) (date('Y') - 1)], ['id' => $model->id_dokumen ?: 0]])
            ->orderBy(['id' => SORT_DESC])->limit(400)->indexBy('id')->column();
    }

    private function year($tahun): int
    {
        $tahun = (int) $tahun;
        if ($tahun < 1945 || $tahun > (int) date('Y')) {
            throw new NotFoundHttpException('Tahun tidak valid.');
        }

        return $tahun;
    }

    private function requirePost(): void
    {
        if (!Yii::$app->request->isPost) {
            Yii::$app->response->headers->set('Allow', 'POST');
            throw new MethodNotAllowedHttpException('Aksi ini hanya dapat dijalankan dari tombol di halaman admin.');
        }
    }

    private function findModel($id): Infografis
    {
        return Infografis::findOne((int) $id) ?? throw new NotFoundHttpException('Infografis tidak ditemukan.');
    }
}
