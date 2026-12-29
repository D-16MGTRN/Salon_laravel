const { chromium } = require('playwright');
const fs = require('fs');

async function testExceptionSave() {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage();

    // Capture console messages
    page.on('console', msg => console.log(`[${msg.type()}] ${msg.text()}`));
    page.on('pageerror', err => console.log(`[pageerror] ${err.message}`));

    // Capture JavaScript errors
    page.on('console', msg => {
        if (msg.type() === 'error') {
            console.log('[JS ERROR]', msg.text());
        }
    });

    // Capture all network responses
    page.on('response', async response => {
        if (response.url().includes('recurring-schedules') || response.url().includes('admin')) {
            const status = response.status();
            const text = await response.text();
            console.log(`[RESPONSE] ${response.request().method()} ${response.url()} - ${status}`);
            console.log(`[RESPONSE BODY] ${text}`);
        }
    });

    try {
        // Login as admin
        console.log('Logging in as admin...');
        await page.goto('http://127.0.0.1:8000/login');
        await page.waitForSelector('input[name="email"]');
        await page.fill('input[name="email"]', 'admin@precyssalon.com');
        await page.fill('input[name="password"]', 'password');
        await page.click('button[type="submit"]');
        await page.waitForURL('**/admin/dashboard');
        console.log('Logged in, URL:', page.url());

        // Navigate to schedules page
        await page.goto('http://127.0.0.1:8000/admin/schedules');
        await page.waitForSelector('#addExceptionModal', { state: 'attached' });
        console.log('On schedules page');

        // Click "Add Exception" button for first staff member
        // First, find the add exception button in the exceptions table
        const addExceptionBtn = await page.waitForSelector('button[onclick*="showAddExceptionModal"]', { state: 'attached' });
        await addExceptionBtn.click();
        console.log('Clicked Add Exception button');

        // Wait for modal to open
        await page.waitForSelector('#addExceptionModal.show', { timeout: 5000 });
        console.log('Add Exception modal opened');

        // Fill the form
        await page.waitForSelector('#exception-staff');
        await page.selectOption('#exception-staff', { index: 1 }); // Select first staff member
        console.log('Selected staff');

        // Set date to tomorrow
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        const dateStr = tomorrow.toISOString().split('T')[0];
        await page.fill('#exception-date', dateStr);
        console.log('Set date to:', dateStr);

        // Set status to working (default)
        await page.click('#exc-status-working');
        console.log('Set status to working');

        // Set times
        await page.fill('#exc-starts-at', '10:00');
        await page.fill('#exc-ends-at', '16:00');
        console.log('Set times');

        // Call handleSaveException directly via page.evaluate
        console.log('Calling handleSaveException directly...');
        await page.evaluate(() => handleSaveException());
        console.log('handleSaveException called');

        // Wait for response - check for toast
        await page.waitForTimeout(5000);

        // Check for toast
        const toasts = await page.$$('.toast');
        for (const toast of toasts) {
            const text = await toast.textContent();
            console.log('Toast:', text);
        }

        // Check if modal closed
        const modalVisible = await page.isVisible('#addExceptionModal.show');
        console.log('Modal still visible:', modalVisible);

        // Check if exception was saved - look for it in the exceptions table
        await page.waitForTimeout(2000);
        const exceptionTable = await page.waitForSelector('table.salon-table tbody');
        const rows = await exceptionTable.$$('tr');
        console.log('All rows:', rows.length);
        for (const row of rows) {
            const text = await row.textContent();
            console.log('Row:', text);
        }

        // Check current URL
        console.log('Current URL:', page.url());

        // Take screenshot
        await page.screenshot({ path: 'schedule-exception-save.png', fullPage: true });
        console.log('Screenshot saved');

    } catch (e) {
        console.error('Error:', e.message);
        await page.screenshot({ path: 'schedule-exception-error.png', fullPage: true });
    } finally {
        await browser.close();
    }
}

testExceptionSave();