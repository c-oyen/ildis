<?php

namespace common\components;

use common\models\User;
use Yii;
use yii\db\Query;
use yii\web\Cookie;

/**
 * Second step of an admin sign-in: after the password, a link and a 6-digit code go to the user's office
 * mailbox. Both work once, for ten minutes, and only in the browser where the password was typed.
 * A superadmin manages it at /administrasi/keamanan.
 */
class LoginLink
{
    public const TRUST_DAYS = 30;
    private const LIFETIME = 600;
    private const MAX_TRIES = 5;
    private const MAX_MAILS = 5; // per user in 15 minutes
    private const SESSION = 'loginLink';
    private const DEVICE_COOKIE = 'ildis-device';

    // ---- Settings

    public static function enabled(): bool
    {
        return self::setting('login_link') === '1';
    }

    public static function setEnabled(bool $on): void
    {
        self::save('login_link', $on ? '1' : '0');
    }

    /** @return string[] e.g. ['contoh.go.id']; empty means every domain */
    public static function domains(): array
    {
        return array_filter(explode("\n", self::setting('email_domains')));
    }

    /**
     * @param string $text domains separated by lines, commas or spaces, with or without @
     * @return string|null what is wrong, or null when saved
     */
    public static function saveDomains(string $text): ?string
    {
        $domains = [];
        foreach (preg_split('/[\s,;]+/', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) as $domain) {
            $domain = ltrim($domain, '@');
            if (!filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || !str_contains($domain, '.')) {
                return "\"$domain\" bukan nama domain yang benar. Contoh: contoh.go.id";
            }
            $domains[$domain] = $domain;
        }
        self::save('email_domains', implode("\n", $domains));

        return null;
    }

