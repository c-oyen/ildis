<?php

namespace common\components;

use Yii;

/**
 * Who may do what in the admin panel. This file is the only place that says which permission opens which page;
 * the database keeps only the roles, the permissions each role has, and the role of each account.
 * After changing PERMISSIONS add a migration that calls Access::sync().
 */
class Access
{
    /** Accounts, roles and sign-in security. Only superadmin has it: who can hand out roles can do everything. */
    public const SYSTEM = 'sistem.kelola';
    public const SUPERADMIN = 'superadmin';

    /** name => [group, label, explanation] */
    public const PERMISSIONS = [
        'dokumen.kelola' => ['Dokumen hukum', 'Menambah dan mengubah dokumen', 'Termasuk lampiran, subjek, status, dan daftar kelengkapan. Dokumen baru menunggu verifikasi.'],
        'dokumen.terbitkan' => ['Dokumen hukum', 'Memeriksa dan menerbitkan', 'Termasuk membatalkan publikasi, catatan verifikasi, dan memperbarui feed JDIHN.'],
        'dokumen.hapus' => ['Dokumen hukum', 'Menghapus dokumen', 'Dokumen yang dihapus tidak dapat dikembalikan.'],
        'metadata.kelola' => ['Data dan portal', 'Mengelola daftar pilihan', 'Jenis dokumen, bidang hukum, subjek, pengarang, dan sejenisnya.'],
        'berita.kelola' => ['Data dan portal', 'Mengelola berita', 'Berita langsung tampil di portal bila statusnya Terbit.'],
        'profil.kelola' => ['Data dan portal', 'Mengelola profil instansi', 'Nama, kontak, logo, halaman profil, dan footer portal.'],
        'laporan.lihat' => ['Laporan dan audit', 'Melihat statistik dan survei', 'Statistik pengunjung dan hasil survei kepuasan.'],
        'audit.lihat' => ['Laporan dan audit', 'Melihat audit aktivitas', 'Catatan siapa mengubah apa.'],
        self::SYSTEM => ['Sistem', 'Mengelola pengguna, peran, dan keamanan login', 'Khusus superadmin.'],
    ];

    /** Roles every installation has: name => [explanation, permissions of a new installation] */
    public const ROLES = [
        'operator' => ['Memasukkan dan melengkapi dokumen serta berita. Tidak dapat menerbitkan dokumen.', ['dokumen.kelola', 'metadata.kelola', 'berita.kelola']],
        'verifikator' => ['Memeriksa, menerbitkan, dan menghapus dokumen, selain semua pekerjaan operator.', [
            'dokumen.kelola', 'dokumen.terbitkan', 'dokumen.hapus', 'metadata.kelola', 'berita.kelola', 'laporan.lihat', 'audit.lihat',
        ]],
        self::SUPERADMIN => ['Semua izin, termasuk mengelola pengguna dan keamanan.', []],
    ];

    /** Every account that is signed in */
    private const EVERYONE = '';
    private const DOCUMENT = ['delete' => 'dokumen.hapus', 'inactive' => 'dokumen.terbitkan', '*' => 'dokumen.kelola'];
    private const METADATA = ['parent' => self::EVERYONE, '*' => 'metadata.kelola']; // "parent" fills drop-downs of other forms

