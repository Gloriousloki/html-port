<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_login(['admin']);
require_once __DIR__ . '/../app/partials/header.php';
?>
<div class="row g-3">
  <div class="col-12">
    <div class="alert alert-primary" role="alert">
      Welcome, Admin. Use the menu to manage mentors, students, and allocations.
    </div>
  </div>
  <div class="col-12 col-lg-6">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <h5 class="card-title">KPI Analytics (Overview)</h5>
        <canvas id="adminKpiChart" height="150"></canvas>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-6">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <h5 class="card-title">Quick Links</h5>
        <div class="list-group">
          <a href="/admin/mentors.php" class="list-group-item list-group-item-action">Mentors</a>
          <a href="/admin/students.php" class="list-group-item list-group-item-action">Students</a>
          <a href="/admin/allocations.php" class="list-group-item list-group-item-action">Mentor Allocation</a>
          <a href="/admin/exports.php" class="list-group-item list-group-item-action">Exports</a>
          <a href="/admin/settings.php" class="list-group-item list-group-item-action">Institute Settings</a>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
  // Placeholder chart data
  const ctx = document.getElementById('adminKpiChart');
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: ['Sem1','Sem2','Sem3','Sem4','Sem5','Sem6','Sem7','Sem8'],
      datasets: [{
        label: 'Average KPI %',
        data: [55,60,62,68,70,74,76,80],
        borderColor: '#0d6efd',
        backgroundColor: 'rgba(13,110,253,0.1)'
      }]
    },
    options: { responsive: true }
  });
</script>
<?php
require_once __DIR__ . '/../app/partials/footer.php';
