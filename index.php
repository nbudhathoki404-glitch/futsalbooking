<?php
require_once 'config.php';

$query = "SELECT * FROM courts WHERE is_active = 1 ORDER BY court_name";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Futsal Booking System</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">

<style>
.court-card {
  background:#fff;
  border-radius:10px;
  overflow:hidden;
  box-shadow: 0 4px 15px rgba(0,0,0,0.1);
  margin-bottom:20px;
}
.court-card h3 {
  background:#3498db;
  color:#fff;
  padding:20px;
  margin:0;
  font-size:1.5rem;
}
.court-card > p {
  padding:15px 20px;
  color:#666;
  margin:0;
  background:#fff;
}

.step-section { display:none; margin-top:20px; padding:0 20px 20px 20px; }
.step-section.active { display:block; }
.step-section h4 {
  color:#2c3e50;
  margin-bottom:15px;
  font-size:1.1rem;
}

.day-buttons { display:grid; grid-template-columns:repeat(4,1fr); gap:10px; margin-top:15px; }
.day-btn { 
  padding:12px; 
  border:2px solid #ddd; 
  border-radius:8px; 
  background:#fff; 
  cursor:pointer; 
  font-weight:600;
  font-size:0.95rem;
  transition: all 0.3s;
}
.day-btn:hover { 
  border-color:#3498db; 
  background:#ecf5ff; 
}
.day-btn.active { 
  background:#3498db; 
  color:#fff; 
  border-color:#3498db; 
}
.day-btn.weekend { 
  border-color:#27ae60; 
  color:#27ae60;
}
.day-btn.weekend.active { 
  background:#27ae60; 
  color:#fff; 
  border-color:#27ae60; 
}

.date-input {
  width:100%;
  padding:12px;
  border:2px solid #ddd;
  border-radius:8px;
  font-size:1rem;
  margin-top:10px;
}

.time-slots { display:grid; grid-template-columns:repeat(auto-fill,minmax(120px,1fr)); gap:10px; margin-top:15px; }
.time-slot { 
  padding:12px; 
  border:2px solid #ddd; 
  border-radius:8px; 
  cursor:pointer; 
  font-weight:600;
  background:#fff;
  transition: all 0.3s;
}
.time-slot:hover:not(.booked) {
  border-color:#3498db;
  background:#ecf5ff;
}
.time-slot.booked { 
  background:#f0f0f0; 
  color:#999; 
  cursor:not-allowed;
  border-color:#ddd;
}
.time-slot.selected { 
  background:#27ae60; 
  color:#fff; 
  border-color:#27ae60; 
}

.price-display {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color:#fff;
  padding:25px;
  border-radius:10px;
  text-align:center;
  margin:20px 0;
  font-size:1.8rem;
  font-weight:700;
}

.pricing-list {
  background:#f8f9fa;
  padding:20px;
  border-radius:8px;
  margin-top:15px;
}
.pricing-list .price-row {
  display:flex;
  justify-content:space-between;
  padding:10px 0;
  border-bottom:1px solid #ddd;
}
.pricing-list .price-row:last-child {
  border-bottom:none;
}
.pricing-list .price-label {
  color:#555;
}
.pricing-list .price-value {
  color:#27ae60;
  font-weight:700;
}

.btn-book { 
  margin-top:20px; 
  width:100%; 
  padding:15px; 
  border:none; 
  border-radius:10px;
  background:#27ae60; 
  color:#fff; 
  font-size:1.1rem; 
  font-weight:700; 
  cursor:pointer;
  transition: all 0.3s;
}
.btn-book:hover:not(:disabled) { 
  background:#229954; 
}
.btn-book:disabled { 
  background:#bdc3c7;
  cursor:not-allowed;
}
</style>
</head>

<body>

<nav class="navbar">
  <div class="container">
    <a href="index.php" class="logo">Futsal Booking</a>
    <div class="nav-links">
      <?php if (isLoggedIn()): ?>
        <a href="user_dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
      <?php else: ?>
        <a href="login.php">Login</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container">
<h2>Book Your Futsal Court</h2>
<p>1. Select day → 2. Choose date → 3. Select time → 4. Login → 5. Book</p>

<div class="courts-grid">
<?php while ($court = $result->fetch_assoc()): ?>
<div class="court-card" data-id="<?= $court['id'] ?>">
<h3><?= htmlspecialchars($court['court_name']) ?></h3>
<p><?= htmlspecialchars($court['description']) ?></p>

<!-- STEP 1 -->
<div class="step-section active">
<h4>Step 1: Select Day</h4>
<div class="day-buttons">
<button class="day-btn" data-day="1">Mon</button>
<button class="day-btn" data-day="2">Tue</button>
<button class="day-btn" data-day="3">Wed</button>
<button class="day-btn" data-day="4">Thu</button>
<button class="day-btn" data-day="5">Fri</button>
<button class="day-btn weekend" data-day="6">Sat</button>
<button class="day-btn weekend" data-day="0">Sun</button>
</div>
</div>

<!-- STEP 2 -->
<div class="step-section">
<h4>Step 2: Choose Date</h4>
<input type="date" class="date-input" min="<?= date('Y-m-d') ?>">
</div>

<!-- STEP 3 -->
<div class="step-section">
<h4>Step 3: Available Time</h4>
<div class="time-slots"></div>
</div>

<!-- STEP 4 -->
<div class="step-section">
<button class="btn-book" disabled>Login / Book</button>
</div>

</div>
<?php endwhile; ?>
</div>
</div>

<script>
const IS_LOGGED_IN = <?= isLoggedIn() ? 'true' : 'false' ?>;

document.querySelectorAll('.court-card').forEach(card=>{
  const courtId = card.dataset.id;
  const steps = card.querySelectorAll('.step-section');
  const dateInput = card.querySelector('.date-input');
  const slotBox = card.querySelector('.time-slots');
  const bookBtn = card.querySelector('.btn-book');

  card.querySelectorAll('.day-btn').forEach(btn=>{
    btn.onclick = ()=>{
      card.querySelectorAll('.day-btn').forEach(b=>b.classList.remove('active'));
      btn.classList.add('active');
      steps[1].classList.add('active');
    }
  });

  dateInput.onchange = ()=>{
    steps[2].classList.add('active');
    slotBox.innerHTML = '';
    fetch(`get_available_slots.php?court_id=${courtId}&date=${dateInput.value}`)
      .then(r=>r.json())
      .then(d=>{
        d.slots.forEach(s=>{
          const b=document.createElement('button');
          b.className='time-slot'+(s.available?'':' booked');
          b.textContent=s.label;
          if(!s.available) b.disabled=true;
          b.onclick=()=>{
            slotBox.querySelectorAll('.time-slot').forEach(x=>x.classList.remove('selected'));
            b.classList.add('selected');
            bookBtn.disabled=false;
            steps[3].classList.add('active');
            bookBtn.onclick=()=>{
              const qs=`court_id=${courtId}&date=${dateInput.value}&time=${s.time}`;
              location.href = IS_LOGGED_IN ? `booking.php?${qs}` : `login.php?redirect=booking&${qs}`;
            }
          };
          slotBox.appendChild(b);
        });
      });
  };
});
</script>

</body>
</html>