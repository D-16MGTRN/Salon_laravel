const fs = require('fs');
const css = fs.readFileSync('c:/xampp/htdocs/salon/public/build/assets/app-YogUhMkF.css', 'utf8');
const lines = css.split('}');
const result = [];
for (let i = 0; i < lines.length; i++) {
  if (lines[i].includes('landing-mobile-panel') || lines[i].includes('landing-nav-open')) {
    result.push(lines[i] + '}');
  }
}
console.log(result.slice(0, 10).join('\n---\n'));