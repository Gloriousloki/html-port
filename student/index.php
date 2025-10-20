<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_login(['student']);
require_once __DIR__ . '/../app/partials/header.php';
?>
<div class="row g-3">
  <div class="col-12 col-lg-4">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <h5 class="card-title">Mentor</h5>
        <div id="mentorInfo">Loading...</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-8">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <h5 class="card-title">My KPI Progress</h5>
        <canvas id="studentKpiChart" height="120"></canvas>
      </div>
    </div>
  </div>
</div>
<script>
  const sctx = document.getElementById('studentKpiChart');
  new Chart(sctx, {
    type: 'line',
    data: { labels: ['W1','W2','W3','W4'], datasets: [{ label: 'KPI %', data: [40,55,60,72], borderColor:'#198754', backgroundColor:'rgba(25,135,84,0.1)'}] },
    options: { responsive: true }
  });
</script>
<?php
require_once __DIR__ . '/../app/partials/footer.php';
