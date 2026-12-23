<?php

namespace frontend\controllers;

use common\components\DocumentCounter;
use common\components\DocumentGroup;
use common\components\TerjemahDokumen;
use common\models\MasukanPublik;
use common\models\TerjemahanDokumen;
use common\models\TerjemahanSegmen;
use frontend\models\DocumentType;
use Yii;
use yii\base\InlineAction;
use frontend\models\Dokumen;
use frontend\models\DokumenSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Public lists, detail pages and downloads of published documents.
 */
class DokumenController extends Controller
{
    /** Old list pages that are now plain filters. */
    private const LEGACY_LISTS = [
        'uu' => ['jenis_peraturan' => 'UNDANG-UNDANG'],
        'buku' => ['jenis_peraturan' => 'BUKU HUKUM'],
        'majalah' => ['jenis_peraturan' => 'MAJALAH HUKUM'],
        'ma' => ['jenis_peraturan' => 'PUTUSAN MAHKAMAH AGUNG'],
        'inggris' => ['singkatan_jenis' => 'PERATURAN BERBAHASA INGGRIS'],
        'berlaku' => ['tipe_dokumen' => Dokumen::TYPE_PERATURAN, 'status' => 'Berlaku'],
        'tberlaku' => ['tipe_dokumen' => Dokumen::TYPE_PERATURAN, 'status' => 'Tidak Berlaku'],
    ];

    public function createAction($id)
    {
        if (isset(self::LEGACY_LISTS[$id])) {
            return new InlineAction($id, $this, 'actionLegacyList');
        }

        return parent::createAction($id);
    }

    public function actionLegacyList()
    {
        return $this->redirect(['index', 'DokumenSearch' => self::LEGACY_LISTS[$this->action->id] ?? []], 301);
    }

    public function actionIndex2($id)
    {
        return $this->redirect(['index', 'DokumenSearch' => ['bentuk_peraturan' => $id]], 301);
    }

    public function actionIndex()
    {
        return $this->renderList(null, Yii::t('app', 'Dokumen Hukum'), Yii::t('app', 'Cari dan telusuri peraturan, monografi, artikel, dan putusan pengadilan.'));
    }

    public function actionPeraturan()
    {
        return $this->renderList(Dokumen::TYPE_PERATURAN, Yii::t('app', 'Peraturan'), Yii::t('app', 'Peraturan daerah, peraturan kepala daerah, keputusan, dan peraturan lainnya.'));
    }

    public function actionMonografi()
    {
        return $this->renderList(Dokumen::TYPE_MONOGRAFI, Yii::t('app', 'Monografi Hukum'), Yii::t('app', 'Naskah akademik, kajian hukum, risalah rapat, dan buku hukum.'));
    }

    public function actionArtikel()
    {
        return $this->renderList(Dokumen::TYPE_ARTIKEL, Yii::t('app', 'Artikel Hukum'), Yii::t('app', 'Artikel dan majalah hukum.'));
    }

    public function actionPutusan()
    {
        return $this->renderList(Dokumen::TYPE_PUTUSAN, Yii::t('app', 'Putusan'), Yii::t('app', 'Putusan pengadilan yang terkait dengan produk hukum daerah.'));
    }

