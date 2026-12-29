const { chromium } = require('playwright');

(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage({ viewport: { width: 1920, height: 1080 } });

  await page.goto('http://127.0.0.1:8000/login', { waitUntil: 'networkidle' });
  await page.fill('input[name="email"]', 'admin@precyssalon.com');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL('**/admin/**');
  await page.goto('http://127.0.0.1:8000/admin/schedules', { waitUntil: 'networkidle' });
  await page.waitForTimeout(1000);

  const html = await page.evaluate(() => {
    // Walk direct children of body or .app-shell
    const shell = document.querySelector('.app-shell') || document.body;
    return Array.from(shell.children).map(c => ({
      tag: c.tagName,
      cls: c.className,
      id: c.id,
      childCount: c.children.length,
      rect: { left: Math.round(c.getBoundingClientRect().left), top: Math.round(c.getBoundingClientRect().top) }
    }));
  });
  console.log('App shell direct children:', JSON.stringify(html, null, 2));

  // Also print the immediate parents of the first table
  const parents = await page.evaluate(() => {
    const t = document.querySelector('.table');
    const path = [];
    let cur = t;
    while (cur && cur !== document.body) {
      path.push(`${cur.tagName}.${cur.className.toString().replace(/\s+/g, '.')}${cur.id ? '#' + cur.id : ''}`);
      cur = cur.parentElement;
    }
    return path;
  });
  console.log('Table parent chain:', parents);

  await browser.close();
})();
