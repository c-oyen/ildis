<?php
namespace common\components;

use Yii;
use yii\base\Component;
use yii\base\BootstrapInterface;
use common\models\VisitorLog;
use common\models\VisitorStats;

class VisitorCounter extends Component implements BootstrapInterface
{
    /** @deprecated Kept for config BC; unique visits are now once-per-calendar-day. */
    public $deduplicateWindowMinutes = 30;
    public $cookieName = '__visitor_id';
    public $cookieExpiryDays = 180;

    public function bootstrap($app)
    {
        // Track only on web frontend requests
        if ($app instanceof \yii\web\Application && $app->id === 'app-frontend') {
            if ($this->shouldSkipBootstrapTracking($app)) {
                return;
            }
            $this->trackVisit();
        }
    }

    /**
     * Downloads are not page views. Document detail pages still get site-wide
     * tracking here; per-document stats are added separately via DocumentCounter.
     */
    protected function shouldSkipBootstrapTracking($app): bool
    {
        $path = $app->request->pathInfo;
        if ($app->request->isAjax) {
            return true; // a part of a page already counted, such as the statistics after a filter change
        }
        if ($path === '') {
            return false;
        }

        return strpos($path, 'dokumen/download') === 0
            || in_array($path, [
                'manifest.webmanifest',
                'sitemap.xml',
                'statistik/unduh',
                'dokumen/saran',
                'peraturan.atom',
                'sw.js',
                'offline',
                'berita/braille',
                'infografis/braille',
                'statistik/braille',
                'site/braille',
            ], true); // fetched by software or file downloads, not page views
    }

    public function generateFingerprint($ip, $userAgent)
    {
        // Keyed: a plain hash of an IP address can be reversed by trying every address
        $key = Yii::$app->request->cookieValidationKey ?? '';

        return substr(hash_hmac('sha256', $ip . '|' . $userAgent, (string) $key), 0, 32);
    }

    public function getVisitorCookieId()
    {
        if (!Consent::allowsAnalytics()) {
            // No tracking cookie without opt-in; also removes the one left after consent is withdrawn
            if (isset($_COOKIE[$this->cookieName])) {
                Yii::$app->response->cookies->remove($this->cookieName);
            }
            return 'no-consent-' . date('Ymd');
        }

        $cookies = Yii::$app->request->cookies;
        $cookieId = $cookies->getValue($this->cookieName, null);

        if (!$cookieId) {
            $cookieId = $this->generateUuid();
            Yii::$app->response->cookies->add(new \yii\web\Cookie([
                'name' => $this->cookieName,
                'value' => $cookieId,
                'expire' => time() + 86400 * $this->cookieExpiryDays,
                'httpOnly' => true,
                'secure' => getenv('YII_ENV') === 'prod',
                'sameSite' => 'Lax',
            ]));
        }

        return $cookieId;
    }

    protected function generateUuid()
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * True if this fingerprint has no prior log today for the given document scope.
     * (Once-per-day unique visitor — aligns with COUNT(DISTINCT visitor_fingerprint).)
     */
    public function isUniqueVisit($fingerprint, $documentId)
    {
        return $this->isFirstVisitInRange($fingerprint, $documentId, date('Y-m-d'));
    }

    /**
     * True if fingerprint has no prior visit on/after $fromDate for the document scope.
     */
    public function isFirstVisitInRange($fingerprint, $documentId, $fromDate)
    {
        $last = $this->lastVisit($fingerprint, $documentId);

        return $last === null || $last < $fromDate;
    }

    private function lastVisit($fingerprint, $documentId): ?string
    {
        return VisitorLog::find()
            ->where(['visitor_fingerprint' => $fingerprint, 'document_id' => $documentId])
            ->max('visit_date') ?: null;
    }

    public function trackVisit($documentId = null, $pageUrl = null)
    {
        $request = Yii::$app->request;
        $ip = $request->userIP ?: '127.0.0.1';
        $userAgent = $request->userAgent ?: 'Unknown';
        $analyticsAllowed = Consent::allowsAnalytics();
        // Without analytics opt-in, rotate the fingerprint daily so visits cannot be linked across days.
        $fingerprint = $analyticsAllowed
            ? $this->generateFingerprint($ip, $userAgent)
            : $this->generateFingerprint(date('Y-m-d') . '|' . $ip, $userAgent);
        $cookieId = $this->getVisitorCookieId();
        $pageUrl = strtok($pageUrl ?: $request->absoluteUrl, '?'); // what someone searched for is not kept
        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $monthStart = date('Y-m-01');
        $yearStart = date('Y-01-01');

        // Read before the insert, so the new row is not counted
        $last = $this->lastVisit($fingerprint, $documentId);
        $isFirstSince = static fn (string $date): int => (int) ($last === null || $last < $date);

        $log = new VisitorLog();
        $log->visitor_fingerprint = $fingerprint;
        $log->visitor_cookie_id = $cookieId;
        $log->document_id = $documentId;
        $log->page_url = $pageUrl;
        $log->visit_date = $today;
        $log->visit_time = $now;
        $log->is_unique = $isFirstSince($today);

        try {
            // One transaction: one write to disk instead of six
            Yii::$app->db->transaction(function () use ($log, $documentId, $isFirstSince, $today, $weekStart, $monthStart, $yearStart) {
                $log->save();
                foreach ([
                    VisitorStats::TYPE_DAILY => $today,
                    VisitorStats::TYPE_WEEKLY => $weekStart,
                    VisitorStats::TYPE_MONTHLY => $monthStart,
                    VisitorStats::TYPE_YEARLY => $yearStart,
                    VisitorStats::TYPE_ALL_TIME => '1970-01-01',
                ] as $type => $date) {
                    $this->addToStat($type, $date, $documentId, $isFirstSince($date));
                }
            });
        } catch (\yii\db\Exception $e) {
            Yii::error('VisitorCounter insertion failed: ' . $e->getMessage());
            return false;
        }

        return true;
    }

    private function addToStat(string $type, string $date, $documentId, int $unique): void
    {
        $key = ['stat_type' => $type, 'stat_date' => $date, 'document_id' => $documentId];
        // The database adds up, so two visits at the same moment are both counted
        if (!VisitorStats::updateAllCounters(['total_visits' => 1, 'unique_visits' => $unique], $key)) {
            (new VisitorStats($key + ['total_visits' => 1, 'unique_visits' => $unique]))->save();
        }
    }
}
