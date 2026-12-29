const { chromium } = require('playwright');

(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage({ viewport: { width: 1920, height: 1080 } });
  page.on('console', m => console.log('[console]', m.type(), m.text()));
  page.on('pageerror', e => console.log('[pageerror]', e.message));

  await page.goto('http://127.0.0.1:8000/login', { waitUntil: 'networkidle' });
  await page.waitForSelector('input[name="email"]', { state: 'visible' });
  await page.fill('input[name="email"]', 'admin@precyssalon.com');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL('**/admin/**');
  await page.goto('http://127.0.0.1:8000/admin/schedules', { waitUntil: 'networkidle' });
  await page.waitForTimeout(1500);

  const data = await page.evaluate(() => {
    const r = (el) => {
      if (!el) return null;
      const b = el.getBoundingClientRect();
      return { left: Math.round(b.left), right: Math.round(b.right), width: Math.round(b.width), top: Math.round(b.top) };
    };
    const cs = (el, prop) => el ? getComputedStyle(el)[prop] : null;
    const mainPanel = document.querySelector('.main-panel');
    const sidebar = document.querySelector('.sidebar');
    const topbar = document.querySelector('.topbar');
    const pageContent = document.querySelector('.page-content');
    const tables = [...document.querySelectorAll('.table')].slice(0, 8).map(t => ({
      cls: t.className,
      rect: r(t),
      parentResponsive: t.parentElement && t.parentElement.classList.contains('table-responsive') ? {
        rect: r(t.parentElement),
        scrollLeft: t.parentElement.scrollLeft,
        scrollWidth: t.parentElement.scrollWidth,
        clientWidth: t.parentElement.clientWidth,
        overflowX: getComputedStyle(t.parentElement).overflowX
      } : null
    }));
    const cards = [...document.querySelectorAll('main .content-card')].slice(0, 6).map(c => ({ rect: r(c), overflow: getComputedStyle(c).overflow }));
    let widest = [];
    document.querySelectorAll('*').forEach(el => {
      const b = el.getBoundingClientRect();
      if (b.right > window.innerWidth + 10 && b.width > 0) {
        widest.push({ tag: el.tagName, cls: (el.className.baseVal !== undefined ? el.className.baseVal : el.className || '').toString().slice(0, 80), right: Math.round(b.right), width: Math.round(b.width) });
      }
    });
    widest.sort((a, b) => b.right - a.right);
    return {
      innerWidth: window.innerWidth,
      docScrollWidth: document.documentElement.scrollWidth,
      bodyScrollWidth: document.body.scrollWidth,
      scrollX: window.scrollX,
      mainPanel: { rect: r(mainPanel), marginLeft: cs(mainPanel, 'marginLeft') },
      sidebar: { rect: r(sidebar), width: cs(sidebar, 'width'), position: cs(sidebar, 'position') },
      topbar: { rect: r(topbar), position: cs(topbar, 'position') },
      pageContent: { rect: r(pageContent), paddingLeft: cs(pageContent, 'paddingLeft'), paddingRight: cs(pageContent, 'paddingRight') },
      tables,
      cards,
      widest: widest.slice(0, 12)
    };
  });
  console.log(JSON.stringify(data, null, 2));

  await page.screenshot({ path: 'schedule-viewport.png' });
  await browser.close();
})();
