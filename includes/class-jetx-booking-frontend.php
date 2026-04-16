<?php
namespace JetX\Booking;

use Exception;

class Frontend
{
    public function __construct()
    {
        add_shortcode('jetx_booking_form', array($this, 'render_booking_form'));
        add_action('wp_ajax_jetx_submit_booking', array($this, 'handle_booking_submission'));
        add_action('wp_ajax_nopriv_jetx_submit_booking', array($this, 'handle_booking_submission'));
        add_action('wp_ajax_jetx_get_available_slots', array($this, 'get_available_slots'));
        add_action('wp_ajax_nopriv_jetx_get_available_slots', array($this, 'get_available_slots'));
    }

    public function enqueue_assets()
    {
        wp_enqueue_style('google-fonts-inter', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap', array(), null);
        wp_enqueue_style('jetx-booking-style', JETX_BOOKING_PLUGIN_URL . 'assets/style.css', array(), JETX_BOOKING_VERSION);
    }

    public function get_available_slots()
    {
        if (!isset($_POST['jetx_nonce']) || !wp_verify_nonce($_POST['jetx_nonce'], 'jetx_submit_booking_nonce')) {
            wp_send_json_error('Security check failed.');
            return;
        }

        $date = sanitize_text_field(wp_unslash($_POST['date']));
        $duration = (int) sanitize_text_field(wp_unslash($_POST['duration']));

        if (empty($date) || empty($duration)) {
            wp_send_json_error('Missing parameters.');
            return;
        }

        $timezone = sanitize_text_field(wp_unslash($_POST['timezone'] ?? ''));
        if (empty($timezone))
            $timezone = 'UTC';

        try {
            $tz = new \DateTimeZone($timezone);
        } catch (Exception $e) {
            $tz = new \DateTimeZone('UTC');
        }

        $start_dt = new \DateTime("$date 09:00:00", $tz);
        $end_dt = new \DateTime("$date 17:00:00", $tz);

        $start_of_day = $start_dt->format('c');
        $end_of_day = $end_dt->format('c');

        $google_api = new Google_API();
        try {
            $busy_blocks = $google_api->check_freebusy($start_of_day, $end_of_day);
        } catch (Exception $e) {
            wp_send_json_error('Failed to check calendar availability. ' . $e->getMessage());
            return;
        }

        $available_slots = array();
        $current_time = $start_dt->getTimestamp();
        $end_time = $end_dt->getTimestamp();

        $now = new \DateTime('now', $tz);
        $now_ts = $now->getTimestamp();

        while ($current_time + ($duration * 60) <= $end_time) {
            $slot_start_ts = $current_time;
            $slot_end_ts = $current_time + ($duration * 60);

            if ($slot_start_ts <= $now_ts) {
                $current_time += ($duration * 60);
                continue;
            }

            $is_busy = false;

            foreach ($busy_blocks as $block) {
                $block_start = strtotime($block->getStart());
                $block_end = strtotime($block->getEnd());

                if (max($slot_start_ts, $block_start) < min($slot_end_ts, $block_end)) {
                    $is_busy = true;
                    break;
                }
            }

            if (!$is_busy) {
                $slot_dt = new \DateTime();
                $slot_dt->setTimestamp($slot_start_ts);
                $slot_dt->setTimezone($tz);
                $available_slots[] = $slot_dt->format('H:i');
            }

            $current_time += ($duration * 60);
        }

        wp_send_json_success($available_slots);
    }

    public function render_booking_form()
    {
        // Only load the assets when this shortcode is actually called on a page
        $this->enqueue_assets();

        ob_start();
        $default_services = '[{"title":"Consultation","duration":"30","description":"Let’s quickly explore how we can turn your website into a lead-generating revenue engine.\nIn this call we will:\n• Review your current website or digital system\n• Identify missed opportunities\n• Discuss AI automation","type":"Web conferencing details provided upon confirmation."}]';
        $services_json = get_option('jetx_meeting_services', $default_services);
        ?>
        <div id="jetx-booking-app" class="jetx-booking-app" data-services="<?php echo esc_attr($services_json); ?>">
            <!-- Left Info Panel -->
            <aside class="jetx-info-panel" aria-labelledby="jetx-ui-title">
                <div class="jetx-brand">JetX Media Outreach</div>
                <h2 id="jetx-ui-title">Select a Service</h2>
                <div class="jetx-meta" id="jetx-ui-meta" style="display:none;">
                    <p><span class="jetx-icon">&#9202;</span> <span id="jetx-ui-duration"></span> min</p>
                    <p><span class="jetx-icon">&#128249;</span> <span id="jetx-ui-type"></span></p>
                </div>
                <div class="jetx-desc" id="jetx-ui-desc">
                    <!-- Default text from first service or generic text -->
                    Please select a session type to see more details.
                </div>
            </aside>

            <!-- Main Panel Area -->
            <main class="jetx-main-panel" aria-labelledby="jetx-flow-title">
                <h2 id="jetx-flow-title" class="jetx-sr-only">Booking flow</h2>
                <div id="jetx-announcements" class="jetx-sr-only" aria-live="polite" aria-atomic="true"></div>

                <!-- Step 0: Service Options -->
                <section id="jetx-step-0" style="display:block;" aria-labelledby="jetx-step-0-title">
                    <h3 id="jetx-step-0-title" tabindex="-1">What kind of session?</h3>
                    <div id="jetx-service-buttons"></div>
                </section>

                <!-- Step 1: Calendar Grid -->
                <section class="jetx-calendar-panel" id="jetx-step-1" style="display:none;" aria-labelledby="jetx-step-1-title">
                    <div class="jetx-details-header"
                        style="margin-bottom:15px; border-bottom: 1px solid #efefef; padding-bottom: 15px;">
                        <button type="button" id="jetx-back-to-0" class="jetx-back-arrow" aria-label="Go back">&larr;</button>
                        <h3 id="jetx-step-1-title" tabindex="-1" style="margin:0;">Select a Date & Time</h3>
                    </div>
                    <div class="jetx-calendar-flex">
                        <div class="jetx-calendar-grid-container">
                            <div class="jetx-month-nav">
                                <button type="button" id="jetx-prev-month" aria-label="Previous month">&larr;</button>
                                <span id="jetx-current-month-label" aria-live="polite" aria-atomic="true">Month YYYY</span>
                                <button type="button" id="jetx-next-month" aria-label="Next month">&rarr;</button>
                            </div>
                            <div class="jetx-calendar-days-header">
                                <span>SUN</span><span>MON</span><span>TUE</span><span>WED</span><span>THU</span><span>FRI</span><span>SAT</span>
                            </div>
                            <div class="jetx-calendar-grid" id="jetx-calendar-grid">
                                <!-- JS injected dates -->
                            </div>
                            <div class="jetx-timezone-info" style="margin-top:20px;">
                                <strong>Time zone</strong><br />
                                <span class="jetx-info-icon">&#127758;</span> <span id="jetx-ui-tz-string"></span>
                            </div>
                        </div>

                        <div class="jetx-time-slots" id="jetx-time-slots" style="display:none;">
                            <div id="jetx-selected-date-label"></div>
                            <div id="jetx-slots-loading" role="status" aria-live="polite" style="display:none; text-align:center; padding: 20px;">Loading
                                availability...</div>
                            <div id="jetx-time-buttons"></div>
                        </div>
                    </div>
                </section>

                <!-- Step 2: Details Form -->
                <section class="jetx-details-panel" id="jetx-step-2" style="display:none;" aria-labelledby="jetx-step-2-title">
                    <div class="jetx-details-header">
                        <button type="button" id="jetx-back-to-1" class="jetx-back-arrow" aria-label="Go back">&larr;</button>
                        <h3 id="jetx-step-2-title" tabindex="-1" style="margin:0;">Enter Details</h3>
                    </div>
                    <form id="jetx-booking-form">
                        <?php wp_nonce_field('jetx_submit_booking_nonce', 'jetx_nonce'); ?>
                        <input type="hidden" id="jetx_date" name="jetx_date" value="" required />
                        <input type="hidden" id="jetx_time" name="jetx_time" value="" required />
                        <input type="hidden" id="jetx_service" name="jetx_service" value="" required />
                        <input type="hidden" id="jetx_duration" name="jetx_duration" value="" required />
                        <input type="hidden" id="jetx_timezone" name="jetx_timezone" value="" required />

                        <div class="jetx-input-group">
                            <label for="jetx_name">Name <span class="jetx-required">*</span></label>
                            <input type="text" id="jetx_name" name="jetx_name" autocomplete="name" aria-required="true" required />
                        </div>
                        <div class="jetx-input-group" style="margin-top: 15px;">
                            <label for="jetx_email">Email <span class="jetx-required">*</span></label>
                            <input type="email" id="jetx_email" name="jetx_email" autocomplete="email" aria-required="true" required />
                        </div>

                        <div class="jetx-submit-wrap" style="margin-top: 30px;">
                            <button type="submit" id="jetx-submit-btn">Schedule Event</button>
                        </div>
                        <div id="jetx-booking-message" role="status" aria-live="polite" aria-atomic="true"></div>
                    </form>
                </section>
            </main>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const services = JSON.parse(document.getElementById('jetx-booking-app').getAttribute('data-services') || '[]');
                let selectedService = '';
                let selectedDuration = 15;
                const announcer = document.getElementById('jetx-announcements');

                let selectedTimezone = 'America/New_York';

                // Build Service Buttons
                const serviceContainer = document.getElementById('jetx-service-buttons');
                services.forEach(svc => {
                    let btn = document.createElement('button');
                    btn.className = 'jetx-service-btn';
                    btn.type = 'button';
                    btn.innerHTML = `<div class="jetx-svc-title">${svc.title}</div><div class="jetx-svc-dur">${svc.duration} min</div>`;
                    btn.setAttribute('aria-label', `${svc.title}, ${svc.duration} minute session`);
                    btn.addEventListener('click', () => {
                        selectedService = svc.title;
                        selectedDuration = parseInt(svc.duration);
                        selectedTimezone = svc.timezone || 'America/New_York';
                        document.getElementById('jetx_service').value = selectedService;
                        document.getElementById('jetx_duration').value = selectedDuration;
                        document.getElementById('jetx_timezone').value = selectedTimezone;

                        document.getElementById('jetx-ui-title').innerText = selectedService;
                        document.getElementById('jetx-ui-duration').innerText = selectedDuration;
                        document.getElementById('jetx-ui-type').innerText = svc.type || '';
                        document.getElementById('jetx-ui-desc').innerHTML = (svc.description || '').replace(/\n/g, '<br>');
                        document.getElementById('jetx-ui-tz-string').innerText = selectedTimezone.replace('_', ' ');
                        document.getElementById('jetx-ui-meta').style.display = 'block';

                        document.getElementById('jetx-step-0').style.display = 'none';
                        document.getElementById('jetx-step-1').style.display = 'block';
                        if (announcer) announcer.textContent = `Selected ${selectedService}. Choose a date and time.`;
                        document.getElementById('jetx-step-1-title').focus();

                        renderCalendar();
                    });
                    serviceContainer.appendChild(btn);
                });

                // Navigation
                document.getElementById('jetx-back-to-0').addEventListener('click', () => {
                    document.getElementById('jetx-step-1').style.display = 'none';
                    document.getElementById('jetx-step-0').style.display = 'block';
                    document.getElementById('jetx-ui-title').innerText = 'Select a Service';
                    document.getElementById('jetx-ui-meta').style.display = 'none';
                    document.getElementById('jetx-ui-desc').innerHTML = 'Please select a session type to see more details.';
                    if (announcer) announcer.textContent = 'Back to service selection.';
                    document.getElementById('jetx-step-0-title').focus();
                });

                document.getElementById('jetx-back-to-1').addEventListener('click', () => {
                    document.getElementById('jetx-step-2').style.display = 'none';
                    document.getElementById('jetx-step-1').style.display = 'block';
                    if (announcer) announcer.textContent = 'Back to date and time selection.';
                    document.getElementById('jetx-step-1-title').focus();
                });

                // Calendar Logic
                const grid = document.getElementById('jetx-calendar-grid');
                const monthLabel = document.getElementById('jetx-current-month-label');

                let currentDate = new Date();
                let displayMonth = currentDate.getMonth();
                let displayYear = currentDate.getFullYear();

                const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];

                function renderCalendar() {
                    grid.innerHTML = '';
                    monthLabel.innerText = monthNames[displayMonth] + ' ' + displayYear;

                    let firstDay = new Date(displayYear, displayMonth, 1).getDay();
                    let daysInMonth = new Date(displayYear, displayMonth + 1, 0).getDate();

                    for (let i = 0; i < firstDay; i++) {
                        let emptyCell = document.createElement('div');
                        emptyCell.className = 'jetx-cal-cell empty';
                        grid.appendChild(emptyCell);
                    }

                    let today = new Date();
                    today.setHours(0, 0, 0, 0);

                    for (let d = 1; d <= daysInMonth; d++) {
                        let cellDate = new Date(displayYear, displayMonth, d);
                        let cell = document.createElement('div');
                        cell.className = 'jetx-cal-cell';

                        let btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'jetx-cal-btn';
                        btn.innerText = d;

                        if (cellDate < today) {
                            btn.disabled = true;
                            btn.classList.add('disabled');
                        } else {
                            btn.addEventListener('click', function () {
                                document.querySelectorAll('.jetx-cal-btn').forEach(b => b.classList.remove('active'));
                                btn.classList.add('active');
                                fetchAvailableSlots(cellDate);
                            });
                        }
                        cell.appendChild(btn);
                        grid.appendChild(cell);
                    }
                }

                function fetchAvailableSlots(dateObj) {
                    const dayNames = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];
                    const selectedDateText = dayNames[dateObj.getDay()] + ', ' + monthNames[dateObj.getMonth()] + ' ' + dateObj.getDate();
                    document.getElementById('jetx-selected-date-label').innerText = selectedDateText;

                    document.getElementById('jetx-time-slots').style.display = 'block';
                    document.getElementById('jetx-time-buttons').innerHTML = '';
                    document.getElementById('jetx-slots-loading').style.display = 'block';
                    if (announcer) announcer.textContent = `Loading available times for ${selectedDateText}.`;

                    let yyyy = dateObj.getFullYear();
                    let mm = dateObj.getMonth() + 1;
                    let dd = dateObj.getDate();
                    if (mm < 10) mm = '0' + mm;
                    if (dd < 10) dd = '0' + dd;
                    let dateStr = yyyy + '-' + mm + '-' + dd;

                    const fd = new FormData();
                    fd.append('action', 'jetx_get_available_slots');
                    fd.append('jetx_nonce', document.getElementById('jetx_nonce').value);
                    fd.append('date', dateStr);
                    fd.append('duration', selectedDuration);
                    fd.append('timezone', selectedTimezone);

                    fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                        method: 'POST',
                        body: fd
                    })
                        .then(res => res.json())
                        .then(data => {
                            document.getElementById('jetx-slots-loading').style.display = 'none';
                            if (data.success) {
                                renderTimeSlots(data.data, dateStr);
                            } else {
                                document.getElementById('jetx-time-buttons').innerHTML = '<p style="color:red; font-size:13px;">Error: ' + data.data + '</p>';
                                if (announcer) announcer.textContent = 'Could not load available times.';
                            }
                        })
                        .catch(err => {
                            document.getElementById('jetx-slots-loading').style.display = 'none';
                            document.getElementById('jetx-time-buttons').innerHTML = '<p style="color:red; font-size:13px;">Network error.</p>';
                            if (announcer) announcer.textContent = 'Network error while loading available times.';
                        });
                }

                function renderTimeSlots(availableSlots, dateStr) {
                    const timeButtonsContainer = document.getElementById('jetx-time-buttons');
                    timeButtonsContainer.innerHTML = '';

                    if (availableSlots.length === 0) {
                        timeButtonsContainer.innerHTML = '<p style="font-size:14px; text-align:center;">No availability on this date.</p>';
                        if (announcer) announcer.textContent = 'No available times for the selected date.';
                        return;
                    }
                    if (announcer) announcer.textContent = `${availableSlots.length} available time slots loaded.`;

                    availableSlots.forEach(timeStr24 => {
                        let parts = timeStr24.split(':');
                        let hour24 = parseInt(parts[0], 10);
                        let minStr = parts[1];
                        let hour12 = hour24 % 12 || 12;
                        let ampm = hour24 >= 12 ? 'pm' : 'am';
                        let timeStr12 = hour12 + ':' + minStr + ampm;

                        let wrapper = document.createElement('div');
                        wrapper.className = 'jetx-slot-wrapper';

                        let btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'jetx-time-btn';
                        btn.innerText = timeStr12;

                        let confirmBtn = document.createElement('button');
                        confirmBtn.type = 'button';
                        confirmBtn.className = 'jetx-confirm-btn';
                        confirmBtn.innerText = 'Next';
                        confirmBtn.style.display = 'none';

                        btn.addEventListener('click', function () {
                            document.querySelectorAll('.jetx-time-btn').forEach(b => b.classList.remove('active'));
                            document.querySelectorAll('.jetx-confirm-btn').forEach(b => b.style.display = 'none');
                            document.querySelectorAll('.jetx-slot-wrapper').forEach(w => w.classList.remove('show-confirm'));

                            btn.classList.add('active');
                            confirmBtn.style.display = 'block';
                            wrapper.classList.add('show-confirm');
                        });

                        confirmBtn.addEventListener('click', function () {
                            document.getElementById('jetx_date').value = dateStr;
                            document.getElementById('jetx_time').value = timeStr24;
                            document.getElementById('jetx-step-1').style.display = 'none';
                            document.getElementById('jetx-step-2').style.display = 'block';
                            if (announcer) announcer.textContent = `Selected time ${timeStr12}. Enter your details.`;
                            document.getElementById('jetx-step-2-title').focus();
                        });

                        wrapper.appendChild(btn);
                        wrapper.appendChild(confirmBtn);
                        timeButtonsContainer.appendChild(wrapper);
                    });
                }

                document.getElementById('jetx-prev-month').addEventListener('click', () => {
                    displayMonth--;
                    if (displayMonth < 0) { displayMonth = 11; displayYear--; }
                    document.getElementById('jetx-time-slots').style.display = 'none';
                    renderCalendar();
                });

                document.getElementById('jetx-next-month').addEventListener('click', () => {
                    displayMonth++;
                    if (displayMonth > 11) { displayMonth = 0; displayYear++; }
                    document.getElementById('jetx-time-slots').style.display = 'none';
                    renderCalendar();
                });

                // Form Submit Error Catch
                document.getElementById('jetx-booking-form').addEventListener('submit', function (e) {
                    e.preventDefault();
                    const formData = new FormData(this);
                    formData.append('action', 'jetx_submit_booking');

                    const submitBtn = document.getElementById('jetx-submit-btn');
                    const messageDiv = document.getElementById('jetx-booking-message');
                    submitBtn.disabled = true;
                    messageDiv.className = '';
                    messageDiv.innerText = 'Processing...';

                    fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                        method: 'POST',
                        body: formData
                    })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                messageDiv.className = 'jetx-booking-message-success';
                                messageDiv.innerText = 'Booking successful! Check your email for details.';
                                this.reset();
                                submitBtn.style.display = 'none';
                                if (announcer) announcer.textContent = 'Booking successful.';
                            } else {
                                messageDiv.className = 'jetx-booking-message-error';
                                messageDiv.innerText = 'Error: ' + data.data;
                                submitBtn.disabled = false;
                                if (announcer) announcer.textContent = 'Booking failed. Please review the error message.';
                            }
                        })
                        .catch(error => {
                            messageDiv.className = 'jetx-booking-message-error';
                            messageDiv.innerText = 'An error occurred. Please try again.';
                            submitBtn.disabled = false;
                            if (announcer) announcer.textContent = 'Booking request failed due to a network error.';
                        });
                });
            });
        </script>
        <?php
        return ob_get_clean();
    }

    public function handle_booking_submission()
    {
        if (!isset($_POST['jetx_nonce']) || !wp_verify_nonce($_POST['jetx_nonce'], 'jetx_submit_booking_nonce')) {
            wp_send_json_error('Security check failed.');
            return;
        }

        $name = sanitize_text_field(wp_unslash($_POST['jetx_name']));
        $email = sanitize_email(wp_unslash($_POST['jetx_email']));
        $date = sanitize_text_field(wp_unslash($_POST['jetx_date']));
        $time = sanitize_text_field(wp_unslash($_POST['jetx_time']));
        $service_title = sanitize_text_field(wp_unslash($_POST['jetx_service']));
        $duration = (int) sanitize_text_field(wp_unslash($_POST['jetx_duration']));
        $timezone = sanitize_text_field(wp_unslash($_POST['jetx_timezone'] ?? ''));
        if (empty($timezone))
            $timezone = 'UTC';

        if (empty($name) || empty($email) || empty($date) || empty($time) || empty($service_title) || empty($duration)) {
            wp_send_json_error('All fields are required.');
            return;
        }

        if (!is_email($email)) {
            wp_send_json_error('Invalid email address.');
            return;
        }

        try {
            $tz = new \DateTimeZone($timezone);
        } catch (Exception $e) {
            $tz = new \DateTimeZone('UTC');
        }

        $start_dt = new \DateTime("$date $time", $tz);
        $end_dt = clone $start_dt;
        $end_dt->modify("+$duration minutes");

        $start_time = $start_dt->format('c');
        $end_time = $end_dt->format('c');

        $google_api = new Google_API();

        // Final Double Booking Check right before insert
        try {
            $busy_blocks = $google_api->check_freebusy($start_time, $end_time);
            if (count($busy_blocks) > 0) {
                wp_send_json_error('This time slot is no longer available. Please select another.');
                return;
            }
        } catch (Exception $e) {
            wp_send_json_error('Failed to verify availability.');
            return;
        }

        try {
            $event = $google_api->create_booking_event(array(
                'name' => $name,
                'email' => $email,
                'service' => $service_title,
                'start_time' => $start_time,
                'end_time' => $end_time,
                'timezone' => $timezone,
            ));
            wp_send_json_success($event->getHtmlLink());
        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
}
