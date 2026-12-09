
document.addEventListener('DOMContentLoaded', () => {

    const form = document.getElementById('rfidForm');
    const cardInput = document.getElementById('cardNumber');
    const demoCard = document.getElementById('demoCard');
    const scanner = document.getElementById('scannerDevice');
    const scannerStatus = document.getElementById('scannerStatus');
    const result = document.getElementById('scanResult');
    const clock = document.getElementById('scannerClock');
    const tableBody = document.getElementById('recentScansBody');

    if (!form) return;

    let processing = false;

    // =====================================
    // LIVE CLOCK
    // =====================================

    function updateClock() {

        clock.textContent = new Date().toLocaleTimeString(
            'en-IN',
            {
                timeZone: 'Asia/Kolkata',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            }
        );
    }

    updateClock();

    setInterval(updateClock, 1000);

    // =====================================
    // DEMO CARD SELECTION
    // =====================================

    demoCard.addEventListener('change', () => {

        cardInput.value = demoCard.value;

        cardInput.focus();

    });

    // Safely display database values inside HTML.

    function escapeHtml(value) {

        const div = document.createElement('div');

        div.textContent = value ?? '';

        return div.innerHTML;
    }

    function refreshIcons() {

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    // =====================================
    // DISPLAY SCAN RESULT
    // =====================================

    function showSuccess(data) {

        const student = data.student;
        const attendance = data.attendance;

        const status = attendance.status === 'late'
            ? 'late'
            : 'present';

        result.className = 'scan-result success';

        result.innerHTML = `
            <div class="scan-result-icon">
                <i data-lucide="check-circle"></i>
            </div>

            <h3>${escapeHtml(data.message)}</h3>

            <div class="scan-student-name">
                ${escapeHtml(student.name)}
            </div>

            <p>
                ${escapeHtml(student.roll_number)}
                &bull;
                ${escapeHtml(student.department)}
            </p>

            <div class="scan-result-time">
                ${escapeHtml(attendance.time)}
            </div>

            <span class="status-badge ${status}">
                ${escapeHtml(status.toUpperCase())}
            </span>

            <div class="scan-card-number">
                ${escapeHtml(student.card_number)}
            </div>
        `;

        scanner.classList.remove('scanning', 'error');

        scanner.classList.add('success');

        scannerStatus.textContent = 'Scan successful';

        updateRecentScans(data);

        refreshIcons();
    }

    function showError(message) {

        result.className = 'scan-result error';

        result.innerHTML = `
            <div class="scan-result-icon">
                <i data-lucide="circle-x"></i>
            </div>

            <h3>Scan unsuccessful</h3>

            <p>${escapeHtml(message)}</p>

            <span class="scan-error-hint">
                Verify the card and try again.
            </span>
        `;

        scanner.classList.remove('scanning', 'success');

        scanner.classList.add('error');

        scannerStatus.textContent = 'Scan rejected';

        refreshIcons();
    }

    // =====================================
    // UPDATE RECENT ATTENDANCE TABLE
    // =====================================

    function updateRecentScans(data) {

        const student = data.student;
        const attendance = data.attendance;

        const emptyRow = document.getElementById('emptyScans');

        if (emptyRow) {
            emptyRow.remove();
        }

        const existingRows = tableBody.querySelectorAll('tr');

        existingRows.forEach(row => {

            if (row.dataset.roll === student.roll_number) {
                row.remove();
            }

        });

        const row = document.createElement('tr');

        row.dataset.roll = student.roll_number;

        const status = attendance.status === 'late'
            ? 'late'
            : 'present';

        row.innerHTML = `
            <td>
                <div class="table-student">

                    <div class="table-avatar">
                        ${escapeHtml(student.name.charAt(0).toUpperCase())}
                    </div>

                    <div>
                        <strong>
                            ${escapeHtml(student.name)}
                        </strong>

                        <small>
                            ${escapeHtml(student.roll_number)}
                        </small>
                    </div>

                </div>
            </td>

            <td>${escapeHtml(student.card_number)}</td>

            <td>${escapeHtml(attendance.check_in || '—')}</td>

            <td>${escapeHtml(attendance.check_out || '—')}</td>

            <td>
                <span class="status-badge ${status}">
                    ${escapeHtml(status.toUpperCase())}
                </span>
            </td>
        `;

        tableBody.prepend(row);

        while (tableBody.children.length > 10) {

            tableBody.lastElementChild.remove();

        }
    }

    // =====================================
    // PROCESS RFID SCAN
    // =====================================

    form.addEventListener('submit', async event => {

        event.preventDefault();

        if (processing) return;

        const cardNumber = cardInput.value.trim();

        if (!cardNumber) {

            showError('Please enter an RFID card number.');

            return;
        }

        processing = true;

        const action = event.submitter?.value || 'check_in';

        const buttons = form.querySelectorAll('button');

        buttons.forEach(button => {
            button.disabled = true;
        });

        scanner.classList.remove('success', 'error');

        scanner.classList.add('scanning');

        scannerStatus.textContent = 'Reading RFID card...';

        result.className = 'scan-result idle';

        result.innerHTML = `
            <div class="scan-result-icon">
                <i data-lucide="loader-circle" class="spin-icon"></i>
            </div>

            <h3>Processing scan...</h3>

            <p>Validating student and attendance information.</p>
        `;

        refreshIcons();

        const formData = new FormData(form);

        formData.set('action', action);

        try {

            // Small visual delay to simulate a card reader.

            await new Promise(resolve => {
                setTimeout(resolve, 650);
            });

            const response = await fetch('/api/rfid.php', {

                method: 'POST',

                body: formData,

                credentials: 'same-origin'

            });

            const data = await response.json();

            if (data.success) {

                showSuccess(data);

            } else {

                showError(data.message || 'Scan failed.');

            }

        } catch (error) {

            console.error(error);

            showError(
                'Unable to process the scan. Check the server or sign in again.'
            );

        } finally {

            processing = false;

            buttons.forEach(button => {
                button.disabled = false;
            });

            cardInput.focus();

            cardInput.select();
        }

    });

});
