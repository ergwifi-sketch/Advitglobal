'use strict';

self.addEventListener('push', function (event) {
	const payload = event.data ? event.data.json() : {};
	const notification = {
		body: payload.body || 'A new event is available in your staff calendar.',
		tag: payload.tag || 'advit-staff-calendar',
		data: { url: payload.url || '/' }
	};

	event.waitUntil(
		self.registration.showNotification(payload.title || 'ADVIT Staff Schedule', notification)
			.then(function () {
				return self.clients.matchAll({ type: 'window', includeUncontrolled: true });
			})
			.then(function (clients) {
				clients.forEach(function (client) {
					client.postMessage({ type: 'advit-staff-push' });
				});
			})
	);
});

self.addEventListener('notificationclick', function (event) {
	event.notification.close();
	const requestedUrl = event.notification.data && event.notification.data.url
		? event.notification.data.url
		: '/';
	const destination = new URL(requestedUrl, self.location.origin);
	if (destination.origin !== self.location.origin) {
		return;
	}

	event.waitUntil(
		self.clients.matchAll({ type: 'window', includeUncontrolled: true })
			.then(function (clients) {
				for (const client of clients) {
					if (typeof client.navigate === 'function') {
						return client.navigate(destination.href).then(function (navigatedClient) {
							return (navigatedClient || client).focus();
						});
					}
				}
				return self.clients.openWindow(destination.href);
			})
	);
});
