// Tab switching for login/signup
function showTab(tabName) {
    const loginForm = document.getElementById('login-form');
    const signupForm = document.getElementById('signup-form');
    const tabButtons = document.querySelectorAll('.tab-btn');

    if (tabName === 'login') {
        loginForm.classList.add('active');
        signupForm.classList.remove('active');
        tabButtons[0].classList.add('active');
        tabButtons[1].classList.remove('active');
    } else {
        signupForm.classList.add('active');
        loginForm.classList.remove('active');
        tabButtons[1].classList.add('active');
        tabButtons[0].classList.remove('active');
    }
}

// Booking page functionality
if (document.getElementById('booking-form')) {
    const bookingForm = document.getElementById('booking-form');
    const dateInput = document.getElementById('booking_date');
    const timeInput = document.getElementById('start_time');
    const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    const qrSection = document.getElementById('qr-code-section');
    const cashSection = document.getElementById('cash-section');
    const submitBtn = document.getElementById('submit-btn');
    const availabilityStatus = document.getElementById('availability-status');
    const priceSummary = document.getElementById('price-summary');

    let currentPrice = 0;
    let isAvailable = false;

    // Payment method toggle
    paymentRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'qr_code') {
                qrSection.style.display = 'block';
                cashSection.style.display = 'none';
            } else {
                cashSection.style.display = 'block';
                qrSection.style.display = 'none';
            }
            checkFormValidity();
        });
    });

    // Check availability when date and time are selected
    function checkAvailability() {
        const courtId = document.querySelector('input[name="court_id"]').value;
        const date = dateInput.value;
        const time = timeInput.value;

        if (!date || !time) {
            return;
        }

        // Create FormData
        const formData = new FormData();
        formData.append('court_id', courtId);
        formData.append('booking_date', date);
        formData.append('start_time', time);

        // AJAX request
        fetch('check_availability.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                availabilityStatus.textContent = 'Error checking availability';
                availabilityStatus.className = 'unavailable';
                isAvailable = false;
            } else if (data.available) {
                availabilityStatus.textContent = data.message;
                availabilityStatus.className = 'available';
                currentPrice = data.price;
                isAvailable = true;
                updateSummary();
            } else {
                availabilityStatus.textContent = data.message;
                availabilityStatus.className = 'unavailable';
                isAvailable = false;
                priceSummary.style.display = 'none';
            }
            checkFormValidity();
        })
        .catch(error => {
            console.error('Error:', error);
            availabilityStatus.textContent = 'Error checking availability';
            availabilityStatus.className = 'unavailable';
            isAvailable = false;
        });
    }

    // Update booking summary
    function updateSummary() {
        if (!isAvailable) return;

        const date = dateInput.value;
        const time = timeInput.value;

        if (date && time) {
            const dateObj = new Date(date);
            const formattedDate = dateObj.toLocaleDateString('en-US', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });

            const timeObj = new Date('2000-01-01 ' + time);
            const endTimeObj = new Date(timeObj.getTime() + 60 * 60 * 1000);
            const formattedTime = timeObj.toLocaleTimeString('en-US', { 
                hour: 'numeric', 
                minute: '2-digit',
                hour12: true 
            }) + ' - ' + endTimeObj.toLocaleTimeString('en-US', { 
                hour: 'numeric', 
                minute: '2-digit',
                hour12: true 
            });

            document.getElementById('summary-date').textContent = formattedDate;
            document.getElementById('summary-time').textContent = formattedTime;
            document.getElementById('summary-price').textContent = 'Rs. ' + parseFloat(currentPrice).toFixed(2);
            
            priceSummary.style.display = 'block';
        }
    }

    // Check if form is valid
    function checkFormValidity() {
        const paymentSelected = document.querySelector('input[name="payment_method"]:checked');
        
        if (isAvailable && paymentSelected) {
            submitBtn.disabled = false;
        } else {
            submitBtn.disabled = true;
        }
    }

    // Event listeners
    dateInput.addEventListener('change', checkAvailability);
    timeInput.addEventListener('change', checkAvailability);

    // Form submission
    bookingForm.addEventListener('submit', function(e) {
        if (!isAvailable) {
            e.preventDefault();
            alert('Please select an available time slot');
            return false;
        }

        const paymentSelected = document.querySelector('input[name="payment_method"]:checked');
        if (!paymentSelected) {
            e.preventDefault();
            alert('Please select a payment method');
            return false;
        }

        return confirm('Are you sure you want to confirm this booking?');
    });
}