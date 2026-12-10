'use strict';

const role = document.body.dataset.dashboard;
const managesStore = ['owner', 'manager'].includes(role);
const canSeeOrders = managesStore || role === 'branch-manager';
const staffRoles = { branch_manager: 'مدير الفرع', branch_accountant: 'المحاسب', store_staff: 'الكاشير' };
const content = document.querySelector('#workspace-content');
const notice = document.querySelector('#notice');
const storeSelect = document.querySelector('#store');
const branchSelect = document.querySelector('#branch');
const navigation = [...document.querySelectorAll('[data-section]')];
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const state = { stores: [], store: null, branch: null, section: 'overview', page: 1 };
let viewRequest = 0;
let submitting = false;

const statuses = {
    pending: 'بانتظار الدفع', paid: 'مدفوع', failed: 'متعثر', cancelled: 'ملغى', completed: 'مكتمل',
    awaiting_payment: 'بانتظار الدفع', awaiting_verification: 'بانتظار التحقق',
    awaiting_review: 'بحاجة لمراجعة', underpaid: 'المبلغ ناقص', shipped: 'تم الشحن',
};

const shipmentLabels = {
    unstarted: 'بانتظار التجهيز', ready: 'جاهز للشحن', shipped: 'تم الشحن',
    out_for_delivery: 'خارج للتسليم', delivered: 'تم التسليم', cancelled: 'ملغى',
};
const shipmentSteps = {
    unstarted: ['ready'], ready: ['ready', 'shipped'],
    shipped: ['shipped', 'out_for_delivery', 'delivered'], out_for_delivery: ['out_for_delivery', 'delivered'],
};
const returnLabels = {
    requested: 'طلب جديد', approved: 'مقبول', rejected: 'مرفوض', received: 'تم الاستلام', refunded: 'تم الاسترداد',
};

const lists = {
    payments: { path: '/payments', title: 'سجل الدفعات', columns: [
        ['الدفعة', row => row.id], ['الطلب', row => row.sale_order_id], ['طريقة الدفع', methodName],
        ['المبلغ', row => money(row.amount, row.currency_code)],
        ['الحالة', row => badge(row.verification_status ?? row.status)],
        ['تفاصيل', row => button('فتح الدفعة', () => openRecord('/payments/' + row.id, paymentDetails))],
    ] },
    invoices: { path: '/Admininvoices', title: 'الفواتير', columns: [
        ['رقم الفاتورة', row => row.invoice_number], ['الطلب', row => row.sale_order_id], ['تاريخ الإصدار', row => timestamp(row.issued_at)],
        ['تفاصيل', row => button('فتح الفاتورة', () => openRecord('/Admininvoices/' + row.id, invoiceDetails))],
    ] },
    orders: { path: '/saleOrder', title: 'الطلبات', columns: [
        ['الطلب', row => row.id], ['الزبون', row => fullName(row.user)], ['المبلغ', row => money(row.total_local ?? row.total, row.currency_code)],
        ['الدفع', row => badge(row.status)],
        ['الشحن', row => shipmentLabels[row.shipment?.status ?? row.status] ?? shipmentLabels.unstarted],
        ['تفاصيل', row => button('إدارة الطلب', () => openRecord('/saleOrder/' + row.id, orderDetails))],
    ] },
    inventory: { path: '/Admininventory', title: 'المخزون', columns: [
        ['الصنف', row => row.productvariant?.product?.name], ['رمز الصنف', row => row.productvariant?.sku],
        ['الكمية', row => row.quantity],
        ['تعديل', row => button('تعديل الكمية', () => inventoryEditor(row))],
    ] },
};

function element(tag, text = null, className = '') {
    const node = document.createElement(tag);
    node.className = className;
    if (text != null) node.textContent = text;
    return node;
}

function button(text, handler) {
    const control = element('button', text, 'secondary');
    control.type = 'button';
    control.addEventListener('click', handler);
    return control;
}

function fullName(user) {
    return user ? [user.f_name, user.l_name].filter(Boolean).join(' ') : '—';
}

function money(value, currency) {
    if (value == null) return '—';
    const amount = element('bdi', [value, currency].filter(Boolean).join(' '));
    amount.dir = 'ltr';
    return amount;
}

function timestamp(value) {
    if (!value) return '—';
    const time = element('time', value.replace('T', ' ').slice(0, 16));
    time.dir = 'ltr';
    time.dateTime = value;
    return time;
}

