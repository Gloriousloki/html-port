        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-light text-center py-3 mt-5">
        <div class="container">
            <small class="text-muted">© 2025 Bangalore Institute of Technology – Smart Mentorship Portal</small>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../assets/js/common.js"></script>
    
    <?php if (isset($extra_js)): ?>
        <?php foreach ($extra_js as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>

    <script>
        // Mobile sidebar toggle
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('show');
        });

        // Load notifications
        function loadNotifications() {
            fetch('../api/notifications.php')
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('notificationsList');
                    if (data.success && data.notifications.length > 0) {
                        container.innerHTML = data.notifications.map(notification => `
                            <li class="notification-item ${notification.is_read ? '' : 'unread'}">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="mb-1">${notification.title}</h6>
                                        <p class="mb-1 small">${notification.message}</p>
                                        <small class="text-muted">${notification.time_ago}</small>
                                    </div>
                                    ${!notification.is_read ? '<span class="badge bg-primary">New</span>' : ''}
                                </div>
                            </li>
                        `).join('');
                    } else {
                        container.innerHTML = '<li class="dropdown-item text-center text-muted">No notifications</li>';
                    }
                })
                .catch(error => console.error('Error loading notifications:', error));
        }

        // Mark all notifications as read
        function markAllAsRead() {
            fetch('../api/notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({action: 'mark_all_read'})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadNotifications();
                    // Update notification badge
                    const badge = document.querySelector('.position-absolute.badge');
                    if (badge) badge.style.display = 'none';
                }
            });
        }

        // Load notifications on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadNotifications();
            // Refresh notifications every 30 seconds
            setInterval(loadNotifications, 30000);
        });

        // Form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();
    </script>
</body>
</html>