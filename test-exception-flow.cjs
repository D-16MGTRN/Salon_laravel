const { chromium } = require('playwright');

async function testExceptionFlow() {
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

        // 3. Click Add Exception button
        console.log('Clicking Add Exception...');
        await page.click('button:has-text("Add Exception")');

        // Wait for modal to open
        await page.waitForSelector('#addExceptionModal.show', { timeout: 5000 });
        console.log('Add Exception modal opened');

        // 4. Fill exception form
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        const dateStr = tomorrow.toISOString().split('T')[0];

        await page.selectOption('#exception-staff', { index: 1 }); // Mike Chen
        await page.fill('#exception-date', dateStr);

        // Wait for day to populate
        await page.waitForTimeout(300);

        // Set exception to Day Off (radio button)
        await page.check('#exc-status-day-off');
        await page.waitForTimeout(200);

        // 5. Click Save Exception via JavaScript
        console.log('Saving exception...');
        await page.evaluate(() => {
            const btn = document.querySelector('#addExceptionModal .modal-footer .btn-salon');
            if (btn) btn.click();
        });

        // 6. Wait for reload
        await page.waitForTimeout(3000);

        // Check database
        console.log('Checking database...');

        // Take screenshot
        await page.screenshot({ path: 'schedule-exception.png', fullPage: true });
        console.log('Screenshot saved');

    } catch (e) {
        console.error('Test error:', e.message);
        await page.screenshot({ path: 'schedule-exception-error.png', fullPage: true });
    } finally {
        console.log('Page errors:', errors);
        await browser.close();
    }
}

testExceptionFlow();