<?php
require_once 'config.php';

// Must be logged in to book
if (!isLoggedIn()) {
    // keep redirect url
    if (isset($_GET['court_id'])) {
        $redirect_url = "booking.php?court_id=" . intval($_GET['court_id']);
        if (isset($_GET['date'])) $redirect_url .= "&date=" . urlencode($_GET['date']);
        if (isset($_GET['time'])) $redirect_url .= "&time=" . urlencode($_GET['time']);
        if (isset($_GET['duration'])) $redirect_url .= "&duration=" . urlencode($_GET['duration']);
        if (isset($_GET['repeat'])) $redirect_url .= "&repeat=" . urlencode($_GET['repeat']);
        redirect('login.php?redirect_url=' . urlencode($redirect_url));
    }
    redirect('login.php');
}

$court_id = isset($_GET['court_id']) ? intval($_GET['court_id']) : 0;
if ($court_id <= 0) redirect('index.php');

$query = "SELECT * FROM courts WHERE id = $court_id AND is_active = 1";
$result = $conn->query($query);
if (!$result || $result->num_rows == 0) redirect('index.php');
$court = $result->fetch_assoc();

$preselected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$preselected_time = isset($_GET['time']) ? $_GET['time'] : '';
$preselected_duration = isset($_GET['duration']) ? $_GET['duration'] : '1';
$preselected_repeat = isset($_GET['repeat']) ? $_GET['repeat'] : 'once';

