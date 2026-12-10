'use strict';

const assert = require('node:assert/strict');
const calendar = require('../assets/nepali-calendar.js');

assert.deepEqual(calendar.toBS('2023-04-14'), { year: 2080, month: 0, date: 1 });
assert.deepEqual(calendar.toBS('2026-12-10'), { year: 2083, month: 7, date: 24 });
assert.deepEqual(calendar.toBS('2026-12-16'), { year: 2083, month: 8, date: 1 });
assert.equal(calendar.formatBS('2026-12-10', true), 'Thursday, 24 Mangsir 2083');
assert.equal(calendar.monthLabel('2026-12-01', '2026-12-31'), 'Mangsir 2083 – Poush 2083');
assert.deepEqual(calendar.toBS('2023-04-13'), { year: 2079, month: 11, date: 30 });
assert.equal(calendar.toBS('2026-02-30'), null);

console.log('Nepali calendar conversion tests passed.');
