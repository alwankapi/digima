const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const template = fs.readFileSync(path.join(__dirname, '../resources/views/content-planning/form.blade.php'), 'utf8');
const source = template.match(/function syncDateTime\(fieldset\) \{[\s\S]*?\n            \}/)[0];
const makeFieldset = () => ({
    disabled: false,
    inputs: [{ value: '' }, { value: '' }, { value: '' }],
    querySelectorAll() { return this.inputs; },
});
const deadline = makeFieldset();
const publication = makeFieldset();
const sectionSelect = { value: 'DIGIMA' };
const context = vm.createContext({ deadline, sectionSelect });
vm.runInContext(source, context);
const sync = context.syncDateTime;
sync(deadline);
assert.equal(deadline.inputs[1].required, true);
assert.equal(deadline.inputs[2].required, true);
sync(publication);
assert.equal(publication.inputs[1].required, false);
assert.equal(publication.inputs[2].required, false);
publication.inputs[1].value = '2026-11-14';
sync(publication);
assert.equal(publication.inputs[2].required, true);
assert.equal(publication.inputs[0].value, '');
publication.inputs[2].value = '17:30';
sync(publication);
assert.equal(publication.inputs[0].value, '2026-11-14T17:30');
publication.inputs[1].value = '';
sync(publication);
assert.equal(publication.inputs[1].required, true);
assert.equal(publication.inputs[0].value, '');
publication.inputs[2].value = '';
sectionSelect.value = 'Marcom';
sync(publication);
assert.equal(publication.inputs[1].required, true);
assert.equal(publication.inputs[2].required, true);
deadline.disabled = true;
sync(deadline);
assert.equal(deadline.inputs[1].required, false);
assert.equal(deadline.inputs[2].required, false);
sectionSelect.value = 'DIGIMA';
deadline.disabled = false;
sync(deadline);
assert.equal(deadline.inputs[1].required, true);
console.log('Date/time synchronization checks passed.');

