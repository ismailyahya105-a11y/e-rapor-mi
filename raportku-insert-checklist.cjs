const fs = require('node:fs');
const crypto = require('node:crypto');

const view = 'resources/views/admin/report-drafts/preview.blade.php';
const partial = 'resources/views/admin/report-drafts/partials/checklist.blade.php';
const include = "@include('admin.report-drafts.partials.checklist')";
const sha256 = bytes => crypto.createHash('sha256').update(bytes).digest('hex');

function main() {
  const [lineArg, expectedHash] = process.argv.slice(2);
  const original = fs.readFileSync(view);
  const hash = sha256(original);
  const lines = new TextDecoder('utf-8', { fatal: true }).decode(original).split('\n');
  if (!lineArg) { console.log('SHA256 ' + hash); lines.forEach((line, index) => console.log((index + 1) + ' ' + line)); return; }
  if (hash !== expectedHash) throw new Error('File changed. Read the lines and hash again.');
  if (!fs.existsSync(partial)) throw new Error('Create the checklist partial first.');
  if (lines.some(line => line.trim() === include)) { console.log('Include already present.'); return; }
  const line = Number(lineArg);
  if (!Number.isSafeInteger(line) || line < 1 || line >= lines.length || original.includes(13) || original.at(-1) !== 10 || original.subarray(0, 3).equals(Buffer.from([239, 187, 191]))) throw new Error('Expected a valid line in a UTF-8 file with LF and no BOM.');
  let offset = 0; for (let n = 1; n < line; n++) offset = original.indexOf(10, offset) + 1;
  const insertion = Buffer.from(lines[line - 1].match(/^[ \t]*/)[0] + include + '\n', 'utf-8');
  const temp = view + '.' + crypto.randomUUID() + '.tmp';
  try { fs.writeFileSync(temp, Buffer.concat([original.subarray(0, offset), insertion, original.subarray(offset)]), { flag: 'wx', mode: fs.statSync(view).mode & 0o777 }); if (sha256(fs.readFileSync(view)) !== hash) throw new Error('File changed during edit.'); fs.renameSync(temp, view); } finally { fs.rmSync(temp, { force: true }); }
  console.log('Inserted include before line ' + line + '.');
}
main();
