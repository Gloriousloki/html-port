document.addEventListener('DOMContentLoaded', () => {
  const notifCount = document.getElementById('notifCount');
  if (notifCount) {
    // Placeholder polling; will be replaced with real endpoint
    setInterval(async () => {
      try {
        const resp = await fetch('/public/api/notifications_count.php');
        if (resp.ok) {
          const data = await resp.json();
          const count = Number(data.count || 0);
          notifCount.textContent = String(count);
          notifCount.style.display = count > 0 ? 'inline' : 'none';
        }
      } catch (e) {
        // silent fail in placeholder mode
      }
    }, 15000);
  }
});
