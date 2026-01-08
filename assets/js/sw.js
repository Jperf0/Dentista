// Service Worker for Web Push
// Shows basic notifications for dental reminders

self.addEventListener('push', (event) => {
  let data = {};
  try {
    data = event.data ? event.data.json() : {};
  } catch (err) {
    data = {};
  }

  const title = data.title || 'Consultorio Dental';
  const options = {
    body: data.body || 'Tienes un recordatorio de cita.',
    data: { url: data.url || '/Dentista/index.php?p=citas' }
  };

  event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const targetUrl = event.notification.data?.url || '/Dentista/index.php?p=citas';

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      const client = clientList.find((c) => c.url.includes('/Dentista')) || clientList[0];
      if (client) {
        client.focus();
        client.navigate(targetUrl);
        return;
      }
      return clients.openWindow(targetUrl);
    })
  );
});