function methodName(payment) {
    if (payment.payment_method?.code === 'sham_cash' || payment.transfer_reference) return 'شام كاش';
    if (isCash(payment)) return 'كاش مباشر';
    return payment.payment_method?.name ?? '—';
}

function isCash(payment) {
    const method = payment.payment_method;
    return method?.code === 'cash' || (!method?.code && method?.name?.toLowerCase() === 'cash');
}

function badge(status) {
    const label = element('span', statuses[status] ?? status ?? '—', 'status');
    if (['pending', 'awaiting_payment', 'awaiting_verification', 'awaiting_review'].includes(status)) label.dataset.tone = 'pending';
    if (['failed', 'cancelled', 'underpaid'].includes(status)) label.dataset.tone = 'error';
    return label;
}

function notify(message = '', isError = false) {
    notice.textContent = message;
    notice.classList.toggle('error', isError);
    notice.hidden = !message;
}

async function api(path, { method = 'GET', body, scoped = true } = {}) {
    const headers = {
        Accept: 'application/json', 'X-Locale': 'ar',
        'X-Panel-Session': '1', 'X-CSRF-TOKEN': csrf,
    };
    if (scoped && state.store) headers['X-Store'] = state.store.slug;
    if (scoped && state.branch) headers['X-Branch'] = state.branch.slug;
    if (body && !(body instanceof FormData)) headers['Content-Type'] = 'application/json';

    const response = await fetch('/api' + path, {
        method, headers, credentials: 'same-origin',
        body: body instanceof FormData ? body : body === undefined ? undefined : JSON.stringify(body),
    });
    if (response.status === 401 || response.status === 419) {
        window.location.assign(document.body.dataset.loginUrl);
        throw new Error('انتهت الجلسة. سجّل الدخول مرة ثانية.');
    }
    if (response.status === 204) return null;
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) {
        const fieldErrors = Object.values(payload.errors ?? {}).flat();
        throw new Error(fieldErrors[0] ?? payload.message ?? 'تعذّر إتمام العملية.');
    }
    return payload;
}

function setOptions(select, rows, selected) {
    select.replaceChildren(...rows.map(row => new Option(row.name, row.id, false, row.id === selected?.id)));
    select.disabled = rows.length < 2;
}

function chooseStore(storeId, branchId) {
    state.store = state.stores.find(store => store.id === Number(storeId)) ?? state.stores[0] ?? null;
    const branches = state.store?.branches ?? [];
    state.branch = branches.find(branch => branch.id === Number(branchId))
        ?? branches.find(branch => branch.slug === 'main') ?? branches[0] ?? null;
    setOptions(storeSelect, state.stores, state.store);
    setOptions(branchSelect, branches, state.branch);
}

async function loadStores(storeId = state.store?.id, branchId = state.branch?.id) {
    state.stores = await api('/admin/stores', { scoped: false });
    chooseStore(storeId, branchId);
}

function cell(parent, tag, value, label) {
    const node = element(tag);
    if (label) node.dataset.label = label;
    node.append(value instanceof Node ? value : String(value ?? '—'));
    parent.append(node);
}

function table(columns, rows) {
    if (!rows.length) return element('p', 'ما في سجلات حالياً.', 'empty');
    const frame = element('div', null, 'table-frame');
    const grid = element('table');
    grid.setAttribute('role', 'table');
    const headers = grid.createTHead().insertRow();
    for (const [name] of columns) cell(headers, 'th', name);
    const body = grid.createTBody();
    for (const row of rows) {
        const line = body.insertRow();
        for (const [label, display] of columns) cell(line, 'td', display(row), label);
    }
    frame.append(grid);
    return frame;
}

function pagination(payload) {
    const meta = payload.meta ?? payload;
    const pager = element('div', null, 'pager');
    if (meta.last_page <= 1 || !meta.last_page) return pager;
    const previous = button('السابق', () => navigate(state.section, state.page - 1));
    const next = button('التالي', () => navigate(state.section, state.page + 1));
    previous.disabled = meta.current_page <= 1;
    next.disabled = meta.current_page >= meta.last_page;
    pager.append(previous, element('span', meta.current_page + ' / ' + meta.last_page), next);
    return pager;
}

function renderList(spec, payload) {
    content.replaceChildren(element('h2', spec.title), table(spec.columns, payload.data ?? []), pagination(payload));
}

function metric(count, label, section) {
    const tile = button('', () => navigate(section));
    tile.className = 'metric';
    tile.append(element('strong', count), element('span', label));
    return tile;
}

