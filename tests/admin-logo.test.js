const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const callbacks = {};
const input = { value: '0' };
const preview = { hidden: true, removeAttribute(name) { delete this[name]; } };
const remove = { hidden: true, addEventListener(name, fn) { callbacks.remove = fn; } };
const choose = { addEventListener(name, fn) { callbacks.choose = fn; } };
const field = {
    querySelector(selector) { return ({ input, img: preview, '[data-dpsmm-remove-logo]': remove, '[data-dpsmm-select-logo]': choose })[selector]; },
    getAttribute() { return 'https://example.com/automatic-logo.png'; }
};
let selected = { id: 10, url: 'https://example.com/full.png', sizes: { medium: { url: 'https://example.com/medium.png' } } };
let frameCount = 0;
const wp = { media(options) {
    frameCount++;
    assert.equal(options.library.type, 'image');
    assert.equal(options.multiple, false);
    return {
        on(name, callback) { callbacks.select = callback; },
        state() { return { get() { return { first() { return { toJSON() { return selected; } }; } }; } }; },
        open() {}
    };
} };
const plugin = fs.existsSync(path.join(__dirname, '../dps-maintenance-mode.php')) ? '..' : '../dps-maintenance-mode';
vm.runInNewContext(fs.readFileSync(path.join(__dirname, plugin, 'assets/admin-logo.js'), 'utf8'), {
    document: { addEventListener(name, callback) { callback(); }, querySelector() { return field; } },
    window: { wp }, wp, dpsmmLogo: { title: 'Choose logo', button: 'Use logo' }
});
callbacks.choose();
callbacks.select();
assert.equal(input.value, 10);
assert.equal(preview.src, selected.sizes.medium.url);
assert.equal(preview.hidden, false);
assert.equal(remove.hidden, false);
callbacks.choose();
assert.equal(frameCount, 1);
selected = { id: 20, url: 'https://example.com/without-thumbnail.png' };
callbacks.select();
assert.equal(preview.src, selected.url);
callbacks.remove();
assert.equal(input.value, '0');
assert.equal(remove.hidden, true);
assert.equal(preview.src, 'https://example.com/automatic-logo.png');
field.getAttribute = () => '';
callbacks.remove();
assert.equal(preview.hidden, true);
assert.equal(preview.src, undefined);
console.log('Logo picker selection, reuse, fallback and removal checks passed.');