    /** @return string|null why this address may not be used, or null */
    public static function emailProblem(string $email): ?string
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Alamat email tidak benar.';
        }
        $domains = self::domains();
        // The whole domain must match: neither sub.contoh.go.id nor contoh.go.id.example.com passes for contoh.go.id
        if ($domains && !in_array(mb_strtolower(substr(strrchr($email, '@'), 1)), $domains, true)) {
            return 'Email harus memakai domain @' . implode(' atau @', $domains) . '.';
        }

        return null;
    }

    // ---- Sending

    /**
     * @param string $purpose 'login', or 'aktifkan' to prove that mail arrives before the step is switched on
     * @return string|null what went wrong, or null when the mail is sent
     */
    public static function send(User $user, string $purpose = 'login'): ?string
    {
        $from = (string) getenv('MAILER_FROM');
        $problem = self::emailProblem((string) $user->email);
        if ($problem !== null || $from === '') {
            AuthLogger::log('login_link_refused', ['username' => $user->username, 'reason' => $problem ?? 'MAILER_FROM is empty']);
            return $problem !== null
                ? "Email akun ini ($user->email) tidak diizinkan. Hubungi superadmin."
                : 'Pengiriman email belum diatur di server. Hubungi superadmin.';
        }

        $counter = [self::class, 'sent', $user->id];
        $sent = (int) Yii::$app->cache->get($counter);
        if ($sent >= self::MAX_MAILS) {
            return 'Terlalu banyak permintaan. Coba lagi dalam 15 menit.';
        }
        Yii::$app->cache->set($counter, $sent + 1, 900);

        $token = Yii::$app->security->generateRandomString(43);
        $code = sprintf('%06d', random_int(0, 999999));
        $link = rtrim((string) getenv('PUBLIC_DOMAIN'), '/') . Yii::$app->urlManager->createUrl(['/site/tautan-masuk', 'token' => $token]);
        try {
            $ok = Yii::$app->mailer
                ->compose(['html' => 'loginLink-html', 'text' => 'loginLink-text'], [
                    'user' => $user,
                    'link' => $purpose === 'login' ? $link : null,
                    'code' => $code,
                    'minutes' => self::LIFETIME / 60,
                ])
                ->setFrom([$from => 'Administrasi JDIH'])
                ->setTo($user->email)
                ->setSubject($purpose === 'login' ? 'Masuk ke Administrasi JDIH' : "Kode uji Administrasi JDIH: $code")
                ->send();
        } catch (\Throwable $e) {
            Yii::error('Login mail failed: ' . $e->getMessage(), __METHOD__);
            $ok = false;
        }
        if (!$ok) {
            return 'Email tidak terkirim. Coba lagi, atau hubungi superadmin.';
        }

        Yii::$app->session->set(self::SESSION, [
            'user' => $user->id,
            'purpose' => $purpose,
            'token' => $token,
            'code' => $code,
            'expires' => time() + self::LIFETIME,
            'tries' => 0,
        ]);
        AuthLogger::log('login_link_sent', ['username' => $user->username]);

        return null;
    }

    /** The user who is waiting for a mail in this browser. */
    public static function pendingUser(string $purpose = 'login'): ?User
    {
        $pending = Yii::$app->session->get(self::SESSION);
        if (!$pending || $pending['purpose'] !== $purpose || $pending['expires'] < time()) {
            return null;
        }

        return User::findIdentity($pending['user']);
    }

    /** b***i@contoh.go.id */
    public static function maskedEmail(User $user): string
    {
        [$name, $domain] = explode('@', $user->email, 2);

        return mb_substr($name, 0, 1) . '***' . (mb_strlen($name) > 2 ? mb_substr($name, -1) : '') . '@' . $domain;
    }

    // ---- Checking

    /** @return User|null the user, once; null when the code or link is wrong, used or too old */
    public static function redeem(string $secret, string $purpose = 'login'): ?User
    {
        $user = self::pendingUser($purpose);
        if ($user === null) {
            return null;
        }
        $session = Yii::$app->session;
        $pending = $session->get(self::SESSION);
        $secret = preg_replace('/\s+/', '', $secret);
        if (hash_equals($pending['token'], $secret) || hash_equals($pending['code'], $secret)) {
            $session->remove(self::SESSION);
            return $user;
        }

        AuthLogger::log('login_link_wrong', ['username' => $user->username]);
        if (++$pending['tries'] >= self::MAX_TRIES) {
            $session->remove(self::SESSION);
        } else {
            $session->set(self::SESSION, $pending);
        }

        return null;
    }

    // ---- Trusted computers: no mail for 30 days. Changing the password or the e-mail address ends the trust.

    public static function isTrusted(User $user): bool
    {
        // Yii signs this cookie, so it cannot be made or changed by a visitor
        $parts = explode('|', (string) Yii::$app->request->cookies->getValue(self::DEVICE_COOKIE));

        return count($parts) === 3 && (int) $parts[0] === (int) $user->id && (int) $parts[1] > time()
            && hash_equals(self::accountState($user), $parts[2]);
    }

    public static function trust(User $user): void
    {
        $expires = time() + self::TRUST_DAYS * 86400;
        Yii::$app->response->cookies->add(new Cookie([
            'name' => self::DEVICE_COOKIE,
            'value' => "$user->id|$expires|" . self::accountState($user),
            'expire' => $expires,
            'httpOnly' => true,
            'secure' => getenv('YII_ENV') !== 'dev',
            'sameSite' => Cookie::SAME_SITE_STRICT,
        ]));
    }

    private static function accountState(User $user): string
    {
        return hash_hmac('sha256', $user->password_hash . '|' . $user->email, (string) Yii::$app->request->cookieValidationKey);
    }

    private static function setting(string $name): string
    {
        return (string) (new Query())->select('value')->from('{{%security_setting}}')->where(['name' => $name])->scalar();
    }

    private static function save(string $name, string $value): void
    {
        Yii::$app->db->createCommand()->upsert('{{%security_setting}}', ['name' => $name, 'value' => $value])->execute();
    }
}
