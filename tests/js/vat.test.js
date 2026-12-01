// Run with: npm run test:js
// Same values as tests/Unit/VatCalculatorTest.php.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { calculate, displayCents, toCents, vatCents } from '../../resources/js/lib/vat.js';

const examples = [
    ['2000.00', '214.29', '1785.71'],
    ['1120.00', '120.00', '1000.00'],
    ['100.00', '10.71', '89.29'],
    ['333.33', '35.71', '297.62'],
    ['0.01', '0.00', '0.01'],
    ['0.00', '0.00', '0.00'],
];

for (const [after, vat, net] of examples) {
    test(`after ${after} -> VAT ${vat}, Net ${net}`, () => {
        const r = calculate(after, '0', 12);
        assert.equal(r.valid, true);
        assert.equal(r.amount_after_discount, after);
        assert.equal(r.total_vat, vat);
        assert.equal(r.net_of_vat, net);
    });
}

test('gross 2240.00, discount 240.00 -> after 2000.00', () => {
    const r = calculate('2240.00', '240.00', 12);
    assert.equal(r.amount_after_discount, '2000.00');
    assert.equal(r.total_vat, '214.29');
    assert.equal(r.net_of_vat, '1785.71');
});

test('commas and one decimal are accepted', () => {
    assert.equal(calculate('2,240.00', '240', 12).amount_after_discount, '2000.00');
    assert.equal(calculate('1234.5', '', 12).amount_after_discount, '1234.50');
});

test('half up rounding', () => {
    assert.equal(vatCents(14, 12), 2);
});

test('maximum amount', () => {
    const r = calculate('999,999,999.99', '0', 12);
    assert.equal(r.total_vat, '107142857.14');
    assert.equal(r.net_of_vat, '892857142.85');
});

test('net + vat always equals after', () => {
    for (const amount of ['0.05', '0.09', '9.99', '57.33', '1000.01', '123456.78']) {
        const r = calculate(amount, '0', 12);
        assert.equal(r.cents.net + r.cents.vat, r.cents.after, amount);
    }
});

test('invalid input', () => {
    assert.equal(calculate('100.00', '100.01', 12).error, 'discount_more_than_gross');
    assert.equal(calculate('-1', '0', 12).error, 'gross_amount');
    assert.equal(calculate('12abc', '0', 12).error, 'gross_amount');
    assert.equal(calculate('1.234', '0', 12).error, 'gross_amount');
    assert.equal(calculate('100', '-5', 12).error, 'discount');
    assert.equal(calculate('1000000000.00', '0', 12).error, 'gross_amount');
    assert.equal(toCents(''), null);
});

test('display format', () => {
    assert.equal(displayCents(178571), '1,785.71');
    assert.equal(displayCents(0), '0.00');
    assert.equal(displayCents(99999999999), '999,999,999.99');
});
