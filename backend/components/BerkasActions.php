<?php

namespace backend\components;

use backend\models\DataLampiran;
use backend\models\DokumenJdih;
use backend\models\LogPustakawan;
use backend\web\components\FileHelper;
use common\components\DateHelper;
use Yii;
use yii\helpers\Html;
use yii\helpers\Inflector;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

/**
 * The "Berkas" tab of every document type: add several files at once, edit or replace one, delete one, choose the
 * PDF that goes to JDIHN or send all PDFs merged. Pages: /<type>/tambah-lampiran?id=<document>, ubah-, hapus-,
 * jdihn-lampiran?id=<file>, and jdihn-gabung, jdihn-satu?id=<document> (POST, PostOnly).
 */
trait BerkasActions
{
    public function actionTambahLampiran($id)
    {
        $dokumen = DokumenJdih::findOne((int) $id) ?? throw new NotFoundHttpException('Dokumen tidak ditemukan.');
        $model = new DataLampiran(['id_dokumen' => $dokumen->id]);
        if ($model->load(Yii::$app->request->post())) {
            $uploads = UploadedFile::getInstances($model, 'dokumen_lampiran');
            if ($uploads === []) {
                $model->addError('dokumen_lampiran', 'Pilih satu berkas atau lebih.');
            } else {
                $errors = Berkas::simpan($dokumen->id, $uploads, (string) $model->judul_lampiran, (string) $model->deskripsi_lampiran);
                $saved = count($uploads) - count($errors);
                if ($saved > 0) {
                    $this->logBerkas($dokumen->id, 'Tambah Lampiran', "menambah $saved berkas");
                    Yii::$app->session->setFlash('success', "$saved berkas berhasil ditambahkan.");
                    $this->flashGabungan(Berkas::perbaruiGabungan($dokumen->id));
                }
                if ($errors !== []) {
                    Yii::$app->session->setFlash('error', Html::encode(implode(' ', $errors))); // the flash widget prints raw HTML; names come from the uploader
                }

                return $this->redirect(['view', 'id' => $dokumen->id]);
            }
        }

        return $this->render('/document/berkas', ['model' => $model, 'dokumen' => $dokumen]);
    }

    public function actionUbahLampiran($id)
    {
        $model = $this->findBerkas($id);
        $dokumen = DokumenJdih::findOne($model->id_dokumen) ?? throw new NotFoundHttpException('Dokumen tidak ditemukan.');
        $old = $model->dokumen_lampiran;
        $post = Yii::$app->request->post($model->formName());
        if (is_array($post)) {
            // Only what the form shows; the document, order and outside link are not set from here
            $model->setAttributes(array_intersect_key($post, array_flip(['judul_lampiran', 'deskripsi_lampiran'])));
            $upload = UploadedFile::getInstance($model, 'dokumen_lampiran');
            $error = $upload ? Berkas::taruh($model, $upload) : null;
            if ($error !== null) {
                $model->addError('dokumen_lampiran', $error);
            } elseif (!$model->save()) {
                if ($upload) {
                    @unlink(Yii::getAlias('@common/dokumen/') . $model->dokumen_lampiran);
                    $model->dokumen_lampiran = $old;
                }
            } else {
                Berkas::sentuh((int) $model->id_dokumen);
                $this->logBerkas((int) $model->id_dokumen, 'Ubah Lampiran', $upload ? "mengganti berkas $old" : "mengubah keterangan berkas $old");
                Yii::$app->session->setFlash('success', 'Berkas berhasil diubah.');
                $this->flashGabungan($upload ? Berkas::perbaruiGabungan((int) $model->id_dokumen) : null);

                return $this->redirect(['view', 'id' => $model->id_dokumen]);
            }
        }

        return $this->render('/document/berkas', ['model' => $model, 'dokumen' => $dokumen]);
    }

