import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

// Pure rule checks: never send a lead or open WhatsApp.
const script = readFileSync('public/assets/js/eligibility-quiz.js', 'utf8');
const start = script.indexOf('const resultFor = () => {');
const end = script.indexOf("\n    form.addEventListener", start);
assert(start >= 0 && end > start);
const evaluate = new Function('form', `${script.slice(start, end)}; return resultFor();`);
const defaults = {
  q1: '18-40', q2: '-3 to -8', q3: 'Mild', q4: 'Yes',
  q5: 'No', q6: 'No', q7: 'No', q8: 'No',
};
const result = (overrides = {}) => evaluate({
  elements: Object.fromEntries(Object.entries({ ...defaults, ...overrides }).map(([key, value]) => [key, { value }])),
});
assert.equal(result().title, 'Likely a good candidate');
for (const overrides of [{ q1: '45+' }, { q2: 'Above -12' }, { q3: 'Moderate-high' }]) {
  assert.equal(result(overrides).title, 'Possibly a candidate — needs evaluation');
}
for (const overrides of [{ q4: 'No, still changing' }, { q8: 'Frequently' }, { q7: 'Yes, uncontrolled' }, { q2: 'Not sure' }]) {
  assert.equal(result(overrides).title, 'Needs tests before we can say');
}
assert.match(result({ q1: 'Under 18' }).message, /You are under 18/);
assert.match(result({ q6: 'Yes' }).message, /pregnant or breastfeeding/);
assert.equal(result({ q1: 'Under 18', q7: 'Yes, uncontrolled' }).title, 'Not the right time to assess surgery');
console.log('PASS: 11 eligibility-rule cases; no contact details or messages submitted.');
