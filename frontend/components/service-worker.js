// Service worker of the public site. SiteController::actionServiceWorker() puts VERSION, SHELL and OFFLINE in front.
// Pages always come from the network: they open a session and carry a form token, so they are never stored.
// Only the theme files are kept, and the offline page is shown when a page cannot be loaded.

var CACHE = 'jdih-' + VERSION;
var ROOT = new URL(self.registration.scope).pathname;

function under(url, folders) {
    return folders.some(function (folder) { return url.pathname.indexOf(ROOT + folder) === 0; });
}

self.addEventListener('install', function (event) {
    event.waitUntil(caches.open(CACHE).then(function (cache) {
        // Without cookies: what is stored belongs to no visitor
        return cache.addAll(SHELL.map(function (url) { return new Request(url, { credentials: 'omit', cache: 'reload' }); }));
    }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (event) {
    event.waitUntil(caches.keys().then(function (keys) {
        return Promise.all(keys.filter(function (key) {
            return key.indexOf('jdih-') === 0 && key !== CACHE;
        }).map(function (key) { return caches.delete(key); }));
    }).then(function () { return self.clients.claim(); }));
});

self.addEventListener('fetch', function (event) {
    var request = event.request;
    var url = new URL(request.url);
    // Only GET on this site; the admin, document files and downloads go straight to the network
    if (request.method !== 'GET' || url.origin !== self.location.origin
        || under(url, ['administrasi', 'common/dokumen/', 'dokumen/download', 'berita/braille', 'infografis/braille', 'statistik/braille', 'site/braille'])) {
        return;
    }
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(function () {
            return caches.match(OFFLINE).then(function (page) { return page || Response.error(); });
        }));
        return;
    }
    // Theme files: answer from the cache at once and refresh it in the background
    if (under(url, ['frontend/assets/', 'images/'])) {
        event.respondWith(caches.open(CACHE).then(function (cache) {
            return cache.match(request).then(function (cached) {
                var fresh = fetch(request).then(function (response) {
                    if (response.ok && response.type === 'basic') {
                        cache.put(request, response.clone());
                    }
                    return response;
                });
                if (!cached) {
                    return fresh;
                }
                event.waitUntil(fresh.catch(function () { /* offline: the cached copy stays */ }));
                return cached;
            });
        }));
    }
});