async function overview(version) {
    const reports = [
        ['payments', 'الدفعات'], ['invoices', 'الفواتير'],
    ];
    if (canSeeOrders) reports.unshift(['orders', 'الطلبات']);
    const results = await Promise.all(reports.map(([key]) => api(lists[key].path)));
    if (version !== viewRequest) return;

    const cards = element('div', null, 'overview-grid');
    if (role === 'owner') cards.append(metric(state.stores.length, 'المتاجر', 'stores'));
    for (const [index, [key, label]] of reports.entries()) {
        const result = results[index];
        cards.append(metric(result.meta?.total ?? result.total ?? result.data?.length ?? 0, label, key));
    }
    const recentPayments = results[reports.findIndex(([key]) => key === 'payments')];
    content.replaceChildren(element('h2', 'نظرة عامة'), cards,
        element('h2', 'أحدث الدفعات'), table(lists.payments.columns, recentPayments.data?.slice(0, 5) ?? []));
}

function appendTemplate(id) {
    const template = document.getElementById(id);
    if (template) content.append(template.content.cloneNode(true));
}

async function renderStores(version) {
    const currencies = state.store ? await api('/Admincurrencies') : { data: [] };
    if (version !== viewRequest) return;
    content.replaceChildren(element('h2', role === 'owner' ? 'المتاجر والفروع' : 'إعدادات المتجر'));
    appendTemplate('store-actions');
    content.querySelectorAll('[data-requires-store]').forEach(form => { form.hidden = !state.store; });
    content.querySelectorAll('[data-requires-branch]').forEach(form => { form.hidden = !state.branch; });
    content.querySelector('[data-action="updateStore"] input').value = state.store?.name ?? '';
    content.querySelector('[data-action="updateBranch"] input').value = state.branch?.name ?? '';
    const syp = currencies.data?.find(currency => currency.code === 'SYP');
    if (syp) {
        const form = content.querySelector('[data-action="updateRate"]');
        form.dataset.currencyId = syp.id;
        form.elements.rate.value = syp.rate;
        form.hidden = false;
    }
    if (state.store) {
        content.append(element('h3', 'فروع ' + state.store.name),
            table([['الفرع', row => row.name], ['الرمز', row => row.slug]], state.store.branches));
    }
}

async function renderTeam(version) {
    const [team, accounts] = await Promise.all([
        state.store ? api('/admin/stores/' + state.store.id + '/staff') : { staff: [] },
        role === 'owner' ? api('/userAdmin') : null,
    ]);
    if (version !== viewRequest) return;
    content.replaceChildren(element('h2', 'الفريق'));
    if (state.store) content.append(element('p', 'مدير المتجر · ' + fullName(state.store.manager), 'feedback'));
    appendTemplate('team-actions');
    content.querySelectorAll('[data-requires-store]').forEach(form => { form.hidden = !state.store; });
    content.querySelectorAll('[data-requires-branch]').forEach(form => { form.hidden = !state.branch; });
    content.append(element('h3', 'موظفو الفروع'),
        table([
            ['رقم الحساب', row => row.id], ['الاسم', fullName], ['البريد', row => row.email],
            ['الدور', row => staffRoles[row.role]],
            ['الفرع', row => state.store?.branches.find(branch => branch.id === row.branch_id)?.name],
        ], team.staff));
    if (accounts) {
        content.append(element('h3', 'أحدث الحسابات'),
            table([['رقم الحساب', row => row.id], ['الاسم', row => row['full name']], ['البريد', row => row.email]], accounts.data ?? []));
    }
}

async function navigate(section, page = 1, keepNotice = false) {
    const selected = navigation.find(item => item.dataset.section === section);
    if (!selected) return;
    if (!keepNotice) notify();
    state.section = section;
    state.page = page;
    const version = ++viewRequest;
    navigation.forEach(item => item.removeAttribute('aria-current'));
    selected.setAttribute('aria-current', 'page');
    content.replaceChildren(element('p', 'عم يتحمّل المحتوى…', 'empty'));

    try {
        if (section === 'stores') await renderStores(version);
        else if (section === 'team') await renderTeam(version);
        else if (section === 'overview') await overview(version);
        else {
            const spec = lists[section];
            const result = await api(spec.path + '?page=' + page);
            if (version === viewRequest) renderList(spec, result);
        }
    } catch (error) {
        if (version === viewRequest) {
            notify(error.message, true);
            content.replaceChildren(button('إعادة المحاولة', () => navigate(section, page)));
        }
    }
}

