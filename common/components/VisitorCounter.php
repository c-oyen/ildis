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

    /** Known automated crawlers, SEO bots, and CLI probes that should not inflate visitor counts or DB writes. */
    private const BOT_PATTERN = '/(?:googlebot|bingbot|semrush|ahrefs|mj12bot|dotbot|petalbot|bytespider|gptbot|claudebot|anthropic-ai|ccbot|yandex|baidu|sogou|duckduckbot|applebot|facebookexternalhit|twitterbot|linkedinbot|telegrambot|discordbot|whatsapp|bingpreview|googleother|headlesschrome|phantomjs|scrapy|nikto|sqlmap|nmap|masscan|zgrab|censys|shodan|uptime|pingdom|statuscake|python-requests|python-urllib|go-http-client|^curl\/|^wget\/|libwww-perl|crawler|spider|slurp|(?<![a-z])bot(?![a-z])|bot\/)/i';

    public function bootstrap($app)
    {
        // Track only on web frontend requests
        if ($app instanceof \yii\web\Application && $app->id === 'app-frontend') {
            if ($this->shouldSkipBootstrapTracking($app)) {
                return;
            }
            // Prepare cookie before headers are sent, then write to DB after the response is flushed to the client.
            $cookieId = null;
            $app->response->on(\yii\web\Response::EVENT_BEFORE_SEND, function () use (&$cookieId, $app) {
                if ($app->response->statusCode >= 400) {
                    return;
                }
                $cookieId = $this->getVisitorCookieId();
            });
            $app->response->on(\yii\web\Response::EVENT_AFTER_SEND, function () use (&$cookieId, $app) {
                if ($app->response->statusCode >= 400 || $cookieId === null) {
                    return;
                }
                if (function_exists('fastcgi_finish_request')) {
                    @fastcgi_finish_request();
                }
                $this->trackVisit(null, null, $cookieId);
            });
        }
    }

    /** True when the User-Agent belongs to a search crawler, SEO bot, monitor, or CLI scraper. */
    public static function isBot(?string $userAgent): bool
    {
        $ua = trim((string) $userAgent);
        if ($ua === '') {
            return true;
        }

        return preg_match(self::BOT_PATTERN, $ua) === 1;
    }

    /** True when the current HTTP request is automated (bot, prefetch, non-GET page view, or spoofed browser) and should not increment counters. */
    public static function isAutomatedRequest(bool $forPageView = true): bool
    {
        if (!Yii::$app instanceof \yii\web\Application) {
            return false;
        }

        return self::isNonHumanHttpRequest(Yii::$app->request, $forPageView);
    }

    /**
     * Checks whether an HTTP request object looks automated (bot UA, AJAX, HEAD/non-GET page view,
     * browser prefetch/prerender, non-document Fetch Metadata, or an HTTPS scraper spoofing modern Chrome/Firefox).
     */
    public static function isNonHumanHttpRequest($request, bool $forPageView = true): bool
    {
        if (!empty($request->isAjax)) {
            return true;
        }
        if (method_exists($request, 'getMethod')) {
            $method = strtoupper((string) $request->getMethod());
            if ($method === 'HEAD' || $method === 'OPTIONS') {
                return true;
            }
            if ($forPageView && $method !== 'GET') {
                return true;
            }
        }
        $ua = '';
        if ($request instanceof \yii\web\Request || property_exists($request, 'userAgent')) {
            $ua = (string) $request->userAgent;
            if (self::isBot($ua)) {
                return true;
            }
        }

        $headers = null;
        if ($request instanceof \yii\web\Request) {
            $headers = $request->getHeaders();
        } elseif (is_object($request) && property_exists($request, 'headers') && is_object($request->headers) && method_exists($request->headers, 'get')) {
            $headers = $request->headers;
        }
        if ($headers === null) {
            return false;
        }

        $purpose = strtolower((string) $headers->get('Sec-Purpose', '') . ' ' . (string) $headers->get('Purpose', '') . ' ' . (string) $headers->get('X-Moz', ''));
        if (str_contains($purpose, 'prefetch') || str_contains($purpose, 'prerender')) {
            return true;
        }

        if ($forPageView) {
            $fetchMode = strtolower(trim((string) $headers->get('Sec-Fetch-Mode', '')));
            if ($fetchMode !== '' && $fetchMode !== 'navigate') {
                return true;
            }
            $fetchDest = strtolower(trim((string) $headers->get('Sec-Fetch-Dest', '')));
            if ($fetchDest !== '' && $fetchDest !== 'document') {
                return true;
            }
            $accept = strtolower(trim((string) $headers->get('Accept', '')));
            if ($accept !== '' && !str_contains($accept, 'text/html') && !str_contains($accept, 'application/xhtml+xml') && !str_contains($accept, '*/*')) {
                return true;
            }

            // Over HTTPS, real Chrome/Edge >= 90 and Firefox >= 90 always send Accept-Language and Sec-Fetch-Mode.
            $isHttps = strtolower((string) $headers->get('X-Forwarded-Proto', '')) === 'https'
                || ($request instanceof \yii\web\Request && $request->getIsSecureConnection())
                || (is_object($request) && property_exists($request, 'isSecureConnection') && !empty($request->isSecureConnection));
            if ($isHttps && preg_match('/(?:Chrome|Firefox)\/(?:9\d|1\d{2,})\./i', $ua) === 1) {
                if (trim((string) $headers->get('Accept-Language', '')) === '' || $fetchMode === '') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Computes the exact fingerprint for a given key (used by both runtime tracking and CLI bot cleanup).
     */
    public static function fingerprintWithKey(string $ip, string $userAgent, string $key): string
    {
        return substr(hash_hmac('sha256', $ip . '|' . $userAgent, $key), 0, 32);
    }

    /**
     * Downloads are not page views. Document detail pages still get site-wide
     * tracking here; per-document stats are added separately via DocumentCounter.
     */
    protected function shouldSkipBootstrapTracking($app): bool
    {
        $request = $app->request;
        if (self::isNonHumanHttpRequest($request, true)) {
            return true;
        }
        $path = $request->pathInfo;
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
        $today = date('Y-m-d');
        $cacheKey = $this->todayCacheKey((string) $fingerprint, $documentId, $today);
        if (Yii::$app->has('cache') && Yii::$app->cache->get($cacheKey) === $today) {
            return $today;
        }

        $last = VisitorLog::find()
            ->where(['visitor_fingerprint' => $fingerprint, 'document_id' => $documentId])
            ->max('visit_date') ?: null;

        if ($last === $today && Yii::$app->has('cache')) {
            Yii::$app->cache->set($cacheKey, $today, $this->secondsUntilMidnight());
        }

        return $last;
    }

    private function todayCacheKey(string $fingerprint, $documentId, string $today): string
    {
        return 'vlast:' . $today . ':' . $fingerprint . ':' . ($documentId === null ? '-' : (string) $documentId);
    }

    private function secondsUntilMidnight(): int
    {
        $left = strtotime('tomorrow') - time();

        return $left > 60 ? $left : 60;
    }

    public function trackVisit($documentId = null, $pageUrl = null, ?string $cookieId = null)
    {
        $request = Yii::$app->request;
        $ip = $request->userIP ?: '127.0.0.1';
        $userAgent = $request->userAgent ?: 'Unknown';
        $analyticsAllowed = Consent::allowsAnalytics();
        // Without analytics opt-in, rotate the fingerprint daily so visits cannot be linked across days.
        $fingerprint = $analyticsAllowed
            ? $this->generateFingerprint($ip, $userAgent)
            : $this->generateFingerprint(date('Y-m-d') . '|' . $ip, $userAgent);
        $cookieId = $cookieId ?? $this->getVisitorCookieId();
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
            if (Yii::$app->has('cache')) {
                Yii::$app->cache->set($this->todayCacheKey($fingerprint, $documentId, $today), $today, $this->secondsUntilMidnight());
            }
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