    public function actionHapusLampiran($id)
    {
        $model = $this->findBerkas($id);
        // The file stays on disk: related documents may link to it by name
        if (!$model->delete()) {
            Yii::$app->session->setFlash('error', 'Berkas gagal dihapus.');

            return $this->redirect(['view', 'id' => $model->id_dokumen]);
        }
        Berkas::sentuh((int) $model->id_dokumen);
        $this->logBerkas((int) $model->id_dokumen, 'Hapus Lampiran', "menghapus berkas {$model->dokumen_lampiran}");
        Yii::$app->session->setFlash('success', 'Berkas dihapus dari dokumen.');
        $this->flashGabungan(Berkas::perbaruiGabungan((int) $model->id_dokumen));

        return $this->redirect(['view', 'id' => $model->id_dokumen]);
    }

    public function actionJdihnLampiran($id)
    {
        $model = $this->findBerkas($id);
        if (!Berkas::isPdf($model->dokumen_lampiran)) {
            Yii::$app->session->setFlash('error', 'JDIHN hanya menerima PDF.');

            return $this->redirect(['view', 'id' => $model->id_dokumen]);
        }
        Berkas::kirimKeJdihn($model);
        $this->logBerkas((int) $model->id_dokumen, 'Pilih Berkas JDIHN', "memilih {$model->dokumen_lampiran} untuk dikirim ke JDIHN");
        Yii::$app->session->setFlash('success', 'Berkas ini sekarang yang dikirim ke JDIHN.');

        return $this->redirect(['view', 'id' => $model->id_dokumen]);
    }

    /** POST only (PostOnly): all PDFs of the document, merged, go to JDIHN */
    public function actionJdihnGabung($id)
    {
        $dokumen = DokumenJdih::findOne((int) $id) ?? throw new NotFoundHttpException('Dokumen tidak ditemukan.');
        if (count(Berkas::pathPdf($dokumen->id)) < 2) {
            Yii::$app->session->setFlash('error', 'Penggabungan perlu dua PDF atau lebih.');

            return $this->redirect(['view', 'id' => $dokumen->id]);
        }
        [$type, $message] = Berkas::gabungkan($dokumen->id);
        $this->logBerkas($dokumen->id, 'Gabung PDF JDIHN', 'memilih gabungan semua PDF untuk dikirim ke JDIHN');
        Yii::$app->session->setFlash($type, Html::encode($message));

        return $this->redirect(['view', 'id' => $dokumen->id]);
    }

    /** POST only (PostOnly): back to the first PDF, or the one chosen */
    public function actionJdihnSatu($id)
    {
        $dokumen = DokumenJdih::findOne((int) $id) ?? throw new NotFoundHttpException('Dokumen tidak ditemukan.');
        Berkas::satuPdf($dokumen->id);
        $this->logBerkas($dokumen->id, 'Satu PDF JDIHN', 'kembali mengirim satu PDF ke JDIHN');
        Yii::$app->session->setFlash('success', 'JDIHN kembali menerima satu PDF: yang bertanda Dikirim ke JDIHN.');

        return $this->redirect(['view', 'id' => $dokumen->id]);
    }

    /** Single-button upload for a staff-prepared Braille PDF or verified .brf (never sent to JDIHN). */
    public function actionUnggahBraille($id)
    {
        $dokumen = DokumenJdih::findOne((int) $id) ?? throw new NotFoundHttpException('Dokumen tidak ditemukan.');
        $galat = null;
        if (Yii::$app->request->isPost) {
            $upload = UploadedFile::getInstanceByName('berkas_braille');
            if ($upload === null) {
                $galat = 'Pilih berkas PDF Braille atau .brf terlebih dahulu.';
            } else {
                $ext = strtolower(pathinfo($upload->name, PATHINFO_EXTENSION));
                if (!in_array($ext, ['pdf', 'brf'], true)) {
                    $galat = 'Hanya berkas PDF Braille (.pdf) atau Braille siap cetak (.brf) yang diterima.';
                } else {
                    $nama = FileHelper::sanitizeFilename($upload->name, ['pdf', 'brf']);
                    if (!$upload->saveAs(Yii::getAlias('@common/dokumen/') . $nama)) {
                        $galat = 'Berkas Braille gagal disimpan. Coba lagi; bila tetap gagal, hubungi pengelola server.';
                    } else {
                        $kolom = $ext === 'pdf' ? 'berkas_pdf' : 'berkas_brf';
                        $sekarang = date('Y-m-d H:i:s');
                        $uid = Yii::$app->user->id ? (int) Yii::$app->user->id : null;
                        Yii::$app->db->createCommand()->upsert('{{%dokumen_braille}}', [
                            'id_dokumen' => (int) $dokumen->id,
                            'sumber' => '',
                            'sidik_meta' => '',
                            'berkas_otomatis' => '',
                            'sumber_teks' => '',
                            'berkas_brf' => $kolom === 'berkas_brf' ? $nama : '',
                            'berkas_pdf' => $kolom === 'berkas_pdf' ? $nama : '',
                            'diunggah_oleh' => $uid,
                            'diunggah_pada' => $sekarang,
                        ], [
                            $kolom => $nama,
                            'diunggah_oleh' => $uid,
                            'diunggah_pada' => $sekarang,
                        ])->execute();
                        $label = $ext === 'pdf' ? 'PDF Braille' : 'berkas .brf terverifikasi';
                        $this->logBerkas((int) $dokumen->id, 'Unggah Braille', "mengunggah $label ($nama)");
                        Yii::$app->session->setFlash('success', ucfirst($label) . ' berhasil disimpan.');

                        return $this->redirect(['view', 'id' => $dokumen->id]);
                    }
                }
            }
        }

        return $this->render('/document/braille', ['dokumen' => $dokumen, 'galat' => $galat]);
    }

