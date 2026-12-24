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
    /** Accounts and sign-in security. Only admin has it: who can hand out roles can do everything. */
    public const SYSTEM = 'sistem.kelola';
    public const ADMIN = 'admin';
    public const OPERATOR = 'operator';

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
        self::SYSTEM => ['Sistem', 'Mengelola pengguna dan keamanan login', 'Khusus admin.'],
    ];

    /** The only roles, in the order of growing rights: name => explanation. Operator has every permission but SYSTEM. */
    public const ROLES = [
        self::OPERATOR => 'Mengelola semua dokumen, berita, dan data portal. Tidak dapat mengelola pengguna.',
        self::ADMIN => 'Semua pekerjaan, termasuk mengelola pengguna dan keamanan login.',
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
        'laporan' => ['koleksi' => 'dokumen.kelola', 'kinerja' => 'dokumen.kelola', 'kinerja-pdf' => 'dokumen.kelola', 'kinerja-zip' => 'dokumen.kelola', 'lengkapi' => 'dokumen.kelola', 'lengkapi-bidang' => 'dokumen.kelola', 'lengkapi-tautan' => 'dokumen.kelola', 'lengkapi-subjek' => 'dokumen.kelola', 'generate-feed' => 'dokumen.terbitkan'],
        'masukan-publik' => ['hapus' => 'dokumen.hapus', '*' => 'dokumen.kelola'],
        'infografis' => ['hapus' => 'dokumen.hapus', '*' => 'dokumen.kelola'],
        'terjemahan' => 'dokumen.kelola',
        'glosarium' => ['hapus' => 'dokumen.hapus', '*' => 'dokumen.kelola'],
        'penyimpanan' => ['hapus' => 'dokumen.hapus', '*' => 'dokumen.kelola'],

        'bahasa' => self::METADATA,
        'bidang-hukum' => self::METADATA,
        'daerah' => self::METADATA,
        'data-subjek' => self::METADATA,
        'jenis-pengarang' => self::METADATA,
        'penerbit' => self::METADATA,
        'pengarang' => self::METADATA,
        'tipe-dokumen' => self::METADATA,
        'tipe-kata-kunci' => self::METADATA,
        'tipe-pengarang' => self::METADATA,
        'urusan-pemerintahan' => self::METADATA,

        'berita' => ['parent' => self::EVERYONE, '*' => 'berita.kelola'],
        'profil' => 'profil.kelola',
        'topik' => 'profil.kelola',
        'footer-link' => 'profil.kelola',
        'footer-section' => 'profil.kelola',

        'visitor-report' => 'laporan.lihat',
        'survey-kepuasan' => ['delete' => self::SYSTEM, '*' => 'laporan.lihat'],
        'log-pustakawan' => 'audit.lihat',

        'pengguna' => self::SYSTEM,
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
     * Brings the database in line with this file: both roles get their text and permissions from here.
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
        foreach (self::ROLES as $name => $description) {
            $role = $auth->getRole($name);
            if ($role === null) {
                $role = $auth->createRole($name);
                $role->description = $description;
                $auth->add($role);
            } elseif ($role->description !== $description) {
                $role->description = $description;
                $auth->update($name, $role);
            }
            self::setPermissions($name, array_keys(self::PERMISSIONS));
        }
    }

    /** @param string[] $permissions names; unknown ones are ignored, and SYSTEM for any role but admin */
    public static function setPermissions(string $roleName, array $permissions): void
    {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole($roleName);
        $auth->removeChildren($role);
        foreach (array_keys(self::PERMISSIONS) as $name) {
            if (in_array($name, $permissions, true) && ($name !== self::SYSTEM || $roleName === self::ADMIN)) {
                $auth->addChild($role, $auth->getPermission($name));
            }
        }
    }

    /** @return array<string, \yii\rbac\Role> the roles of ROLES that exist, in that order */
    public static function roles(): array
    {
        $roles = Yii::$app->authManager->getRoles();

        return array_replace(array_intersect_key(self::ROLES, $roles), array_intersect_key($roles, self::ROLES));
    }

    /** Gives an account exactly one role. */
    public static function setRole(int $userId, string $roleName): void
    {
        $auth = Yii::$app->authManager;
        $auth->revokeAll($userId);
        $auth->assign($auth->getRole($roleName), $userId);
    }
}
