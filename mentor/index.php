<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_login(['mentor']);
require_once __DIR__ . '/../app/partials/header.php';
?>
<div class="row g-3">
  <div class="col-12 col-lg-4">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <h5 class="card-title">My Mentees</h5>
        <div id="menteesList">Loading...</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-8">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <h5 class="card-title">Upcoming Meetings</h5>
        <div id="meetingsList">Loading...</div>
      </div>
    </div>
  </div>
</div>
<?php
require_once __DIR__ . '/../app/partials/footer.php';