    /** POST only (PostOnly): detaches a staff-uploaded Braille PDF or verified .brf. */
    public function actionHapusBraille($id, string $jenis)
    {
        if (!in_array($jenis, ['pdf', 'brf'], true)) {
            throw new BadRequestHttpException('Jenis berkas Braille tidak valid.');
        }
        $dokumen = DokumenJdih::findOne((int) $id) ?? throw new NotFoundHttpException('Dokumen tidak ditemukan.');
        $kolom = $jenis === 'pdf' ? 'berkas_pdf' : 'berkas_brf';
        Yii::$app->db->createCommand()->update('{{%dokumen_braille}}', [$kolom => ''], ['id_dokumen' => (int) $dokumen->id])->execute();
        $label = $jenis === 'pdf' ? 'PDF Braille' : 'berkas .brf petugas';
        $this->logBerkas((int) $dokumen->id, 'Hapus Braille', "melepas $label");
        Yii::$app->session->setFlash('success', ucfirst($label) . ' dilepas dari dokumen.');

        return $this->redirect(['view', 'id' => $dokumen->id]);
    }

    /** @param array{0: string, 1: string}|null $result from Berkas::perbaruiGabungan() */
    private function flashGabungan(?array $result): void
    {
        if ($result !== null && $result[0] !== 'success') {
            Yii::$app->session->addFlash($result[0], Html::encode($result[1]));
        }
    }

    /** Files picked on a document's "Tambah" or "Ubah" form, once the document is saved. */
    private function berkasBaru(DataLampiran $lampiran, int $idDokumen): void
    {
        $uploads = UploadedFile::getInstances($lampiran, 'dokumen_lampiran');
        $errors = Berkas::simpan($idDokumen, $uploads, (string) $lampiran->judul_lampiran);
        $saved = count($uploads) - count($errors);
        if ($saved > 0) {
            $this->logBerkas($idDokumen, 'Tambah Lampiran', "menambah $saved berkas");
            $this->flashGabungan(Berkas::perbaruiGabungan($idDokumen));
        }
        if ($errors !== []) {
            Yii::$app->session->setFlash('error', Html::encode('Dokumen tersimpan, tetapi ' . implode(' ', $errors) . ' Unggah lagi dari tab Berkas.'));
        }
    }

    private function findBerkas($id): DataLampiran
    {
        return DataLampiran::findOne((int) $id) ?? throw new NotFoundHttpException('Berkas tidak ditemukan.');
    }

    private function logBerkas(int $idDokumen, string $aksi, string $apa): void
    {
        $log = new LogPustakawan();
        $log->dokumen_id = $idDokumen;
        $log->controller = Inflector::id2camel($this->id);
        $log->aksi = $aksi;
        $log->keterangan = 'User ' . Yii::$app->user->identity->username . " $apa pada " . DateHelper::formatIndonesian(date('Y-m-d H:i:s'));
        $log->save();
    }
}
