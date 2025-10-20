<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_role('admin');

include __DIR__ . '/../includes/header.php';
?>
<h5>System Architecture</h5>
<p class="text-muted">Horizontal layout showing data flow from users to core modules to outputs.</p>
<div class="bg-white border rounded p-3 overflow-auto">
  <svg width="1000" height="420" xmlns="http://www.w3.org/2000/svg">
    <!-- Users -->
    <rect x="20" y="40" width="160" height="60" fill="#e9f2ff" stroke="#0d6efd" rx="8"/>
    <text x="100" y="75" text-anchor="middle" fill="#0d6efd" font-weight="bold">Admin</text>

    <rect x="20" y="130" width="160" height="60" fill="#e9f2ff" stroke="#0d6efd" rx="8"/>
    <text x="100" y="165" text-anchor="middle" fill="#0d6efd" font-weight="bold">Faculty Mentor</text>

    <rect x="20" y="220" width="160" height="60" fill="#e9f2ff" stroke="#0d6efd" rx="8"/>
    <text x="100" y="255" text-anchor="middle" fill="#0d6efd" font-weight="bold">Student</text>

    <!-- Core Modules -->
    <rect x="220" y="20" width="300" height="360" fill="#f8f9fa" stroke="#6c757d" rx="12"/>
    <text x="370" y="45" text-anchor="middle" fill="#6c757d" font-weight="bold">Core System</text>

    <rect x="240" y="70" width="260" height="50" fill="#ffffff" stroke="#0d6efd" rx="8"/>
    <text x="370" y="100" text-anchor="middle" fill="#0d6efd">Rule-Based Mentor Allocation Engine</text>

    <rect x="240" y="130" width="260" height="50" fill="#ffffff" stroke="#0d6efd" rx="8"/>
    <text x="370" y="160" text-anchor="middle" fill="#0d6efd">KPI Analytics Module</text>

    <rect x="240" y="190" width="260" height="50" fill="#ffffff" stroke="#0d6efd" rx="8"/>
    <text x="370" y="220" text-anchor="middle" fill="#0d6efd">Student Bio-data Module</text>

    <rect x="240" y="250" width="260" height="50" fill="#ffffff" stroke="#0d6efd" rx="8"/>
    <text x="370" y="280" text-anchor="middle" fill="#0d6efd">Notification & Reminder System</text>

    <rect x="240" y="310" width="260" height="50" fill="#ffffff" stroke="#0d6efd" rx="8"/>
    <text x="370" y="340" text-anchor="middle" fill="#0d6efd">MySQL Database (shared backend)</text>

    <!-- Outputs -->
    <rect x="560" y="60" width="200" height="70" fill="#e8fff3" stroke="#198754" rx="8"/>
    <text x="660" y="95" text-anchor="middle" fill="#198754" font-weight="bold">Reports (CSV/PDF)</text>

    <rect x="560" y="160" width="200" height="70" fill="#e8fff3" stroke="#198754" rx="8"/>
    <text x="660" y="195" text-anchor="middle" fill="#198754" font-weight="bold">KPI Charts</text>

    <rect x="560" y="260" width="200" height="70" fill="#e8fff3" stroke="#198754" rx="8"/>
    <text x="660" y="295" text-anchor="middle" fill="#198754" font-weight="bold">Notifications</text>

    <!-- Arrows -->
    <defs>
      <marker id="arrow" markerWidth="10" markerHeight="10" refX="5" refY="3" orient="auto" markerUnits="strokeWidth">
        <path d="M0,0 L0,6 L9,3 z" fill="#6c757d" />
      </marker>
    </defs>
    <line x1="180" y1="70" x2="240" y2="95" stroke="#6c757d" stroke-width="2" marker-end="url(#arrow)"/>
    <line x1="180" y1="160" x2="240" y2="160" stroke="#6c757d" stroke-width="2" marker-end="url(#arrow)"/>
    <line x1="180" y1="250" x2="240" y2="225" stroke="#6c757d" stroke-width="2" marker-end="url(#arrow)"/>

    <line x1="500" y1="155" x2="560" y2="95" stroke="#6c757d" stroke-width="2" marker-end="url(#arrow)"/>
    <line x1="500" y1="155" x2="560" y2="195" stroke="#6c757d" stroke-width="2" marker-end="url(#arrow)"/>
    <line x1="500" y1="275" x2="560" y2="295" stroke="#6c757d" stroke-width="2" marker-end="url(#arrow)"/>
  </svg>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
