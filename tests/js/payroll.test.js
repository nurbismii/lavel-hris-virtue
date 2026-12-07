const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const source = fs.readFileSync(path.join(__dirname, '../../public/assets/js/payroll.js'), 'utf8');
const adminSource = fs.readFileSync(path.join(__dirname, '../../public/assets/js/admin-data-actions.js'), 'utf8');

function screen(options = {}) {
    const elements = new Map(), requests = [], dialogs = [], timers = [];
    const fields = (options.fields || []).map(field => ({
        ...field, handlers: {}, addEventListener(event, callback) { this.handlers[event] = callback; }
    }));
    const querySelectorAll = selector => selector === '[data-payroll-rupiah]' ? fields.filter(field => field.rupiah) : [];
    function submittedData() {
        const data = new FormData();
        fields.filter(field => !field.disabled).forEach(field => data.append(field.name, field.value));
        return data;
    }
    const location = { reloads: 0, reload() { this.reloads++; }, assign(url) { this.url = url; } };
    let now = 0;
    function element(id) {
        if (!elements.has(id)) {
            const e = { length: 1, attrs: {}, values: {}, handlers: {}, label: 'Submit', props: {},
                querySelectorAll,
                on(event, fn) { this.handlers[event] = fn; return this; },
                data(key, value) { if (arguments.length === 1) { return this.values[key]; } this.values[key] = value; return this; },
                attr(key) { return this.attrs[key]; }, find(selector) { return element(id + (selector === '[data-form-error]' ? '-error' : '-button')); },
                prop(key, value) { this.props[key] = value; return this; },
                text(value) { if (value === undefined) { return this.label; } this.label = value; return this; }
            };
            e[0] = e; elements.set(id, e);
        }
        return elements.get(id);
    }
    element('#payroll-process').length = options.running ? 1 : 0;
    element('#payroll-process').attrs = { 'data-initial-status': 'queued', 'data-status-url': '/status' };
    function $(value) { if (typeof value === 'function') { value(); return; } return typeof value === 'string' ? element(value) : value; }
    $.ajax = request => requests.push(request);
    vm.runInNewContext(options.admin ? adminSource : source, { jQuery: $, FormData: submittedData, document: { querySelectorAll }, Promise, Date: { now: () => now },
        setTimeout(fn) { timers.push(fn); return timers.length; }, clearTimeout() {},
        window: { location, AppDialog: { alert(title, message) { dialogs.push({ title, message }); return Promise.resolve(); }, confirm() { return Promise.resolve(options.confirm !== false); } } }
    });
    function submit(confirm = false) {
        const form = element('#form'); form.attrs = { action: '/submit', 'data-confirm': confirm ? 'true' : 'false', 'data-confirm-text': confirm ? 'Pulihkan data?' : '' };
        element(options.admin ? '[data-admin-submit]' : '[data-payroll-submit]').handlers.submit.call(form, { preventDefault() {} }); return form;
    }
    return { element, fields, requests, dialogs, timers, location, submit, advance(ms) { now += ms; } };
}

test('payroll displays Rupiah and submits only whole, unformatted amounts', () => {
    const s = screen({ fields: [
        { name: 'profile[upah_bpjs_tk]', value: '4500000', rupiah: true },
        { name: 'components[W]', value: '0', rupiah: true },
        { name: 'components[AC]', value: '', rupiah: true },
        { name: 'manual_overtime', value: '', rupiah: true },
        { name: 'recurring[L]', value: '125000', rupiah: true, disabled: true },
        { name: 'minutes[1]', value: '60' }
    ] });
    const [bpjs, bonus, deduction, overtime] = s.fields;
    assert.match(bpjs.value, /^Rp\s4\.500\.000$/);
    assert.equal(bpjs.inputMode, 'numeric');
    assert.match(bonus.value, /^Rp\s0$/);
    bpjs.handlers.focus();
    assert.equal(bpjs.value, '4500000');
    bpjs.value = 'Rp 4.650.000';
    bpjs.handlers.blur();
    assert.match(bpjs.value, /^Rp\s4\.650\.000$/);
    overtime.value = '12,50';
    overtime.handlers.blur();
    assert.equal(deduction.value, '');

    s.submit();
    const data = s.requests[0].data;
    assert.equal(data.get(bpjs.name), '4650000');
    assert.equal(data.get(bonus.name), '0');
    assert.equal(data.get(deduction.name), '');
    assert.equal(data.get(overtime.name), '12,50');
    assert.equal(data.has('recurring[L]'), false);
    assert.equal(data.get('minutes[1]'), '60');
});

