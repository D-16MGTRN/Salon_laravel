const { chromium } = require('playwright');
const fs = require('fs');

async function testSaveAllFlow() {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage();

    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    page.on('console', msg => {
        if (msg.type() === 'error') errors.push(msg.text());
    });

    // Intercept the save request to see response
    page.on('response', async response => {
        if (response.url().includes('recurring-schedules') && (response.request().method() === 'POST' || response.request().method() === 'PUT')) {
            const body = await response.text();
            console.log(`[${response.request().method()}] ${response.url()} - Status: ${response.status()}`);
            console.log('Response:', body);
        }
    });

    try {
        // 1. Login as admin
        console.log('Logging in as admin...');
        await page.goto('http://127.0.0.1:8000/login', { waitUntil: 'networkidle' });
        await page.fill('input[name="email"]', 'admin@precyssalon.com');
        await page.fill('input[name="password"]', 'password');
        await page.click('button[type="submit"]');
        await page.waitForURL('**/admin/dashboard');
        console.log('Login successful, on dashboard');

        // 2. Go to schedules page
        await page.goto('http://127.0.0.1:8000/admin/schedules', { waitUntil: 'networkidle' });

        // Wait for bootstrap to be available
        await page.waitForFunction(() => typeof bootstrap !== 'undefined', { timeout: 10000 });
        console.log('Bootstrap loaded:', typeof bootstrap);

        // Check all key functions exist
        const funcs = await page.evaluate(() => ({
            toggleDayStatus: typeof toggleDayStatus,
            saveAllDaysSchedule: typeof saveAllDaysSchedule,
            showAddExceptionModal: typeof showAddExceptionModal,
            SCHEDULER: typeof SCHEDULER,
            bootstrap: typeof bootstrap,
        }));
        console.log('Functions:', funcs);

        // 3. Open Emily Davis's schedule modal (staff ID 3)
        console.log('Opening Emily Davis schedule modal...');
        // The button uses data-bs-target="#staffScheduleModal-3"
        await page.click('[data-bs-target="#staffScheduleModal-3"]');

        // Wait for modal to open
        await page.waitForSelector('#staffScheduleModal-3.show', { timeout: 5000 });
        console.log('Modal opened');

        // 4. Toggle Monday to Working and set times
        console.log('Setting Monday schedule...');
        const mondayCheckbox = page.locator('#status-3-monday');
        await mondayCheckbox.check();
        await page.waitForTimeout(200); // allow toggleDayStatus to enable fields

        await page.fill('#start-3-monday', '09:00');
        await page.fill('#end-3-monday', '17:00');
        await page.fill('#break-start-3-monday', '12:00');
        await page.fill('#break-end-3-monday', '13:00');

        // 5. Click Save All Changes button
        console.log('Clicking Save All Changes...');
        const saveBtn = page.locator('#staffScheduleModal-3 .modal-footer .btn-salon');
        await saveBtn.click();

        // 6. Wait for toast or reload
        await page.waitForTimeout(3000);

        // Check for toast success message
        const toastText = await page.evaluate(() => {
            const toast = document.querySelector('.toast');
            return toast ? toast.textContent : 'No toast found';
        });
        console.log('Toast:', toastText);

        // 7. Verify in database by checking if schedule appears in page
        console.log('Checking if schedule appears in page...');
        const savedData = await page.evaluate(() => {
            // Check if Monday shows "Saved" now
            const mondayStatus = document.querySelector('#status-3-monday');
            const savedIndicator = document.querySelector('td:has(#status-3-monday) + td + td + td + td .text-success');
            return {
                checkboxChecked: mondayStatus?.checked,
                savedIndicator: savedIndicator?.textContent || 'Not found',
            };
        });
        console.log('Saved data:', savedData);

        // Take final screenshot
        await page.screenshot({ path: 'schedule-after-save.png', fullPage: true });
        console.log('Screenshot saved');

        // Check if page reloaded (indicates success)
        const finalUrl = page.url();
        console.log('Final URL:', finalUrl);

    } catch (e) {
        console.error('Test error:', e.message);
        await page.screenshot({ path: 'schedule-error.png', fullPage: true });
    } finally {
        console.log('Page errors:', errors);
        await browser.close();
    }
}

testSaveAllFlow();