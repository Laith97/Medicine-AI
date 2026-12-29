// Medicine-AI Notification Service Worker
// Handles offline capabilities for the notification system (existing assets only)

const CACHE_NAME = 'medicine-ai-notifications-v2';
const NOTIFICATION_CACHE = 'medicine-ai-notification-assets-v2';

// Only cache existing, production assets (no debug/test scripts or legacy paths)
const NOTIFICATION_ASSETS = [
    '/sounds/notification.mp3',
    '/sounds/notification-sound.js',
    '/css/custom.css',
    '/css/style.css',
    '/demos/medical/css/medical-icons.css',
    '/favicon.ico'
];

let csrfToken = '';

// Install event - cache notification assets without failing the entire install if one asset is missing
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(NOTIFICATION_CACHE)
            .then(cache => Promise.allSettled(
                NOTIFICATION_ASSETS.map(asset =>
                    cache.add(asset).catch(() => {
                        // Ignore individual missing assets
                    })
                )
            ))
            .then(() => self.skipWaiting())
    );
});

// Activate event - clean up old caches
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(cacheNames => {
            return Promise.all(
                cacheNames.map(cacheName => {
                    if (cacheName !== CACHE_NAME && cacheName !== NOTIFICATION_CACHE) {
                        return caches.delete(cacheName);
                    }
                    return Promise.resolve();
                })
            );
        }).then(() => self.clients.claim())
    );
});

// Fetch event - serve cached assets when offline
self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);

    // Only handle same-origin GET requests for notification-related assets
    if (event.request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (NOTIFICATION_ASSETS.some(asset => url.pathname === asset || url.pathname.endsWith(asset))) {
        event.respondWith(
            caches.match(event.request)
                .then(response => {
                    if (response) {
                        return response;
                    }

                    return fetch(event.request)
                        .then(fetched => {
                            if (fetched.ok && fetched.status === 200 && !fetched.headers.get('content-range')) {
                                const responseClone = fetched.clone();
                                caches.open(NOTIFICATION_CACHE)
                                    .then(cache => cache.put(event.request, responseClone))
                                    .catch(() => {});
                            }
                            return fetched;
                        })
                        .catch(() => {
                            if (url.pathname.includes('notification.mp3')) {
                                return new Response('', { status: 404 });
                            }
                            return new Response('', { status: 503 });
                        });
                })
        );
    }
});

// Background sync for missed notifications
self.addEventListener('sync', event => {
    if (event.tag === 'notification-sync') {
        event.waitUntil(syncMissedNotifications());
    }
});

// Push event for handling push notifications
self.addEventListener('push', event => {
    if (!event.data) {
        return;
    }

    let data = {};
    try {
        data = event.data.json();
    } catch (e) {
        try {
            data = { message: event.data.text() };
        } catch (err) {
            data = {};
        }
    }

    const options = {
        body: data.message || 'You have a new notification',
        icon: '/favicon.ico',
        badge: '/favicon.ico',
        vibrate: [200, 100, 200],
        data: {
            url: data.url || '/',
            notificationId: data.id
        },
        actions: [
            {
                action: 'view',
                title: 'View',
                icon: '/favicon.ico'
            },
            {
                action: 'dismiss',
                title: 'Dismiss',
                icon: '/favicon.ico'
            }
        ],
        requireInteraction: true,
        silent: false
    };

    event.waitUntil(
        self.registration.showNotification(data.title || 'Medicine-AI', options)
            .then(() => storeNotificationLocally(data))
    );
});

// Notification click event
self.addEventListener('notificationclick', event => {
    event.notification.close();

    const url = event.notification.data?.url || '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true })
            .then(clientList => {
                for (let i = 0; i < clientList.length; i++) {
                    const client = clientList[i];
                    if (client.url === url && 'focus' in client) {
                        return client.focus();
                    }
                }

                if (clients.openWindow) {
                    return clients.openWindow(url);
                }
                return undefined;
            })
    );
});

// Message event for communication with the main thread
self.addEventListener('message', event => {
    if (!event.data || typeof event.data !== 'object') {
        return;
    }

    const { type, data } = event.data;

    switch (type) {
        case 'UPDATE_CSRF_TOKEN':
            csrfToken = typeof data === 'string' ? data : (data?.token || '');
            break;

        case 'STORE_NOTIFICATION':
            storeNotificationLocally(data);
            break;

        case 'GET_STORED_NOTIFICATIONS':
            getStoredNotifications().then(notifications => {
                const port = event.ports && event.ports[0];
                if (port) {
                    port.postMessage({
                        type: 'STORED_NOTIFICATIONS',
                        notifications: notifications
                    });
                }
            });
            break;

        case 'CLEAR_STORED_NOTIFICATIONS':
            clearStoredNotifications();
            break;

        case 'SYNC_NOTIFICATIONS':
            syncMissedNotifications();
            break;

        default:
            break;
    }
});

