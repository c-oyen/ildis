<?php

namespace backend\controllers;

use common\components\Glosarium;
use common\components\LogService;
use common\components\TerjemahDokumen;
use Yii;
use yii\data\ActiveDataProvider;
use yii\db\Query;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\MethodNotAllowedHttpException;

/** The legal glossary: how terms are translated by LibreTranslate and checked in review. */
class GlosariumController extends Controller
{
    public function actionIndex($cari = '', $bahasa = '')
    {
        $query = (new Query())->from('{{%glosarium}}')->orderBy(['istilah' => SORT_ASC, 'bahasa' => SORT_ASC]);
        $cari = mb_substr(trim((string) $cari), 0, 100);
        if ($cari !== '') {
            $query->andWhere(['or', ['like', 'istilah', $cari], ['like', 'terjemahan', $cari]]);
        }
        if (isset(TerjemahDokumen::BAHASA[$bahasa])) {
            $query->andWhere(['bahasa' => $bahasa]);
        }

        return $this->render('index', [
            'cari' => $cari,
            'bahasa' => $bahasa,
            'dataProvider' => new ActiveDataProvider(['query' => $query, 'pagination' => ['pageSize' => 50], 'sort' => false]),
        ]);
    }

    /** Adds a term, or changes it when the term already exists in that language */
    public function actionSimpan()
    {
        $this->requirePost();
        $post = Yii::$app->request->post();
        $istilah = trim(preg_replace('/\s+/u', ' ', (string) ($post['istilah'] ?? '')) ?? '');
        $terjemahan = trim(preg_replace('/\s+/u', ' ', (string) ($post['terjemahan'] ?? '')) ?? '');
        $bahasa = (string) ($post['bahasa'] ?? '');
        if ($istilah === '' || $terjemahan === '' || !isset(TerjemahDokumen::BAHASA[$bahasa]) || mb_strlen($istilah) > 150 || mb_strlen($terjemahan) > 150) {
            Yii::$app->session->setFlash('error', 'Isi istilah, bahasa, dan terjemahannya (masing-masing paling banyak 150 huruf).');

            return $this->redirect(['index']);
        }
        $now = date('Y-m-d H:i:s');
        $user = Yii::$app->user->identity->username ?? null;
        $catatan = mb_substr(trim((string) ($post['catatan'] ?? '')), 0, 255) ?: null;
        Yii::$app->db->createCommand()->upsert('{{%glosarium}}',
            ['istilah' => $istilah, 'bahasa' => $bahasa, 'terjemahan' => $terjemahan, 'catatan' => $catatan, 'updated_at' => $now, '_updated_by' => $user],
            ['terjemahan' => $terjemahan, 'catatan' => $catatan, 'updated_at' => $now, '_updated_by' => $user])->execute();
        Glosarium::lupakan();
        LogService::log(null, 'Glosarium', 'Simpan Istilah');
        Yii::$app->session->setFlash('success', Html::encode("Istilah \"$istilah\" disimpan. Berlaku untuk terjemahan berikutnya."));

        return $this->redirect(['index', 'cari' => $istilah]);
    }

    /** POST only (PostOnly) */
    public function actionHapus($id)
    {
        Yii::$app->db->createCommand()->delete('{{%glosarium}}', ['id' => (int) $id])->execute();
        Glosarium::lupakan();
        LogService::log(null, 'Glosarium', 'Hapus Istilah');
        Yii::$app->session->setFlash('success', 'Istilah dihapus.');

        return $this->redirect(['index']);
    }

    private function requirePost(): void
    {
        if (!Yii::$app->request->isPost) {
            Yii::$app->response->headers->set('Allow', 'POST');
            throw new MethodNotAllowedHttpException('Aksi ini hanya dapat dijalankan dari tombol di halaman admin.');
        }
    }
}
