<?php
require_once __DIR__ . '/../app/partials/header.php';
?>
<div class="row g-3 align-items-stretch">
  <div class="col-12 col-lg-4">
    <div class="card h-100 shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Admin</h5>
        <p class="card-text">Manage mentors, students, allocations, KPIs, and exports.</p>
        <a href="/public/login.php?as=admin" class="btn btn-primary">Admin Portal</a>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-4">
    <div class="card h-100 shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Faculty Mentor</h5>
        <p class="card-text">View mentees, record notes, schedule meetings, and monitor KPIs.</p>
        <a href="/public/login.php?as=mentor" class="btn btn-primary">Mentor Portal</a>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-4">
    <div class="card h-100 shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Student</h5>
        <p class="card-text">Update your profile, upload resume, and track your progress.</p>
        <a href="/public/login.php?as=student" class="btn btn-primary">Student Portal</a>
      </div>
    </div>
  </div>
</div>
<?php
require_once __DIR__ . '/../app/partials/footer.php';