    /** controller => permission, or action => permission with "*" for the other actions */
    private const PAGES = [
        'site' => self::EVERYONE,
        'akun' => self::EVERYONE,
        'datecontrol/parse' => self::EVERYONE,
        'gridview/export' => self::EVERYONE,

        'peraturan' => self::DOCUMENT,
        'monografi' => self::DOCUMENT,
        'artikel' => self::DOCUMENT,
        'putusan' => self::DOCUMENT,
        'dokumen-pembentukan-puu' => self::DOCUMENT,
        'verifikasi' => 'dokumen.terbitkan',
        'catatan-verifikasi' => 'dokumen.terbitkan',
        'laporan' => ['koleksi' => 'dokumen.kelola', 'generate-feed' => 'dokumen.terbitkan'],

        'bahasa' => self::METADATA,
        'bidang-hukum' => self::METADATA,
        'daerah' => self::METADATA,
        'data-subjek' => self::METADATA,
        'jenis-pengarang' => self::METADATA,
        'kabupaten' => self::METADATA,
        'kecamatan' => self::METADATA,
        'penerbit' => self::METADATA,
        'pengarang' => self::METADATA,
        'provinsi' => self::METADATA,
        'tipe-dokumen' => self::METADATA,
        'tipe-kata-kunci' => self::METADATA,
        'tipe-pengarang' => self::METADATA,
        'urusan-pemerintahan' => self::METADATA,

        'berita' => ['parent' => self::EVERYONE, '*' => 'berita.kelola'],
        'profil' => 'profil.kelola',
        'footer-link' => 'profil.kelola',
        'footer-section' => 'profil.kelola',

        'visitor-report' => 'laporan.lihat',
        'survey-kepuasan' => ['delete' => self::SYSTEM, '*' => 'laporan.lihat'],
        'log-pustakawan' => 'audit.lihat',

        'pengguna' => self::SYSTEM,
        'peran' => self::SYSTEM,
        'keamanan' => self::SYSTEM,
    ];

    /**
     * @param string $route e.g. /peraturan/delete
     * @return string|null the permission it needs, '' when every account may open it, null when the page is unknown
     */
    public static function permissionFor(string $route): ?string
    {
        $route = trim($route, '/');
        $slash = strrpos($route, '/');
        // mdm's Helper asks again for "/peraturan/*" after a refusal; no permission stands for a whole page
        if ($slash === false || str_ends_with($route, '*')) {
            return null;
        }
        $page = self::PAGES[substr($route, 0, $slash)] ?? null;

        return is_array($page) ? $page[substr($route, $slash + 1)] ?? $page['*'] ?? null : $page;
    }

    /**
     * Brings the database in line with this file. Permissions that staff gave to a role stay as they are.
     */
    public static function sync(): void
    {
        $auth = Yii::$app->authManager;
        foreach (self::PERMISSIONS as $name => [, $label]) {
            $permission = $auth->getPermission($name);
            if ($permission === null) {
                $permission = $auth->createPermission($name);
                $permission->description = $label;
                $auth->add($permission);
            } elseif ($permission->description !== $label) {
                $permission->description = $label;
                $auth->update($name, $permission);
            }
        }
        foreach (self::ROLES as $name => [$description, $permissions]) {
            if ($auth->getRole($name) === null) {
                $role = $auth->createRole($name);
                $role->description = $description;
                $auth->add($role);
                self::setPermissions($name, $permissions);
            }
        }
        // This role cannot be edited, so its text comes from here too
        $superadmin = $auth->getRole(self::SUPERADMIN);
        $superadmin->description = self::ROLES[self::SUPERADMIN][0];
        $auth->update(self::SUPERADMIN, $superadmin);
        self::setPermissions(self::SUPERADMIN, array_keys(self::PERMISSIONS));
    }

    /** @param string[] $permissions names; unknown ones are ignored, and SYSTEM for any role but superadmin */
    public static function setPermissions(string $roleName, array $permissions): void
    {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole($roleName);
        $auth->removeChildren($role);
        foreach (array_keys(self::PERMISSIONS) as $name) {
            if (in_array($name, $permissions, true) && ($name !== self::SYSTEM || $roleName === self::SUPERADMIN)) {
                $auth->addChild($role, $auth->getPermission($name));
            }
        }
    }

    /** @return array<string, \yii\rbac\Role> the fixed roles first, in the order of growing rights */
    public static function roles(): array
    {
        $roles = Yii::$app->authManager->getRoles();

        return array_replace(array_intersect_key(self::ROLES, $roles), $roles);
    }

    /** Gives an account exactly one role. */
    public static function setRole(int $userId, string $roleName): void
    {
        $auth = Yii::$app->authManager;
        $auth->revokeAll($userId);
        $auth->assign($auth->getRole($roleName), $userId);
    }
}
