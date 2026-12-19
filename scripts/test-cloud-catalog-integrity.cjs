const fs = require('node:fs');
const source = fs.readFileSync('src/components/catalog/CloudThemeCatalogModal.tsx', 'utf8');
const checks = [
  ['catalog does not generate fake text files as ZIP downloads', !source.includes('new Blob(') && !source.includes('URL.createObjectURL') && !source.includes('standalone.txt')],
  ['catalog does not simulate installation with timers', !source.includes('setTimeout(')],
  ['catalog does not claim a demo package was installed', !source.includes('با موفقیت نصب و روی سایت فعال شد') && !source.includes('با موفقیت ایمپورت و فعال شد')],
  ['unverified ratings/download counts/sizes are not represented as product facts', !/rating:\s*[0-9]/.test(source) && !/downloads:\s*'[^']+'/.test(source) && !/zipSize:\s*'[^']+'/.test(source)],
  ['catalog marks its entries as preview/demo items', source.includes("badge: 'نمونه نمایشی'") || source.includes('کاتالوگ نمایشی')],
  ['catalog explicitly discloses that real ZIP artifacts are not published', source.includes('ZIP منتشر نشده') || source.includes('بستهٔ نصبِ تأییدشده')],
];
let failed = 0;
for (const [label, passed] of checks) {
  process.stdout.write((passed ? 'PASS ' : 'FAIL ') + label + String.fromCharCode(10));
  if (!passed) failed++;
}
if (failed) process.exit(1);
process.stdout.write(String.fromCharCode(10) + checks.length + '/' + checks.length + ' cloud catalog integrity checks passed.' + String.fromCharCode(10));