function dialog(title, details) {
    const panel = element('dialog');
    const heading = element('div', null, 'dialog-header');
    const label = element('h2', title);
    label.id = 'record-heading';
    panel.setAttribute('aria-labelledby', label.id);
    heading.append(label, button('إغلاق', () => panel.close()));
    const list = element('dl', null, 'details');
    for (const [key, value] of details) {
        const item = element('dd');
        item.append(value instanceof Node ? value : String(value ?? '—'));
        list.append(element('dt', key), item);
    }
    panel.append(heading, list);
    panel.addEventListener('close', () => panel.remove());
    content.append(panel);
    panel.showModal();
    return panel;
}

async function openRecord(path, show) {
    const version = viewRequest;
    try {
        const record = await api(path);
        if (version === viewRequest && !content.querySelector('dialog')) show(record);
    } catch (error) {
        if (version === viewRequest) notify(error.message, true);
    }
}

function field(name, label, options = {}) {
    const container = element('label', label);
    const input = element('input');
    Object.assign(input, { name, dir: 'ltr', required: true }, options);
    container.append(input);
    return container;
}

function paymentDetails(payment) {
    const sham = payment.payment_method?.code === 'sham_cash' || Boolean(payment.transfer_reference);
    const details = [
        ['رقم الطلب', payment.sale_order_id], ['طريقة الدفع', methodName(payment)],
        ['المبلغ المطلوب', money(payment.required_amount ?? payment.amount, payment.required_currency ?? payment.currency_code)],
        ['الحالة', badge(payment.verification_status ?? payment.status)],
    ];
    if (sham) details.push(['رقم الحوالة', payment.transfer_reference]);
    if (payment.review) {
        details.push(['نتيجة المراجعة', payment.review.message],
            ['المبلغ المستلم', money(payment.review.received_amount, payment.review.received_currency)]);
    }
    if (payment.collected_by) details.push(['حساب اللي أكّد التحصيل', payment.collected_by]);
    const panel = dialog('الدفعة #' + payment.id, details);
    const eligible = ['pending', 'failed'].includes(payment.status);
    if ((!managesStore && role !== 'cashier') || !eligible || !(isCash(payment) || (sham && payment.transfer_reference))) return;

    const form = element('form', null, 'fields');
    form.dataset.action = 'confirmPayment';
    form.dataset.paymentId = payment.id;
    if (sham) form.append(field('transfer_reference', 'رقم الحوالة بعد مطابقته بحساب شام كاش'));
    form.append(field('amount', 'المبلغ اللي وصل فعليًا', { inputMode: 'decimal', pattern: '\\d{1,12}(?:[.]\\d{1,4})?' }),
        field('currency_code', 'عملة المبلغ المستلم', { maxLength: 3, pattern: '[A-Za-z]{3}', placeholder: 'USD' }),
        element('button', 'تأكيد الدفع وإصدار الفاتورة', 'primary'));
    panel.append(form);
}

function invoiceDetails(invoice) {
    const bdi = element('bdi', invoice.invoice_number);
    const order = invoice.sale_order;
    dialog('الفاتورة', [
        ['رقم الفاتورة', bdi], ['رقم الطلب', invoice.sale_order_id], ['تاريخ الإصدار', timestamp(invoice.issued_at)],
        ['إجمالي الطلب', money(order?.total_local ?? order?.total, order?.currency_code)],
    ]);
}

function inventoryEditor(row) {
    const panel = dialog('تعديل كمية المخزون', [['الصنف', row.productvariant?.sku]]);
    const form = element('form', null, 'fields');
    form.dataset.action = 'updateInventory';
    form.dataset.inventoryId = row.id;
    form.append(field('quantity', 'الكمية', { type: 'number', min: 0, step: 1, value: row.quantity }),
        element('button', 'حفظ الكمية', 'primary'));
    panel.append(form);
}

function selection(name, label, options) {
    const container = element('label', label);
    const select = element('select');
    select.name = name;
    for (const [value, text] of options) select.append(new Option(text, value));
    container.append(select);
    return container;
}

function orderForm(action, orderId) {
    const form = element('form', null, 'fields panel');
    form.dataset.action = action;
    form.dataset.orderId = orderId;
    return form;
}

