<?php
require_once 'config.php';

$court_id = isset($_GET['court_id']) ? intval($_GET['court_id']) : 0;
if ($court_id <= 0) {
    redirect('index.php');
}

$court_query = "SELECT * FROM courts WHERE id = $court_id AND is_active = 1";
$court_result = $conn->query($court_query);
if (!$court_result || $court_result->num_rows == 0) {
    redirect('index.php');
}
$court = $court_result->fetch_assoc();

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
if (!strtotime($date) || $date < date('Y-m-d')) {
    $date = date('Y-m-d');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Slots - <?php echo htmlspecialchars($court['court_name']); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .slot-card { background: #fff; padding: 18px; border-radius: 10px; margin-top: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .slot-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 10px; margin-top: 10px; }
        .slot-btn { padding: 12px; border-radius: 8px; border: 2px solid #ddd; background: #fff; cursor: pointer; font-weight: 600; }
        .slot-btn:hover { border-color: #3498db; background: #f2f6ff; }
        .slot-btn.disabled { background: #eee; color: #999; cursor: not-allowed; border-color: #eee; }
        .slot-btn.selected { background: #3498db; color: #fff; border-color: #3498db; }
        .row { display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end; }
        .row > div { flex: 1; min-width: 220px; }
        .note { background: #f8f9fa; padding: 12px; border-radius: 8px; margin-top: 10px; }
        .btn-main { display:inline-block; padding: 12px 16px; border: none; background:#3498db; color:#fff; border-radius: 8px; cursor:pointer; font-weight:700; }
        .btn-main:disabled { background:#aaa; cursor:not-allowed; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="index.php" class="logo">Futsal Booking</a>
        <div class="nav-links">
            <?php if (isLoggedIn()): ?>
                <a href="user_dashboard.php">My Dashboard</a>
                <a href="logout.php" class="btn-logout">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn-login">Login / Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container">
    <div class="slot-card">
        <h2><?php echo htmlspecialchars($court['court_name']); ?> - Available Time</h2>

        <div class="row">
            <div>
                <label><b>Select Date</b></label><br>
                <input type="date" id="slot_date" value="<?php echo htmlspecialchars($date); ?>" min="<?php echo date('Y-m-d'); ?>">
            </div>

            <div>
                <label><b>Duration</b></label><br>
                <select id="slot_duration">
                    <?php for ($i=1; $i<=8; $i++): ?>
                        <option value="<?php echo $i; ?>"><?php echo $i; ?> hour<?php echo $i>1?'s':''; ?></option>
                    <?php endfor; ?>
                    <option value="ALL_DAY">All day</option>
                </select>
            </div>

            <div>
                <label><b>Repeat</b></label><br>
                <select id="repeat_type">
                    <option value="once">Once</option>
                    <option value="month_weekly">All month (same day same time, weekly)</option>
                    <option value="year_weekly">Whole year (same day same time, weekly)</option>
                </select>
            </div>
        </div>

        <div class="note">
            Pick a start time. If you select 2 hours, we will check 2 continuous hours.
        </div>

        <div id="slots" class="slot-grid"></div>

        <div style="margin-top:15px;">
            <button class="btn-main" id="continue_btn" disabled>Continue</button>
        </div>
    </div>
</div>

<script>
let selectedTime = '';

function renderSlots(slots) {
    const wrap = document.getElementById('slots');
    wrap.innerHTML = '';
    slots.forEach(s => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'slot-btn' + (s.available ? '' : ' disabled');
        btn.textContent = s.label + (s.available ? '' : ' (Booked)');
        if (!s.available) btn.disabled = true;

        btn.onclick = () => {
            document.querySelectorAll('.slot-btn').forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');
            selectedTime = s.time;
            document.getElementById('continue_btn').disabled = false;
        };

        wrap.appendChild(btn);
    });
}

async function loadSlots() {
    selectedTime = '';
    document.getElementById('continue_btn').disabled = true;

    const courtId = <?php echo (int)$court_id; ?>;
    const date = document.getElementById('slot_date').value;
    const duration = document.getElementById('slot_duration').value;

    const params = new URLSearchParams({
        court_id: courtId,
        date: date,
        duration: duration
    });

    const res = await fetch('get_available_slots.php?' + params.toString());
    const data = await res.json();

    if (!data.success) {
        document.getElementById('slots').innerHTML = '<p>Failed to load slots</p>';
        return;
    }
    renderSlots(data.slots);
}

document.getElementById('slot_date').addEventListener('change', loadSlots);
document.getElementById('slot_duration').addEventListener('change', loadSlots);

document.getElementById('continue_btn').addEventListener('click', () => {
    const date = document.getElementById('slot_date').value;
    const duration = document.getElementById('slot_duration').value;
    const repeatType = document.getElementById('repeat_type').value;
    const courtId = <?php echo (int)$court_id; ?>;

    if (!selectedTime) return;

    // If not logged in, go login and come back
    <?php if (!isLoggedIn()): ?>
        const redirectUrl = `booking.php?court_id=${courtId}&date=${encodeURIComponent(date)}&time=${encodeURIComponent(selectedTime)}&duration=${encodeURIComponent(duration)}&repeat=${encodeURIComponent(repeatType)}`;
        window.location.href = `login.php?redirect_url=${encodeURIComponent(redirectUrl)}`;
        return;
    <?php endif; ?>

    window.location.href = `booking.php?court_id=${courtId}&date=${encodeURIComponent(date)}&time=${encodeURIComponent(selectedTime)}&duration=${encodeURIComponent(duration)}&repeat=${encodeURIComponent(repeatType)}`;
});

loadSlots();
</script>
</body>
</html>
