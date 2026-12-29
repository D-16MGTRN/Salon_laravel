const { chromium } = require('playwright');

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

        // Check all key functions exist
        const funcs = await page.evaluate(() => ({
            toggleDayStatus: typeof toggleDayStatus,
            saveAllDaysSchedule: typeof saveAllDaysSchedule,
            showAddExceptionModal: typeof showAddExceptionModal,
            SCHEDULER: typeof SCHEDULER,
            bootstrap: typeof bootstrap,
        }));
        console.log('Functions:', funcs);

        // 3. Open Mike Chen's schedule modal (staff ID 3)
        console.log('Opening Mike Chen schedule modal...');
        await page.click('[data-bs-target="#staffScheduleModal-3"]');

        // Wait for modal to open
        await page.waitForSelector('#staffScheduleModal-3.show', { timeout: 5000 });
        console.log('Modal opened');

        // 4. Update Monday - change end time to 18:00
        console.log('Updating Monday schedule...');
        await page.fill('#end-3-monday', '18:00');

        // 5. Add Tuesday
        console.log('Adding Tuesday schedule...');
        const tuesdayCheckbox = page.locator('#status-3-tuesday');
        await tuesdayCheckbox.check();
        await page.waitForTimeout(200);
        await page.fill('#start-3-tuesday', '10:00');
        await page.fill('#end-3-tuesday', '16:00');

        // 6. Click Save All Changes button
        console.log('Clicking Save All Changes...');
        const saveBtn = page.locator('#staffScheduleModal-3 .modal-footer .btn-salon');
        await saveBtn.click();

        // 7. Wait for reload
        await page.waitForTimeout(3000);

        // Check database
        console.log('Checking database...');

        // Take screenshot
        await page.screenshot({ path: 'schedule-after-save2.png', fullPage: true });
        console.log('Screenshot saved');

    } catch (e) {
        console.error('Test error:', e.message);
        await page.screenshot({ path: 'schedule-error2.png', fullPage: true });
    } finally {
        console.log('Page errors:', errors);
        await browser.close();
    }
}

testSaveAllFlow();