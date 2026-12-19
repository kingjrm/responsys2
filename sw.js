const CACHE_NAME = 'osm-tiles-cache-v1';
const MAX_TILES = 200; // limit cached tiles for mobile

self.addEventListener('fetch', event => {
    const url = event.request.url;
    if (url.includes('tile.openstreetmap.org')) {
        event.respondWith(
            caches.open(CACHE_NAME).then(async cache => {
                const cachedResponse = await cache.match(event.request);
                if (cachedResponse) return cachedResponse;
                const response = await fetch(event.request);
                cache.put(event.request, response.clone());
                trimCache(cache, MAX_TILES);
                return response;
            })
        );
    }
});

async function trimCache(cache, maxItems) {
    const keys = await cache.keys();
    if (keys.length > maxItems) await cache.delete(keys[0]);
}