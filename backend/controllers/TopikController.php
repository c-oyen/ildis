<?php

namespace backend\controllers;

use common\components\LogService;
use common\components\Topik;
use frontend\components\Beranda;
use Yii;
use yii\db\Query;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;

/** Topics of the home page: list and form on one page. */
class TopikController extends Controller
{
    public function actionIndex($id = null)
    {
        $topik = $id === null ? ['id' => null, 'nama' => '', 'kata' => '', 'kata_kunci' => '', 'ikon' => 'tag', 'tampil' => 1] : $this->cari((int) $id);

        return $this->halaman($topik);
    }

    public function actionSimpan()
    {
        if (!Yii::$app->request->isPost) {
            Yii::$app->response->headers->set('Allow', 'POST');
            throw new MethodNotAllowedHttpException('Aksi ini hanya dapat dijalankan dari tombol di halaman admin.');
        }
        $isi = static function (string $nama): string {
            $nilai = Yii::$app->request->post($nama);

            return is_string($nilai) ? trim(preg_replace('/\s+/u', ' ', mb_scrub($nilai, 'UTF-8'))) : '';
        };
        $id = (int) $isi('id') ?: null;
        if ($id !== null) {
            $this->cari($id);
        }
        $baris = [
            'nama' => $isi('nama'),
            'kata' => $isi('kata'),
            'kata_kunci' => implode(', ', Topik::pecah($isi('kata_kunci'))),
            'ikon' => isset(Topik::IKON[$isi('ikon')]) ? $isi('ikon') : 'tag',
            'tampil' => $isi('tampil') === '1' ? 1 : 0,
        ];

        $salah = [];
        if ($baris['nama'] === '' || mb_strlen($baris['nama']) > 60) {
            $salah['nama'] = 'Isi nama topik, paling banyak 60 huruf.';
        } elseif ((new Query())->from('{{%topik}}')->where(['nama' => $baris['nama']])->andFilterWhere(['<>', 'id', $id])->exists()) {
            $salah['nama'] = 'Topik dengan nama ini sudah ada.';
        }
        if (mb_strlen($baris['kata']) < 3 || mb_strlen($baris['kata']) > 60) {
            $salah['kata'] = 'Isi kata yang dicari, 3 sampai 60 huruf.';
        }
        if (mb_strlen($baris['kata_kunci']) > 500) {
            $salah['kata_kunci'] = 'Kata kunci paling banyak 500 huruf.';
        }
        if ($salah) {
            return $this->halaman(['id' => $id] + $baris, $salah);
        }

        $baris += ['updated_at' => date('Y-m-d H:i:s'), '_updated_by' => Yii::$app->user->identity->username ?? null];
        $perintah = Yii::$app->db->createCommand();
        $id === null ? $perintah->insert('{{%topik}}', $baris)->execute() : $perintah->update('{{%topik}}', $baris, ['id' => $id])->execute();
        LogService::log(null, 'Topik', $id === null ? 'Tambah Topik' : 'Ubah Topik');
        Yii::$app->session->setFlash('success', Html::encode("Topik \"{$baris['nama']}\" disimpan. Beranda portal menampilkannya paling lama 10 menit lagi."));

        return $this->redirect(['index']);
    }

    /** POST only (PostOnly) */
    public function actionHapus($id)
    {
        Yii::$app->db->createCommand()->delete('{{%topik}}', ['id' => $this->cari((int) $id)['id']])->execute();
        LogService::log(null, 'Topik', 'Hapus Topik');
        Yii::$app->session->setFlash('success', 'Topik dihapus. Dokumennya tidak berubah.');

        return $this->redirect(['index']);
    }

    private function halaman(array $topik, array $salah = []): string
    {
        $daftar = Topik::daftar(true);

        return $this->render('index', [
            'topik' => $topik,
            'salah' => $salah,
            'daftar' => $daftar,
            'jumlah' => Beranda::jumlah(array_column($daftar, 'kata')),
        ]);
    }

    private function cari(int $id): array
    {
        return (new Query())->from('{{%topik}}')->where(['id' => $id])->one() ?: throw new NotFoundHttpException('Topik tidak ditemukan.');
    }
}