function orderDetails(order) {
    const shipment = order.shipment;
    const stage = order.shipment_status;
    const panel = dialog('الطلب #' + order.id, [
        ['الدفع', badge(order.status)],
        ['الشحن', shipmentLabels[stage]],
        ['شركة الشحن', shipment?.carrier],
        ['رقم التتبّع', shipment?.tracking_number],
        ['التسليم المتوقع', shipment?.estimated_delivery_date],
        ['تم التسليم في', timestamp(shipment?.delivered_at)],
    ]);
    panel.classList.add('order-dialog');

    if (order.can_ship && shipmentSteps[stage]) {
        const form = orderForm('updateShipment', order.id);
        form.append(element('h3', 'تحديث الشحنة'),
            selection('status', 'مرحلة الشحن', shipmentSteps[stage].map(value => [value, shipmentLabels[value]])),
            field('carrier', 'شركة الشحن', { dir: 'auto', required: false, maxLength: 100, value: shipment?.carrier ?? '' }),
            field('tracking_number', 'رقم التتبّع', { dir: 'auto', required: false, maxLength: 100, value: shipment?.tracking_number ?? '' }),
            field('estimated_delivery_date', 'التسليم المتوقع', { type: 'date', required: false, value: shipment?.estimated_delivery_date ?? '' }),
            element('button', 'حفظ الشحنة', 'primary'));
        panel.append(form);
    }

    for (const record of order.returns ?? []) {
        const item = order.sale_order_items?.find(row => row.id === record.sale_order_item_id);
        const form = managesStore ? orderForm('updateReturn', order.id) : element('section', null, 'panel');
        form.append(element('h3', 'مرتجع #' + record.id + ' · ' + returnLabels[record.status]),
            element('p', (item?.product_name ?? item?.sku ?? 'قطعة') + ' × ' + record.quantity),
            element('p', record.reason));
        if (record.review_note) form.append(element('p', record.review_note, 'muted'));
        if (record.refund_amount != null) form.append(money(record.refund_amount, record.currency_code));
        if (record.refund_reference) form.append(element('p', 'مرجع الاسترداد ' + record.refund_reference));
        if (!managesStore) {
            panel.append(form);
            continue;
        }
        form.dataset.returnId = record.id;
        if (['requested', 'approved'].includes(record.status)) {
            const approved = record.status === 'approved';
            form.append(selection('status', 'الإجراء', [[approved ? 'received' : 'approved', approved ? 'تسجيل الاستلام' : 'قبول الطلب'], ['rejected', 'رفض المرتجع']]),
                field('review_note', 'ملاحظة المراجعة (مطلوبة عند الرفض)', { dir: 'auto', required: false, maxLength: 500 }));
            if (approved) {
                const restock = selection('restock', 'حالة القطعة', [['', 'اختَر'], ['1', 'صالحة للبيع وترجع للمخزون'], ['0', 'استلام فقط']]);
                const update = () => {
                    restock.hidden = form.elements.status.value !== 'received';
                    form.elements.restock.required = !restock.hidden;
                };
                form.append(restock);
                form.elements.status.addEventListener('change', update);
                update();
            }
            form.append(element('button', 'حفظ المراجعة', 'primary'));
        }
        if (record.status === 'received' && Number(record.refund_amount) > 0) {
            const action = element('input');
            Object.assign(action, { type: 'hidden', name: 'status', value: 'refunded' });
            form.append(action, element('p', 'سجّل المبلغ بعد إرجاعه فعليًا للزبون.', 'muted'),
                field('amount', 'المبلغ المسترد فعليًا', { inputMode: 'decimal', pattern: '\\d{1,12}(?:[.]\\d{1,4})?' }),
                field('currency_code', 'عملة الاسترداد', { maxLength: 3, pattern: '[A-Za-z]{3}', placeholder: record.currency_code }),
                field('refund_reference', 'مرجع الاسترداد', { maxLength: 100 }),
                element('button', 'تسجيل الاسترداد', 'primary'));
        }
        panel.append(form);
    }

    if (managesStore && order.can_cancel) {
        const confirm = element('details', null, 'panel');
        confirm.append(element('summary', 'إلغاء الطلب'));
        const form = orderForm('cancelOrder', order.id);
        form.append(element('p', 'بيتوقف تجهيز الطلب وبترجع الكمية المحجوزة للمخزون.'),
            element('button', 'تأكيد الإلغاء', 'secondary'));
        confirm.append(form);
        panel.append(confirm);
    }
}