    private function renderList(?int $type, string $title, string $description): string
    {
        $searchModel = new DokumenSearch(['tipe_dokumen' => $type]);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $searchModel->search(Yii::$app->request->queryParams),
            'title' => $title,
            'description' => $description,
        ]);
    }

    public function actionLegislationFormation($slug = null)
    {
        $group = DocumentGroup::LEGISLATION_FORMATION;
        $type = $slug ? DocumentType::findBySlugInGroup($slug, $group) : null;

        if ($slug !== null && $slug !== '' && $type === null) {
            throw new NotFoundHttpException(Yii::t('app', 'Tipe dokumen tidak ditemukan.'));
        }

        $searchModel = new DokumenSearch();
        $typeNames = $type
            ? $type->descendantTypeNames()
            : DocumentType::groupTypeNames($group);
        $dataProvider = $searchModel->searchByTypeNames(
            $typeNames,
            Yii::$app->request->queryParams
        );

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'title' => $type ? ucwords(strtolower($type->name)) : Yii::t('app', 'Dokumen Pembentukan PUU'),
            'description' => Yii::t('app', 'Dokumen dalam proses pembentukan peraturan perundang-undangan.'),
        ]);
    }

    /** Drafts and their explanatory texts that take input from the public (UU 12/2011 Pasal 96). */
    public function actionPartisipasi()
    {
        $searchModel = new DokumenSearch();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $searchModel->searchByTypeNames(MasukanPublik::JENIS, Yii::$app->request->queryParams),
            'title' => Yii::t('app', 'Partisipasi Publik'),
            'description' => Yii::t('app', 'Sampaikan masukan atas rancangan peraturan dan naskahnya: buka dokumen, lalu isi formulir Sampaikan masukan.'),
        ]);
    }

    /** A translation staff reviewed and published: original and translation side by side */
    public function actionTerjemahan($id, $bahasa)
    {
        [$document, $job] = $this->terjemahan($id, $bahasa);

        return $this->render('terjemahan', [
            'model' => $document,
            'job' => $job,
            'segmen' => TerjemahanSegmen::find()->where(['id_terjemahan' => $job->id])->orderBy('urutan')->all(),
        ]);
    }

    public function actionTerjemahanPdf($id, $bahasa)
    {
        [$document, $job] = $this->terjemahan($id, $bahasa);

        return Yii::$app->response->sendContentAsFile(TerjemahDokumen::pdf($job), 'Terjemahan-' . $bahasa . '-' . $document->id . '.pdf', ['mimeType' => 'application/pdf', 'inline' => true]);
    }

    /** @return array{0: Dokumen, 1: TerjemahanDokumen} a published document and its published translation, else 404 */
    private function terjemahan($id, $bahasa): array
    {
        $document = $this->findModel($id);
        $job = isset(TerjemahDokumen::BAHASA[$bahasa]) ? TerjemahanDokumen::findOne(['id_dokumen' => $document->id, 'bahasa' => $bahasa, 'terbit' => 1]) : null;
        if ($job === null) {
            throw new NotFoundHttpException(Yii::t('app', 'Halaman tidak ditemukan.'));
        }

        return [$document, $job];
    }

    /** POST from the form on a draft's page */
    public function actionMasukan($id)
    {
        $document = $this->findModel($id);
        if (!Yii::$app->request->isPost || !MasukanPublik::opensFor($document->jenis_peraturan)) {
            throw new NotFoundHttpException(Yii::t('app', 'Halaman tidak ditemukan.'));
        }
        $model = new MasukanPublik();
        $model->load(Yii::$app->request->post());
        if ($model->submit((int) $document->id, Yii::$app->request->userIP ?: '127.0.0.1')) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Terima kasih, masukan Anda sudah kami terima.'));
        } elseif ((string) $model->website === '') {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Masukan belum terkirim.') . ' ' . implode(' ', $model->getFirstErrors()));
        }

        return $this->redirect(['/dokumen/view', 'id' => $document->id, 'slug' => $document->getUrlSlug(), '#' => 'masukan']);
    }

    /**
     * Displays a single Dokumen model.
     * @param integer $id
     * @return mixed
     */
    public function actionView($id, $slug = null)
    {
        $model = $this->findModel($id);
        DocumentCounter::recordView((int) $model->id);
        $documentStats = DocumentCounter::getCounts((int) $model->id);

        if ($slug !== null && $slug !== $model->getUrlSlug()) {
            return $this->redirect(['/dokumen/view', 'id' => $model->id, 'slug' => $model->getUrlSlug()], 301);
        }

        $jenisperaturan = DocumentType::find()->where(['singkatan' => $model->singkatan_jenis])->one();
        if (!empty($jenisperaturan)) {
            $keywords = [
                $jenisperaturan->singkatan . ' Nomor ' . $model->nomor_peraturan . ' Tahun ' . $model->tahun_terbit,
                $jenisperaturan->singkatan . ' No. ' . $model->nomor_peraturan . ' Tahun ' . $model->tahun_terbit,
                $jenisperaturan->singkatan . ' ' . $model->nomor_peraturan . ' ' . $model->tahun_terbit,
                $jenisperaturan->singkatan . ' ' . $model->nomor_peraturan . '/' . $model->tahun_terbit,
                $jenisperaturan->singkatan . '-' . $model->nomor_peraturan . '-' . $model->tahun_terbit,
                $jenisperaturan->singkatan . '-no-' . $model->nomor_peraturan . '-tahun-' . $model->tahun_terbit,
            ];
        }

        return $this->render('view', [
            'model' => $model,
            'keywords' => $keywords ?? [],
            'documentStats' => $documentStats,
        ]);
    }

    /**
     * Finds the Dokumen model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Dokumen the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Dokumen::findPublished($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'Dokumen tidak ditemukan atau belum dipublikasikan.'));
    }


    public function actionJenis($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $rows = \frontend\models\DokumenHukum::find()->where(['parent_id' => $id])->all();
        $result = [];
        foreach ($rows as $branch) {
            $result[] = ['id' => $branch->id, 'name' => $branch->name];
        }
        return $result;
    }

    public function actionDownload($id, $docId = null)
    {
        if ($docId !== null) {
            DocumentCounter::assertFileBelongsToDocument((int) $docId, $id);
            DocumentCounter::recordDownload((int) $docId);
        }

        return \common\components\SafeDownload::sendFile('@common/dokumen', $id);
    }
}