if (!strtotime($preselected_date) || $preselected_date < date('Y-m-d')) {
    $preselected_date = date('Y-m-d');
}
if (!in_array($preselected_repeat, ['once','month_weekly','year_weekly'])) {
    $preselected_repeat = 'once';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book <?php echo htmlspecialchars($court['court_name']); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .booking-step {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .booking-step h3 {
            margin: 0 0 20px 0;
            color: #2c3e50;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
        }
        .step-number {
            display: inline-block;
            width: 30px;
            height: 30px;
            background: #3498db;
            color: white;
            border-radius: 50%;
            text-align: center;
            line-height: 30px;
            margin-right: 10px;
            font-weight: bold;
        }
        .duration-selector {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 10px;
            margin: 20px 0;
        }
        .duration-btn {
            padding: 15px 10px;
            border: 2px solid #ddd;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
            font-weight: 600;
        }
        .duration-btn:hover { border-color: #3498db; background: #f2f6ff; }
        .duration-btn.selected { background: #3498db; color: white; border-color: #3498db; }
        .duration-btn.disabled { background: #e0e0e0; color: #999; cursor: not-allowed; opacity: 0.7; }
        .duration-hours { font-size: 1.2rem; display: block; margin-bottom: 5px; }
        .duration-label { font-size: 0.85rem; opacity: 0.95; }
        .alert-info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 12px; border-radius: 8px; margin: 10px 0; }
        .booking-summary-box { background: #2c3e50; color: white; padding: 18px; border-radius: 10px; margin: 15px 0; }
        .summary-detail { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.2); }
        .summary-detail:last-child { border-bottom: none; font-weight: bold; font-size: 1.1rem; padding-top: 12px; }
        .btn-primary { padding: 12px 18px; border: none; background:#3498db; color:#fff; border-radius: 8px; cursor:pointer; font-weight:700; }
        .btn-primary:disabled { background:#aaa; cursor:not-allowed; }
        .repeat-grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 10px; margin-top: 10px; }
        .repeat-card { border: 2px solid #ddd; border-radius: 8px; padding: 12px; cursor:pointer; background:#fff; }
        .repeat-card.selected { border-color:#3498db; background:#f2f6ff; }
        .payment-grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 10px; margin-top: 10px; }
        .payment-card { border: 2px solid #ddd; border-radius: 8px; padding: 12px; cursor:pointer; background:#fff; }
        .payment-card.selected { border-color:#3498db; background:#f2f6ff; }
        .time-display { padding: 12px; background: #f8f9fa; border-radius: 8px; margin-top: 10px; font-weight: 600; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="index.php" class="logo">Futsal Booking</a>
        <div class="nav-links">
            <a href="view_slots.php?court_id=<?php echo $court_id; ?>">Back to Slots</a>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="booking-container">
        <div class="booking-header">
            <h2>Complete Your Booking</h2>
            <p><?php echo htmlspecialchars($court['court_name']); ?></p>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <div class="booking-content">
            <div class="booking-form-section">
                <form id="booking-form" method="POST" action="process_booking.php">
                    <input type="hidden" name="court_id" value="<?php echo (int)$court['id']; ?>">
                    <input type="hidden" name="start_time" id="start_time" value="<?php echo htmlspecialchars($preselected_time); ?>">
                    <input type="hidden" name="duration" id="duration" value="<?php echo htmlspecialchars($preselected_duration); ?>">
                    <input type="hidden" name="repeat_type" id="repeat_type" value="<?php echo htmlspecialchars($preselected_repeat); ?>">
                    <input type="hidden" name="payment_method" id="payment_method" value="">

                    <!-- Step 1 -->
                    <div class="booking-step">
                        <h3><span class="step-number">1</span>Date and Start Time</h3>

                        <div class="form-group">
                            <label>Booking Date</label>
                            <input type="date" name="booking_date" id="booking_date"
                                   value="<?php echo htmlspecialchars($preselected_date); ?>"
                                   min="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Start Time</label>
                            <div class="time-slots-grid" id="time-slots-grid">
                                <?php foreach ($time_slots as $time => $label): ?>
                                    <button type="button" class="time-slot-btn"
                                            data-time="<?php echo $time; ?>"
                                            onclick="selectStartTime('<?php echo $time; ?>', this)">
                                        <?php echo $label; ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div id="selected-time-display" class="time-display" style="display:none;">
                            Selected Start Time: <span id="time-display-text"></span>
                        </div>
                    </div>

                    <!-- Step 2 -->
                    <div class="booking-step" id="duration-step" style="display:none;">
                        <h3><span class="step-number">2</span>Duration</h3>

                        <div class="alert-info">
                            Choose duration. We check all hours and repeat dates too (if you select repeat).
                        </div>

                        <div class="duration-selector" id="duration-selector">
                            <?php for ($i=1; $i<=8; $i++): ?>
                                <button type="button" class="duration-btn" onclick="selectDuration('<?php echo $i; ?>', this)">
                                    <span class="duration-hours"><?php echo $i; ?> Hour<?php echo $i>1?'s':''; ?></span>
                                    <span class="duration-label" id="price-<?php echo $i; ?>">Check...</span>
                                </button>
                            <?php endfor; ?>

                            <button type="button" class="duration-btn" onclick="selectDuration('ALL_DAY', this)">
                                <span class="duration-hours">All Day</span>
                                <span class="duration-label" id="price-ALL_DAY">Check...</span>
                            </button>
                        </div>
                    </div>

                    <!-- Step 3 -->
                    <div class="booking-step" id="repeat-step" style="display:none;">
                        <h3><span class="step-number">3</span>Repeat</h3>

                        <div class="alert-info">
                            All month and whole year means weekly booking on same weekday and same time.
                        </div>

                        <div class="repeat-grid">
                            <div class="repeat-card" id="repeat-once" onclick="selectRepeat('once', this)">
                                <b>Once</b><br>
                                Only selected date
                            </div>
                            <div class="repeat-card" id="repeat-month" onclick="selectRepeat('month_weekly', this)">
                                <b>All Month</b><br>
                                Weekly for 1 month
                            </div>
                            <div class="repeat-card" id="repeat-year" onclick="selectRepeat('year_weekly', this)">
                                <b>Whole Year</b><br>
                                Weekly for 1 year
                            </div>
                        </div>
                    </div>

                    <!-- Step 4 -->
                    <div class="booking-step" id="payment-step" style="display:none;">
                        <h3><span class="step-number">4</span>Payment</h3>

                        <div class="payment-grid">
                            <div class="payment-card" onclick="selectPayment('esewa', this)">
                                <b>eSewa</b><br>
                                Pay online
                            </div>
                            <div class="payment-card" onclick="selectPayment('cash', this)">
                                <b>Cash</b><br>
                                Pay at counter
                            </div>
                        </div>
                    </div>

                    <!-- Summary -->
                    <div class="booking-summary-box" id="booking-summary" style="display:none;">
                        <div class="summary-detail">
                            <span>Date</span>
                            <span id="summary-date"></span>
                        </div>
                        <div class="summary-detail">
                            <span>Time</span>
                            <span id="summary-time"></span>
                        </div>
                        <div class="summary-detail">
                            <span>Duration</span>
                            <span id="summary-duration"></span>
                        </div>
                        <div class="summary-detail">
                            <span>Repeat</span>
                            <span id="summary-repeat"></span>
                        </div>
                        <div class="summary-detail">
                            <span>Total Price</span>
                            <span id="summary-price"></span>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary" id="submit-btn" disabled>Confirm Booking</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const courtId = <?php echo (int)$court['id']; ?>;

let selectedStartTime = "<?php echo htmlspecialchars($preselected_time); ?>";
let selectedDuration = "<?php echo htmlspecialchars($preselected_duration); ?>";
let repeatType = "<?php echo htmlspecialchars($preselected_repeat); ?>";
let selectedPayment = "";
let isAvailable = false;
let currentTotal = 0;

function markSelectedTimeBtn() {
    if (!selectedStartTime) return;
    const btns = document.querySelectorAll('.time-slot-btn');
    btns.forEach(b => {
        if (b.getAttribute('data-time') === selectedStartTime) b.classList.add('selected');
    });
}

function selectStartTime(time, btn) {
    document.querySelectorAll('.time-slot-btn').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');

    selectedStartTime = time;
    document.getElementById('start_time').value = time;

    document.getElementById('selected-time-display').style.display = 'block';
    document.getElementById('time-display-text').textContent = btn.innerText;

    document.getElementById('duration-step').style.display = 'block';
    document.getElementById('repeat-step').style.display = 'block';

    // refresh prices
    checkAvailabilityForAllDurations();

    // auto-select repeat preselected
    applyRepeatUI();
}

function applyRepeatUI() {
    document.querySelectorAll('.repeat-card').forEach(c => c.classList.remove('selected'));
    if (repeatType === 'once') document.getElementById('repeat-once').classList.add('selected');
    if (repeatType === 'month_weekly') document.getElementById('repeat-month').classList.add('selected');
    if (repeatType === 'year_weekly') document.getElementById('repeat-year').classList.add('selected');
    document.getElementById('repeat_type').value = repeatType;
}

function selectRepeat(type, card) {
    repeatType = type;
    applyRepeatUI();

    // re-check final availability for selected duration
    if (selectedStartTime) verifyFinalAvailability();
    if (selectedStartTime) checkAvailabilityForAllDurations();
}

function selectDuration(durationValue, btn) {
    if (btn.classList.contains('disabled') || btn.disabled) return;

    document.querySelectorAll('.duration-btn').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');

    selectedDuration = durationValue;
    document.getElementById('duration').value = durationValue;

    document.getElementById('payment-step').style.display = 'block';

    verifyFinalAvailability();
}

function selectPayment(method, card) {
    document.querySelectorAll('.payment-card').forEach(c => c.classList.remove('selected'));
    card.classList.add('selected');

    selectedPayment = method;
    document.getElementById('payment_method').value = method;

    checkFormValidity();
}

function checkAvailabilityForAllDurations() {
    const date = document.getElementById('booking_date').value;
    if (!date || !selectedStartTime) return;

    for (let i=1; i<=8; i++) {
        checkDurationAvailability(String(i), date);
    }
    checkDurationAvailability('ALL_DAY', date);
}

function checkDurationAvailability(durationValue, date) {
    const formData = new FormData();
    formData.append('court_id', courtId);
    formData.append('booking_date', date);
    formData.append('start_time', selectedStartTime);
    formData.append('duration', durationValue);
    formData.append('repeat_type', repeatType);

    fetch('check_multi_hour_availability.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            const priceLabel = document.getElementById('price-' + durationValue);
            // find matching button
            let btn = null;
            document.querySelectorAll('.duration-btn').forEach(b => {
                const txt = b.innerText.toLowerCase();
                if (durationValue === 'ALL_DAY' && txt.includes('all day')) btn = b;
                if (durationValue !== 'ALL_DAY' && txt.includes(durationValue + ' hour')) btn = b;
            });

            if (!btn || !priceLabel) return;

            if (data.available) {
                btn.classList.remove('disabled');
                btn.disabled = false;
                priceLabel.textContent = "Rs. " + Number(data.total_price).toFixed(2);
            } else {
                btn.classList.add('disabled');
                btn.disabled = true;
                priceLabel.textContent = "Not Available";
            }

            // if user already selected this duration, re-check form
            if (selectedDuration === durationValue) {
                verifyFinalAvailability();
            }
        })
        .catch(() => {
            // ignore
        });
}

function verifyFinalAvailability() {
    const date = document.getElementById('booking_date').value;
    if (!date || !selectedStartTime || !selectedDuration) return;

    const formData = new FormData();
    formData.append('court_id', courtId);
    formData.append('booking_date', date);
    formData.append('start_time', selectedStartTime);
    formData.append('duration', selectedDuration);
    formData.append('repeat_type', repeatType);

    fetch('check_multi_hour_availability.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            isAvailable = !!data.available;
            currentTotal = isAvailable ? Number(data.total_price) : 0;

            if (isAvailable) {
                updateSummary(data);
                document.getElementById('booking-summary').style.display = 'block';
            } else {
                document.getElementById('booking-summary').style.display = 'none';
            }
            checkFormValidity();
        });
}

function updateSummary(data) {
    const date = document.getElementById('booking_date').value;

    const start24 = data.start_time;
    const end24 = data.end_time;

    const start = new Date("2000-01-01T" + start24 + ":00");
    const end = new Date("2000-01-01T" + end24 + ":00");

    const opts = { weekday:'long', year:'numeric', month:'long', day:'numeric' };
    const dObj = new Date(date + "T00:00:00");

    document.getElementById('summary-date').textContent = dObj.toLocaleDateString('en-US', opts);
    document.getElementById('summary-time').textContent = start.toLocaleTimeString('en-US',{hour:'numeric',minute:'2-digit'}) + " - " + end.toLocaleTimeString('en-US',{hour:'numeric',minute:'2-digit'});

    document.getElementById('summary-duration').textContent = (selectedDuration === 'ALL_DAY') ? "All Day" : (selectedDuration + " Hour(s)");

    let repeatText = "Once";
    if (repeatType === 'month_weekly') repeatText = "All Month (weekly)";
    if (repeatType === 'year_weekly') repeatText = "Whole Year (weekly)";
    document.getElementById('summary-repeat').textContent = repeatText;

    document.getElementById('summary-price').textContent = "Rs. " + currentTotal.toFixed(2);
}

function checkFormValidity() {
    const ok = isAvailable && selectedPayment;
    document.getElementById('submit-btn').disabled = !ok;
}

document.getElementById('booking_date').addEventListener('change', () => {
    checkAvailabilityForAllDurations();
    verifyFinalAvailability();
});

// if time comes from view_slots.php, auto select it
window.addEventListener('load', () => {
    applyRepeatUI();
    markSelectedTimeBtn();
    if (selectedStartTime) {
        // show next steps
        const btn = document.querySelector('.time-slot-btn.selected');
        if (btn) {
            document.getElementById('selected-time-display').style.display = 'block';
            document.getElementById('time-display-text').textContent = btn.innerText;
        }
        document.getElementById('duration-step').style.display = 'block';
        document.getElementById('repeat-step').style.display = 'block';
        checkAvailabilityForAllDurations();
    }
});
</script>
</body>
</html>