const actions = {
    createStore: ['POST', () => '/admin/stores'],
    updateStore: ['PUT', () => '/admin/stores/' + state.store.id],
    createBranch: ['POST', () => '/admin/stores/' + state.store.id + '/branches'],
    updateBranch: ['PUT', () => '/admin/stores/' + state.store.id + '/branches/' + state.branch.id],
    createAccount: ['POST', () => '/userAdmin'],
    assignManager: ['PUT', () => '/admin/stores/' + state.store.id + '/manager'],
    createStaff: ['POST', () => '/admin/stores/' + state.store.id + '/staff'],
    assignStaff: ['PUT', (_, values) => '/admin/stores/' + state.store.id + '/staff/' + values.user_id],
    uploadQr: ['POST', () => '/admin/payment-methods/sham-cash/qr'],
    updateRate: ['PUT', form => '/Admincurrencies/' + form.dataset.currencyId],
    updateInventory: ['PUT', form => '/Admininventory/' + form.dataset.inventoryId],
    confirmPayment: ['PATCH', form => '/payments/' + form.dataset.paymentId + '/confirm'],
    updateShipment: ['PATCH', form => '/saleOrder/' + form.dataset.orderId + '/shipment'],
    updateReturn: ['PATCH', form => '/saleOrder/' + form.dataset.orderId + '/returns/' + form.dataset.returnId],
    cancelOrder: ['PATCH', form => '/saleOrder/' + form.dataset.orderId + '/cancel'],
};

content.addEventListener('submit', async event => {
    const form = event.target;
    const action = form.dataset.action;
    if (!actions[action]) return;
    event.preventDefault();

    if (submitting) return;
    submitting = true;
    const controls = [...content.querySelectorAll('form button:not(:disabled)'), ...navigation];
    controls.forEach(control => { control.disabled = true; });
    if (storeSelect) storeSelect.disabled = branchSelect.disabled = true;
    form.querySelector('.error')?.remove();
    const version = viewRequest;
    const formData = new FormData(form);
    const values = Object.fromEntries(formData);
    if (['createStaff', 'assignStaff'].includes(action)) values.branch_id = state.branch.id;
    if (values.currency_code) values.currency_code = values.currency_code.toUpperCase();
    const [method, path] = actions[action];

    try {
        const result = await api(path(form, values), {
            method, body: action === 'uploadQr' ? formData : values,
        });
        if (version !== viewRequest) return;
        if (['createStore', 'updateStore', 'createBranch', 'updateBranch', 'assignManager'].includes(action)) {
            await loadStores(action === 'createStore' ? result.id : state.store?.id,
                action === 'createBranch' ? result.id : state.branch?.id);
            notifications.reset();
        }
        if (version !== viewRequest) return;
        if (action === 'confirmPayment') notify('تم تأكيد الدفع. الفاتورة ' + result.invoice.invoice_number);
        else if (action === 'createAccount') notify('انعمل الحساب. رقم الحساب ' + result.id);
        else notify('تم الحفظ.');
        await navigate(state.section, state.page, true);
        if (form.dataset.orderId) await openRecord('/saleOrder/' + form.dataset.orderId, orderDetails);
    } catch (error) {
        if (version === viewRequest) {
            if (form.closest('dialog')) {
                const message = element('p', error.message, 'feedback error');
                message.setAttribute('role', 'alert');
                form.append(message);
            } else notify(error.message, true);
        }
    } finally {
        submitting = false;
        controls.forEach(control => { control.disabled = false; });
        if (storeSelect) {
            storeSelect.disabled = state.stores.length < 2;
            branchSelect.disabled = (state.store?.branches.length ?? 0) < 2;
        }
    }
});

const notifications = mountOrderNotifications({
    request: api,
    openOrder: notification => {
        if (notification.payment_id && (!canSeeOrders || notification.type === 'transfer_to_review')) {
            return openRecord('/payments/' + notification.payment_id, paymentDetails);
        }
        return openRecord('/saleOrder/' + notification.order_id, orderDetails);
    },
});

for (const item of navigation) item.addEventListener('click', () => navigate(item.dataset.section));
if (storeSelect) {
    storeSelect.addEventListener('change', () => {
        chooseStore(storeSelect.value);
        notifications.reset();
        navigate(state.section);
    });
    branchSelect.addEventListener('change', () => {
        chooseStore(storeSelect.value, branchSelect.value);
        notifications.reset();
        navigate(state.section);
    });
}

async function start() {
    navigation.forEach(item => { item.disabled = true; });
    try {
        if (storeSelect) await loadStores();
        await navigate(state.section);
        notifications.start();
    } catch (error) {
        notify(error.message, true);
        content.replaceChildren(button('إعادة المحاولة', start));
    } finally {
        navigation.forEach(item => { item.disabled = false; });
    }
}

start();
