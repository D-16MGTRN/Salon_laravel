const { chromium } = require('playwright');

(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage({ viewport: { width: 1920, height: 1080 } });
  
  // Login
  await page.goto('http://127.0.0.1:8000/login');
  await page.fill('input[name="email"]', 'admin@precyssalon.com');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL('**/admin/**');
  
  // Go to schedules
  await page.goto('http://127.0.0.1:8000/admin/schedules');
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(1000);
  
  // Screenshot
  await page.screenshot({ path: 'schedule-fix.png', fullPage: true });
  console.log('Screenshot saved to schedule-fix.png');
  
  await browser.close();
})();
