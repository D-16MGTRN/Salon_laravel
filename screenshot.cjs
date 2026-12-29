const { chromium } = require('playwright');

const url = process.argv[2] || 'http://127.0.0.1:8000/admin/schedules';
const output = process.argv[3] || 'schedule-current.png';
const waitTime = process.argv[4] === '--wait' ? parseInt(process.argv[5]) : 2000;

(async () => {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext({ viewport: { width: 1920, height: 1080 } });
  const page = await context.newPage();

  // Login first
  await page.goto('http://127.0.0.1:8000/login', { waitUntil: 'networkidle' });
  await page.waitForSelector('input[name="email"]', { state: 'visible' });
  await page.fill('input[name="email"]', 'admin@precyssalon.com');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL('**/dashboard**');

  // Now go to the target URL
  await page.goto(url, { waitUntil: 'networkidle' });
  await page.waitForTimeout(waitTime);

  await page.screenshot({ path: output });
  console.log('Saved ' + output);

  await browser.close();
})();