test('payroll prevents double submit and preserves the form after validation failure', () => {
    const s = screen(); const form = s.submit(); s.submit();
    assert.equal(s.requests.length, 1); assert.equal(form.values.busy, true);
    s.requests[0].error({ status: 422, responseJSON: { errors: { file: ['Parameter belum lengkap.'] } } });
    s.requests[0].complete();
    assert.equal(s.dialogs[0].message, 'Parameter belum lengkap.');
    assert.equal(form.values.busy, false); assert.equal(s.element('#form-button').props.disabled, false);
    assert.equal(s.location.reloads, 0);
});

test('recovery and master forms prevent duplicate requests and recover after validation and network failures', () => {
    for (const status of [422, 401, 403, 419, 500, 0]) {
        const s = screen({ admin: true }); const form = s.submit(); s.submit();
        assert.equal(s.requests.length, 1);
        s.requests[0].error({ status, responseJSON: { errors: { name: ['Nama wajib diisi.'] } } });
        s.requests[0].complete();
        assert.equal(form.values.busy, false);
        assert.equal(s.element('#form-button').props.disabled, false);
        assert.equal(s.dialogs.length, 1);
        assert.equal(s.location.reloads, 0);
    }
});

test('cancelling recovery submits nothing and releases its action button', async () => {
    const s = screen({ admin: true, confirm: false }); const form = s.submit(true);
    await Promise.resolve();
    assert.equal(s.requests.length, 0);
    assert.equal(form.values.busy, false);
    assert.equal(s.element('#form-button').props.disabled, false);
});

test('cancelling finalization releases the button without submitting', async () => {
    const s = screen({ confirm: false }); const form = s.submit(true);
    await Promise.resolve();
    assert.equal(s.requests.length, 0); assert.equal(form.values.busy, false);
    assert.equal(s.element('#form-button').props.disabled, false);
});

test('confirmed finalization submits once and redirects only after success feedback', async () => {
    const s = screen(); s.submit(true); s.submit(true); await Promise.resolve();
    assert.equal(s.requests.length, 1);
    s.requests[0].success({ success: true, message: 'Payroll final tersimpan.' });
    assert.equal(s.location.reloads, 0); await Promise.resolve();
    assert.equal(s.location.reloads, 1); assert.equal(s.dialogs[0].message, 'Payroll final tersimpan.');
});

test('session, permission and network failures are visible, with no server internals', () => {
    for (const [status, message] of [[401, 'Sesi login'], [419, 'Sesi login'], [403, 'akses payroll'], [0, 'Koneksi bermasalah'], [500, 'Layanan belum']]) {
        const s = screen(); s.submit();
        s.requests[0].error({ status, responseJSON: { message: 'SQLSTATE private path and bindings' } });
        s.requests[0].complete();
        assert.ok(s.dialogs[0].message.includes(message));
        assert.equal(s.element('#form-button').props.disabled, false);
    }
});

test('polling stops on final status or timeout and refresh can restart it', () => {
    const s = screen({ running: true });
    const state = { running: true, status: 'processing', status_label: 'Diproses', total: 100, success: 50, failed: 0 };
    s.advance(600001); s.requests[0].success({ success: true, data: state }); s.requests[0].complete();
    assert.equal(s.timers.length, 0); assert.match(s.element('#payroll-error').label, /10 menit/);
    s.element('#payroll-refresh').handlers.click();
    assert.equal(s.requests.length, 2);
    s.requests[1].success({ success: true, data: { ...state, running: false, status: 'validation_failed' } });
    s.requests[1].complete();
    assert.equal(s.location.reloads, 1); assert.equal(s.timers.length, 0);
});
