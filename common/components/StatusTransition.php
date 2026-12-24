<?php

namespace common\components;

use backend\models\DataStatus;
use backend\models\DokumenJdih;
use backend\models\Peraturan;
use Yii;

/**
 * Keeps the legal status of two related regulations in step (docs/adr/ADR-0004).
 * Each relation is stored twice: "A mencabut B" and "B dicabut A".
 */
class StatusTransition
{
    private const RECIPROCAL = [
        'mencabut' => 'dicabut',
        'dicabut' => 'mencabut',
        'mengubah' => 'diubah',
        'diubah' => 'mengubah',
    ];

    /**
     * Saves the relation, its counterpart and both statuses, or nothing at all.
     * On failure the reason is in $relation->errors.
     */
    public static function apply(DataStatus $relation): bool
    {
        return self::transactional(static fn () => self::applyRelation($relation));
    }

    public static function replace(DataStatus $old, DataStatus $new): bool
    {
        return self::transactional(static function () use ($old, $new) {
            self::revertRelation($old);

            return self::applyRelation($new);
        });
    }

    public static function revert(DataStatus $relation): void
    {
        self::transactional(static function () use ($relation) {
            self::revertRelation($relation);

            return true;
        });
    }

    private static function applyRelation(DataStatus $relation): bool
    {
        if (!$relation->validate()) {
            return false;
        }

        $document = Peraturan::findOne($relation->id_dokumen);
        $action = $relation->status_peraturan;
        $opposite = self::RECIPROCAL[$action] ?? null;

        if ($opposite === null) {
            $document->status = $action;
            $document->status_terakhir = $action;

            return $relation->save(false) && $document->save(false);
        }

        $target = Peraturan::findOne(['id' => $relation->id_dokumen_target, 'tipe_dokumen' => DokumenJdih::TYPE_PERATURAN]);
        if ($target === null) {
            $relation->addError('id_dokumen_target', 'Pilih peraturan yang dituju.');
        } elseif ((int) $target->id === (int) $document->id) {
            $relation->addError('id_dokumen_target', 'Peraturan tidak dapat merujuk dirinya sendiri.');
        } elseif (in_array($action, ['mencabut', 'mengubah'], true) && $target->status === 'Tidak Berlaku') {
            $relation->addError('id_dokumen_target', 'Peraturan yang dituju sudah tidak berlaku.');
        } elseif (DataStatus::find()->where([
            'id_dokumen' => $document->id,
            'id_dokumen_target' => $target->id,
            'status_peraturan' => $action,
        ])->exists()) {
            $relation->addError('id_dokumen_target', 'Hubungan ini sudah tercatat.');
        }
        if ($relation->hasErrors()) {
            return false;
        }

        $values = ['id_dokumen' => $target->id, 'id_dokumen_target' => (string) $document->id, 'status_peraturan' => $opposite];
        // Migrated relations often exist on one side only: recording the missing side must not double the other
        $counterpart = DataStatus::findOne($values)
            ?? new DataStatus($values + ['tanggal_perubahan' => $relation->tanggal_perubahan]);

        return $relation->save(false)
            && $counterpart->save(false)
            && self::refresh($document, $action)
            && self::refresh($target, $opposite);
    }

    private static function revertRelation(DataStatus $relation): void
    {
        $action = $relation->status_peraturan;
        $opposite = self::RECIPROCAL[$action] ?? null;
        $relation->delete();

        if ($opposite !== null && $relation->id_dokumen_target) {
            DataStatus::deleteAll([
                'id_dokumen' => $relation->id_dokumen_target,
                'id_dokumen_target' => (string) $relation->id_dokumen,
                'status_peraturan' => $opposite,
            ]);
        }

        foreach ([[$relation->id_dokumen, $action], [$relation->id_dokumen_target, $opposite]] as [$id, $removed]) {
            $document = $id ? Peraturan::findOne($id) : null;
            if ($document === null) {
                continue;
            }
            $revoked = DataStatus::find()->where(['id_dokumen' => $id, 'status_peraturan' => 'dicabut'])->exists();
            // A migrated note "-" never set the status, so removing it must not bring the regulation back into force
            if (!$revoked && ($removed === 'dicabut' || ($removed === '-' && $document->status === '-'))) {
                $document->status = 'Berlaku';
            }
            $last = DataStatus::find()->where(['id_dokumen' => $id])->orderBy(['id' => SORT_DESC])->one();
            $document->status_terakhir = $last->status_peraturan ?? '';
            $document->save(false);
        }
    }

    /** Only a revocation changes whether a regulation is in force; amending one never revives a revoked one. */
    private static function refresh(Peraturan $document, string $action): bool
    {
        if ($action === 'dicabut') {
            $document->status = 'Tidak Berlaku';
        } elseif (!$document->status) {
            $document->status = 'Berlaku';
        }
        $document->status_terakhir = $action;

        return $document->save(false);
    }

    private static function transactional(callable $work): bool
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $ok = $work();
            $ok ? $transaction->commit() : $transaction->rollBack();

            return $ok;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }
}