// Store notification locally using IndexedDB
async function storeNotificationLocally(notification) {
    try {
        const db = await openNotificationDB();
        const transaction = db.transaction(['notifications'], 'readwrite');
        const store = transaction.objectStore('notifications');

        if (!notification.timestamp) {
            notification.timestamp = Date.now();
        }

        await new Promise((resolve, reject) => {
            const request = store.put(notification);
            request.onsuccess = () => resolve();
            request.onerror = () => reject(request.error);
        });

        notifyClients('notification-stored', notification);
    } catch (error) {
        // Failed to store notification locally
    }
}

// Get stored notifications from IndexedDB
async function getStoredNotifications() {
    try {
        const db = await openNotificationDB();
        const transaction = db.transaction(['notifications'], 'readonly');
        const store = transaction.objectStore('notifications');

        return new Promise((resolve, reject) => {
            const request = store.getAll();
            request.onsuccess = () => resolve(request.result || []);
            request.onerror = () => reject(request.error);
        });
    } catch (error) {
        return [];
    }
}

// Clear stored notifications
async function clearStoredNotifications() {
    try {
        const db = await openNotificationDB();
        const transaction = db.transaction(['notifications'], 'readwrite');
        const store = transaction.objectStore('notifications');

        await new Promise((resolve, reject) => {
            const request = store.clear();
            request.onsuccess = () => resolve();
            request.onerror = () => reject(request.error);
        });
    } catch (error) {
        // Failed to clear stored notifications
    }
}

// Sync missed notifications when connection is restored
async function syncMissedNotifications() {
    try {
        const storedNotifications = await getStoredNotifications();

        if (storedNotifications.length === 0) {
            return;
        }

        for (const notification of storedNotifications) {
            try {
                const response = await fetch('/api/notifications/sync', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(notification)
                });

                if (response.ok) {
                    await removeNotificationFromStorage(notification.id);
                }
            } catch (error) {
                // Error syncing notification
            }
        }

        notifyClients('notifications-synced', { count: storedNotifications.length });
    } catch (error) {
        // Failed to sync missed notifications
    }
}

// Remove notification from local storage
async function removeNotificationFromStorage(notificationId) {
    try {
        if (!notificationId) return;

        const db = await openNotificationDB();
        const transaction = db.transaction(['notifications'], 'readwrite');
        const store = transaction.objectStore('notifications');

        await new Promise((resolve, reject) => {
            const request = store.delete(notificationId);
            request.onsuccess = () => resolve();
            request.onerror = () => reject(request.error);
        });
    } catch (error) {
        // Failed to remove notification from storage
    }
}

// Open IndexedDB for notifications
function openNotificationDB() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open('MedicineAINotifications', 1);

        request.onerror = () => reject(request.error);
        request.onsuccess = () => resolve(request.result);
        request.onupgradeneeded = (event) => {
            const db = event.target.result;
            if (!db.objectStoreNames.contains('notifications')) {
                const store = db.createObjectStore('notifications', { keyPath: 'id' });
                store.createIndex('timestamp', 'timestamp', { unique: false });
            }
        };
    });
}

// Notify all clients about events
async function notifyClients(eventType, data) {
    const clientList = await self.clients.matchAll();
    clientList.forEach(client => {
        client.postMessage({
            type: eventType,
            data: data
        });
    });
}

// Periodic sync for regular notification checks (if supported)
self.addEventListener('periodicsync', event => {
    if (event.tag === 'notification-check') {
        event.waitUntil(checkForNewNotifications());
    }
});

// Check for new notifications periodically
async function checkForNewNotifications() {
    try {
        const response = await fetch('/api/notifications/check', {
            headers: {
                'Accept': 'application/json'
            }
        });

        if (response.ok) {
            const data = await response.json();
            if (data.notifications && data.notifications.length > 0) {
                for (const notification of data.notifications) {
                    await storeNotificationLocally(notification);
                }
                notifyClients('new-notifications-found', data.notifications);
            }
        }
    } catch (error) {
        // Failed to check for new notifications
    }
}
