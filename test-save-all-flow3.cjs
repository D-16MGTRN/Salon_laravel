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
        if (response.url().includes('recurring-schedules') && (response.request().method() === 'POST' || response.request().method() === 'PUT' || response.request().method() === 'DELETE')) {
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

        // 3. Open Mike Chen's schedule modal (staff ID 3)
        console.log('Opening Mike Chen schedule modal...');
        await page.click('[data-bs-target="#staffScheduleModal-3"]');

        // Wait for modal to open
        await page.waitForSelector('#staffScheduleModal-3.show', { timeout: 5000 });
        console.log('Modal opened');

        // 4. Set Monday to Day Off (uncheck)
        console.log('Setting Monday to Day Off...');
        await page.uncheck('#status-3-monday');
        await page.waitForTimeout(200);

        // 5. Click Save All Changes button
        console.log('Clicking Save All Changes...');
        const saveBtn = page.locator('#staffScheduleModal-3 .modal-footer .btn-salon');
        await saveBtn.click();

        // 6. Wait for reload
        await page.waitForTimeout(3000);

        // Check database
        console.log('Checking database...');

        // Take screenshot
        await page.screenshot({ path: 'schedule-after-save3.png', fullPage: true });
        console.log('Screenshot saved');

    } catch (e) {
        console.error('Test error:', e.message);
        await page.screenshot({ path: 'schedule-error3.png', fullPage: true });
    } finally {
        console.log('Page errors:', errors);
        await browser.close();
    }
}

testSaveAllFlow();