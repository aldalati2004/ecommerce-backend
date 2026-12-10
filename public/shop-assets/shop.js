'use strict';

const $ = selector => document.querySelector(selector);
const content = $('#content');
const isCustomer = document.body.dataset.customer === '1';
const loginUrl = document.body.dataset.loginUrl;
const navigation = [...document.querySelectorAll('[data-section]')];
const controls = [$('#store'), $('#branch'), $('#currency')];
const titles = { catalog: 'المنتجات', cart: 'السلة', orders: 'طلباتي', order: 'تفاصيل الطلب' };
const statuses = {
    pending: 'بانتظار الدفع', awaiting_payment: 'بانتظار الدفع', awaiting_verification: 'بانتظار التحقق',
    underpaid: 'المبلغ المستلم أقل من المطلوب', awaiting_review: 'قيد المراجعة',
    paid: 'مدفوع', cancelled: 'ملغى', shipped: 'تم الشحن', completed: 'مكتمل', failed: 'الدفع تعثّر',
};
const shipmentLabels = {
    unstarted: 'بانتظار التجهيز', ready: 'جاهز للشحن', shipped: 'تم الشحن',
    out_for_delivery: 'خارج للتسليم', delivered: 'تم التسليم', cancelled: 'ملغى',
};
const returnLabels = {
    requested: 'بانتظار المراجعة', approved: 'تم قبول المرتجع', rejected: 'تم الرفض',
    received: 'تم استلام القطعة', refunded: 'تم الاسترداد',
};
const state = { stores: [], branches: [], currencies: [], store: null, branch: null, currency: null, view: 'catalog', search: '', page: 1 };
let version = 0;
let busy = false;
let poll;
let qrObjectUrl;

function el(tag, value = null, css = '') {
    const node = document.createElement(tag);
    if (value !== null) node.append(value instanceof Node ? value : String(value));
    if (css) node.className = css;
    return node;
}

function button(label, handler, css = 'secondary') {
    const node = el('button', label, css);
    node.type = 'button';
    node.addEventListener('click', handler);
    return node;
}

function link(label, href, css = 'primary') {
    const node = el('a', label, css);
    node.href = href;
    return node;
}

function input(name, label, props = {}) {
    const node = el('input');
    Object.assign(node, { name, required: true }, props);
    const field = el('label', label);
    field.append(node);
    return field;
}

function notify(message = '', error = false) {
    const notice = $('#notice');
    notice.textContent = message;
    notice.classList.toggle('error', error);
    notice.hidden = !message;
}

function money(amount, currency) {
    const node = el('bdi', amount == null ? '—' : [amount, currency].filter(Boolean).join(' '), 'price');
    node.dir = 'ltr';
    return node;
}

function badge(status) {
    const item = el('span', statuses[status] ?? status ?? '—', 'status');
    if (status === 'paid') item.dataset.paid = '';
    return item;
}

async function api(path, { method = 'GET', body, scoped = true, blob = false } = {}) {
    const headers = { Accept: blob ? 'image/*' : 'application/json', 'X-Locale': 'ar' };
    if (isCustomer) {
        headers['X-Panel-Session'] = '1';
        headers['X-CSRF-TOKEN'] = $('meta[name="csrf-token"]').content;
    }
    if (scoped) {
        if (state.store) headers['X-Store'] = state.store.slug;
        if (state.branch) headers['X-Branch'] = state.branch.slug;
        if (state.currency) headers['X-Currency'] = state.currency;
    }
    if (body) headers['Content-Type'] = 'application/json';
    const response = await fetch('/api' + path, {
        method, headers, credentials: 'same-origin',
        body: body ? JSON.stringify(body) : undefined,
    });
    if (response.status === 401 || response.status === 419) {
        window.location.assign(loginUrl);
        throw new Error('انتهت الجلسة. سجّل الدخول مرة ثانية.');
    }
    if (response.ok && blob) return response.blob();
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) {
        const field = Object.keys(payload.errors ?? {})[0];
        const error = new Error(payload.errors?.[field]?.[0] ?? payload.message ?? 'تعذّر إتمام الطلب.');
        error.field = field;
        throw error;
    }
    return payload;
}

function setChoices(select, rows, key, label, value) {
    select.replaceChildren(...rows.map(row => new Option(label(row), row[key], false, row[key] === value)));
    select.disabled = rows.length < 2;
}

async function selectStore(id, branchId = null, currency = null) {
    state.store = state.stores.find(row => row.id === Number(id)) ?? state.stores[0];
    state.branch = null;
    state.currency = null;
    [state.branches, state.currencies] = await Promise.all([
        api('/stores/' + state.store.id + '/branches', { scoped: false }),
        api('/currencies').then(result => result.data),
    ]);
    state.branch = state.branches.find(row => row.id === Number(branchId))
        ?? state.branches.find(row => row.slug === 'main') ?? state.branches[0];
    state.currency = state.currencies.find(row => row.code === currency)?.code
        ?? state.currencies.find(row => row.is_base)?.code ?? state.currencies[0]?.code;
    setChoices(controls[0], state.stores, 'id', row => row.name, state.store.id);
    setChoices(controls[1], state.branches, 'id', row => row.name, state.branch?.id);
    setChoices(controls[2], state.currencies, 'code', row => row.label, state.currency);
    $('#store-name').textContent = state.store.name;
}

function stopOrderUpdates() {
    clearTimeout(poll);
    if (qrObjectUrl) {
        URL.revokeObjectURL(qrObjectUrl);
        qrObjectUrl = null;
    }
}

async function mutate(action, control) {
    if (busy) return;
    busy = true;
    clearTimeout(poll);
    const formControls = content.querySelectorAll('button, input, select');
    const occupied = [...new Set([...navigation, ...controls, ...formControls, control])].filter(node => node && !node.disabled);
    occupied.forEach(node => { node.disabled = true; });
    notify();

    try {
        await action();
    } catch (error) {
        notify(error.message, true);
    } finally {
        busy = false;
        occupied.forEach(node => { node.disabled = false; });
        controls[0].disabled = state.stores.length < 2;
        controls[1].disabled = state.branches.length < 2;
        controls[2].disabled = state.currencies.length < 2;
    }
}

async function render(view = 'catalog', { id, page = 1, preserveNotice = false } = {}) {
    stopOrderUpdates();
    if (!preserveNotice) notify();
    state.view = view;
    state.page = page;
    const requestVersion = ++version;
    $('#view-title').textContent = titles[view];
    navigation.forEach(node => {
        if (node.dataset.section === view || (view === 'order' && node.dataset.section === 'orders')) node.setAttribute('aria-current', 'page');
        else node.removeAttribute('aria-current');
    });
    content.replaceChildren(el('p', 'عم نحمّل البيانات…', 'empty'));
    try {
        if (view === 'catalog') await catalog(requestVersion);
        if (view === 'cart') await cart(requestVersion);
        if (view === 'orders') await orders(requestVersion);
        if (view === 'order') await orderDetail(id, requestVersion);
    } catch (error) {
        if (version !== requestVersion) return;
        notify(error.message, true);
        content.replaceChildren(button('إعادة المحاولة', () => render(view, { id, page })));
    }
}

async function catalog(requestVersion) {
    const query = new URLSearchParams({ page: state.page });
    if (state.search) query.set('filter[search]', state.search);
    const response = await api('/publicproductVariants?' + query);
    if (version !== requestVersion) return;

    const search = el('form', null, 'search inline');
    const term = el('input');
    Object.assign(term, { name: 'search', type: 'search', placeholder: 'ابحث باسم المنتج أو رمزه', value: state.search });
    term.setAttribute('aria-label', 'البحث بالمنتجات');
    search.append(term, el('button', 'بحث', 'secondary'));
    search.addEventListener('submit', event => {
        event.preventDefault();
        if (busy) return;
        state.search = term.value.trim();
        render('catalog');
    });
    content.replaceChildren(search);
    if (!response.data.length) {
        content.append(el('p', 'ما في منتجات مطابقة بهالفرع.', 'empty'));
        return;
    }
    const grid = el('div', null, 'grid');
    for (const variant of response.data) {
        const card = el('article', null, 'card');
        const product = variant.product;
        if (product.image_url) {
            const photo = el('img', null, 'product-photo');
            Object.assign(photo, { src: product.image_url, alt: product.name, loading: 'lazy' });
            photo.addEventListener('error', () => photo.remove(), { once: true });
            card.append(photo);
        }
        card.append(el('h2', product.name), el('small', variant.sku, 'muted'));
        if (product.description) card.append(el('p', product.description));
        const purchase = el('div', null, 'purchase');
        purchase.append(money(variant.price_money?.local?.formatted ?? variant.price));
        if (!variant.in_stock) purchase.append(el('span', 'نفد المخزون', 'status'));
        else if (!isCustomer) purchase.append(link('دخول للشراء', loginUrl));
        else {
            const add = button('أضف للسلة', () => mutate(async () => {
                await api('/Cartuser', { method: 'POST', body: { product_variant_id: variant.id, quantity: 1 } });
                notify('انضاف المنتج للسلة.');
            }, add), 'primary');
            purchase.append(add);
        }
        card.append(purchase);
        grid.append(card);
    }
    content.append(grid);
    if (response.meta.last_page > 1) {
        const pager = el('div', null, 'pager');
        const previous = button('السابق', () => { if (!busy) render('catalog', { page: state.page - 1 }); });
        const next = button('التالي', () => { if (!busy) render('catalog', { page: state.page + 1 }); });
        previous.disabled = state.page === 1;
        next.disabled = state.page >= response.meta.last_page;
        pager.append(previous, el('span', state.page + ' / ' + response.meta.last_page), next);
        content.append(pager);
    }
}

function fields(element, handler) {
    element.addEventListener('submit', event => {
        event.preventDefault();
        const values = Object.fromEntries(new FormData(element));
        mutate(() => handler(values), event.submitter);
    });
}

function selectField(name, label, rows, renderLabel) {
    const select = el('select');
    Object.assign(select, { name, required: true });
    select.append(new Option(rows.length ? 'اختَر' : 'لا يوجد خيارات', ''), ...rows.map(row => new Option(renderLabel(row), row.id)));
    const field = el('label', label);
    field.append(select);
    return field;
}

function stats(rows) {
    const list = el('dl', null, 'summary');
    for (const [label, value] of rows) list.append(el('dt', label), el('dd', value ?? '—'));
    return list;
}

function paymentLabel(method) {
    if (method.code === 'sham_cash') return 'شام كاش';
    if (method.code === 'cash' || method.name.toLowerCase() === 'cash') return 'الدفع نقدًا';
    return method.name;
}

async function cart(requestVersion) {
    const { data } = await api('/Cartuser');
    if (version !== requestVersion) return;
    if (!data.items.length) {
        content.replaceChildren(el('p', 'سلتك فاضية.', 'empty'), button('تصفّح المنتجات', () => render('catalog'), 'primary'));
        return;
    }
    const [addresses, shipping, methods] = await Promise.all([
        api('/addressuser'),
        api('/shippingmethodpublic'),
        api('/paymeth'),
    ]);
    if (version !== requestVersion) return;
    const columns = el('div', null, 'columns');
    const items = el('div', null, 'stack');
    for (const item of data.items) {
        const panel = el('article', null, 'panel stack');
        const record = el('div', null, 'record');
        const name = el('div');
        name.append(el('h2', item.product?.name ?? 'منتج غير متوفر'), el('small', item.variant?.sku ?? '', 'muted'));
        record.append(name, money(item.line_total?.formatted));
        panel.append(record);
        const form = el('form', null, 'inline');
        if (item.variant) {
            form.append(input('quantity', 'الكمية', { type: 'number', min: 0, step: 1, value: item.quantity }), el('button', 'تحديث الكمية', 'secondary'));
        }
        const remove = button('حذف', () => mutate(async () => {
            await api('/Cartuser/' + item.id, { method: 'PUT', body: { quantity: 0 } });
            await render('cart');
        }, remove));
        form.append(remove);
        fields(form, async values => {
            await api('/Cartuser/' + item.id, { method: 'PUT', body: { quantity: Number(values.quantity) } });
            await render('cart');
        });
        panel.append(form);
        for (const issue of item.issues ?? []) panel.append(el('p', issue.message, 'notice error'));
        items.append(panel);
    }
    items.append(el('p', 'إجمالي السلة قبل الشحن', 'muted'), money(data.summary.total.formatted));
    columns.append(items, checkout(addresses.address, shipping.data, methods, data.warnings.length > 0));
    content.replaceChildren(columns);
}

function checkout(addresses, shipping, methods, blocked) {
    const side = el('aside', null, 'stack');
    const panel = el('div', null, 'panel fields');
    panel.append(el('h2', 'معلومات الطلب'));
    const canPay = methods.filter(method => method.code !== 'sham_cash' || method.supported_currencies?.includes(state.currency));
    if (canPay.length < methods.length) panel.append(el('p', 'شام كاش متاح بالدولار أو الليرة السورية. غيّر العملة من أعلى الصفحة.', 'muted'));
    const form = el('form', null, 'fields');
    form.append(
        selectField('address_id', 'العنوان', addresses, row => [row.address_line, row.city].join('، ')),
        selectField('shipping_method_id', 'الشحن', shipping, row => row.name + ' · ' + row.estimated_days + ' أيام'),
        selectField('payment_method_id', 'طريقة الدفع', canPay, paymentLabel),
    );
    const review = el('div', null, 'stack');
    const reviewButton = el('button', 'مراجعة الإجمالي', 'primary');
    reviewButton.disabled = blocked || !addresses.length || !shipping.length || !canPay.length;
    form.append(reviewButton, review);
    form.addEventListener('change', () => review.replaceChildren());
    async function showQuote(values) {
        const price = await api('/checkout/quote?' + new URLSearchParams({ shipping_method_id: values.shipping_method_id }));
        const submit = button('تأكيد الطلب', () => mutate(async () => {
            try {
                const result = await api('/saleOrder', {
                    method: 'POST',
                    body: { ...values, expected_total: price.total, expected_currency: price.currency_code },
                });
                notify('تم تسجيل الطلب #' + result.order.id);
                await render('order', { id: result.order.id, preserveNotice: true });
            } catch (error) {
                if (error.field !== 'expected_total') throw error;
                review.replaceChildren();
                await showQuote(values);
                notify(error.message, true);
            }
        }, submit), 'primary');
        review.replaceChildren(stats([
            ['الشحن', money(price.shipping, price.currency_code)],
            ['المبلغ النهائي', money(price.total, price.currency_code)],
        ]), submit);
    }
    fields(form, showQuote);
    panel.append(form);

    const add = el('details', null, 'panel');
    add.open = !addresses.length;
    add.append(el('summary', 'إضافة عنوان'));
    const addressForm = el('form', null, 'fields');
    addressForm.append(
        input('address_line', 'الشارع والعنوان', { maxLength: 255 }),
        input('city', 'المدينة'),
        input('country', 'البلد'),
        input('postal_code', 'الرمز البريدي'),
        el('button', 'حفظ العنوان', 'secondary'),
    );
    fields(addressForm, async values => {
        await api('/addressuser', { method: 'POST', body: values });
        notify('انحفظ العنوان.');
        await render('cart', { preserveNotice: true });
    });
    add.append(addressForm);
    side.append(panel, add);
    return side;
}

async function orders(requestVersion) {
    const rows = await api('/my-orders');
    if (version !== requestVersion) return;
    const list = el('div', null, 'stack');
    for (const row of rows.sort((a, b) => b.id - a.id)) {
        const card = el('article', null, 'panel record');
        const details = el('div');
        details.append(el('h2', 'طلب #' + row.id), money(row.total_local ?? row.total, row.currency_code));
        card.append(details, badge(row.status), el('span', shipmentLabels[row.shipment?.status ?? row.status] ?? shipmentLabels.unstarted),
            button('عرض الطلب', () => render('order', { id: row.id })));
        list.append(card);
    }
    content.replaceChildren(rows.length ? list : el('p', 'ما عندك طلبات بهالفرع.', 'empty'));
}

function shipmentPanel(order) {
    const shipment = order.shipment;
    const panel = el('article', null, 'panel stack');
    panel.append(el('h2', 'الشحن والتتبّع'), el('p', shipmentLabels[order.shipment_status] ?? shipmentLabels.unstarted, 'status'));
    if (shipment?.carrier || shipment?.tracking_number || shipment?.estimated_delivery_date) {
        panel.append(stats([
            ['شركة الشحن', shipment.carrier], ['رقم التتبّع', shipment.tracking_number ? el('bdi', shipment.tracking_number) : null],
            ['التسليم المتوقع', shipment.estimated_delivery_date], ['تم التسليم في', shipment.delivered_at],
        ]));
    }
    if (order.can_cancel) {
        const details = el('details');
        details.append(el('summary', 'إلغاء الطلب'));
        const form = el('form', null, 'fields');
        form.append(el('p', 'بيتوقف تجهيز الطلب وبترجع الكمية المحجوزة للمخزون.'), el('button', 'تأكيد الإلغاء', 'secondary'));
        fields(form, async () => {
            await api('/my-orders/' + order.id + '/cancel', { method: 'PATCH' });
            notify('تم إلغاء الطلب.');
            await render('order', { id: order.id, preserveNotice: true });
        });
        details.append(form);
        panel.append(details);
    }
    return panel;
}

function returnsPanel(order) {
    const records = order.returns ?? [];
    if (!order.can_return && !records.length) return null;
    const panel = el('article', null, 'panel stack');
    panel.append(el('h2', 'المرتجعات'));
    const items = order.sale_order_items ?? [];
    for (const record of records) {
        const item = items.find(item => item.id === record.sale_order_item_id);
        const details = el('div', null, 'stack');
        details.append(el('h3', (item?.product_name ?? item?.sku ?? 'قطعة') + ' × ' + record.quantity),
            el('span', returnLabels[record.status], 'status'));
        if (record.review_note) details.append(el('p', record.review_note, 'muted'));
        if (record.refund_amount != null) {
            details.append(stats([[record.status === 'refunded' ? 'المبلغ المسترد' : 'مبلغ الاسترداد', money(record.refund_amount, record.currency_code)]]));
        }
        panel.append(details);
    }
    const available = items.map(item => ({
        ...item,
        remaining: item.quantity - records.filter(record => record.sale_order_item_id === item.id && record.status !== 'rejected')
            .reduce((total, record) => total + Number(record.quantity), 0),
    })).filter(item => item.remaining > 0);
    if (!order.can_return || !available.length) return panel;

    const details = el('details');
    details.append(el('summary', 'طلب إرجاع قطعة'));
    const form = el('form', null, 'fields');
    form.append(selectField('sale_order_item_id', 'القطعة', available, item => (item.product_name ?? item.sku) + ' · المتاح للإرجاع ' + item.remaining),
        input('quantity', 'الكمية للإرجاع', { type: 'number', min: 1, step: 1, value: 1 }),
        input('reason', 'سبب الإرجاع', { maxLength: 500 }),
        el('button', 'إرسال طلب الإرجاع', 'primary'));
    form.elements.sale_order_item_id.addEventListener('change', () => {
        form.elements.quantity.max = available.find(item => item.id === Number(form.elements.sale_order_item_id.value))?.remaining ?? '';
    });
    fields(form, async values => {
        await api('/my-orders/' + order.id + '/returns', { method: 'POST', body: values });
        notify('تم إرسال طلب الإرجاع.');
        await render('order', { id: order.id, preserveNotice: true });
    });
    details.append(form);
    panel.append(details);
    return panel;
}

async function orderDetail(id, requestVersion, refresh = false) {
    const order = await api('/my-orders/' + id);
    const usesShamCash = Boolean(order.payment?.merchant_reference) || order.payment?.payment_method?.code === 'sham_cash';
    const sham = usesShamCash ? await api('/my-orders/' + id + '/sham-cash') : null;
    if (version !== requestVersion) return;

    const orderStatus = sham?.order_status ?? order.status;
    const paymentPanel = el('article', null, 'panel stack');
    paymentPanel.append(el('h2', 'طلب #' + id), badge(orderStatus), stats([
        ['المبلغ النهائي', money(order.total_local ?? order.total, order.currency_code)],
        ['طريقة الدفع', order.payment?.payment_method ? paymentLabel(order.payment.payment_method) : null],
    ]));

    if (sham?.review) {
        paymentPanel.append(el('p', sham.review.message, 'notice error'), stats([
            ['المبلغ المطلوب', money(sham.amount, sham.currency_code)],
            ['المبلغ المستلم', money(sham.review.received_amount, sham.review.received_currency)],
            ['الفرق', sham.review.shortfall == null ? null : money(sham.review.shortfall, sham.currency_code)],
        ]));
    }
    if (sham?.qr_image_url && orderStatus === 'awaiting_payment') {
        const image = el('img', null, 'qr');
        image.alt = 'باركود استلام شام كاش';
        image.hidden = true;
        paymentPanel.append(image);
        api('/my-orders/' + id + '/sham-cash/qr', { blob: true }).then(blob => {
            if (version !== requestVersion || !image.isConnected) return;
            if (qrObjectUrl) URL.revokeObjectURL(qrObjectUrl);
            qrObjectUrl = URL.createObjectURL(blob);
            image.src = qrObjectUrl;
            image.hidden = false;
        }).catch(error => { if (version === requestVersion) notify(error.message, true); });
    }
    if (sham && ['awaiting_payment', 'awaiting_verification'].includes(orderStatus)) {
        const form = el('form', null, 'fields');
        form.append(input('transfer_reference', 'رقم الحوالة بعد التحويل', { maxLength: 100, dir: 'ltr', value: sham.transfer_reference ?? '' }),
            el('button', sham.transfer_reference ? 'تحديث رقم الحوالة' : 'إرسال رقم الحوالة', 'primary'));
        fields(form, async values => {
            await api('/my-orders/' + id + '/sham-cash/reference', { method: 'POST', body: values });
            notify('تم إرسال رقم الحوالة للمراجعة.');
            await render('order', { id, preserveNotice: true });
        });
        paymentPanel.append(form);
    }

    const lines = el('div', null, 'panel stack');
    lines.append(el('h2', 'المنتجات'));
    for (const item of order.sale_order_items ?? []) {
        const line = el('div', null, 'record');
        line.append(el('span', (item.product_name ?? item.sku) + ' × ' + item.quantity),
            money(item.unit_price_local ?? item.unit_price, item.currency_code ?? (item.unit_price_local == null ? 'USD' : order.currency_code)));
        lines.append(line);
    }
    const invoice = sham?.invoice ?? order.invoice;
    const columns = el('div', null, 'columns');
    const details = el('div', null, 'stack');
    if (invoice) {
        const receipt = el('article', null, 'panel');
        receipt.append(el('h2', 'الفاتورة'), stats([
            ['رقم الفاتورة', el('bdi', invoice.invoice_number)],
            ['تاريخ الإصدار', invoice.issued_at],
            ['المبلغ', money(order.total_local ?? order.total, order.currency_code)],
        ]));
        details.append(receipt);
    }
    details.append(shipmentPanel(order), lines);
    const returns = returnsPanel(order);
    if (returns) details.append(returns);
    columns.append(paymentPanel, details);
    const previous = content.querySelector('[data-order-status]');
    const reviewKey = sham?.review ? JSON.stringify(sham.review) : '';
    const fulfillmentKey = JSON.stringify([order.shipment, order.returns]);
    if (!refresh || previous?.dataset.orderStatus !== orderStatus || previous?.dataset.invoice !== String(invoice?.id ?? '')
        || previous?.dataset.review !== reviewKey || previous?.dataset.fulfillment !== fulfillmentKey) {
        columns.dataset.orderStatus = orderStatus;
        columns.dataset.invoice = invoice?.id ?? '';
        columns.dataset.review = reviewKey;
        columns.dataset.fulfillment = fulfillmentKey;
        content.replaceChildren(columns);
    }

    if (!['cancelled', 'delivered'].includes(order.shipment_status)
        || (order.returns ?? []).some(row => ['requested', 'approved'].includes(row.status) || (row.status === 'received' && Number(row.refund_amount) > 0))
        || ['pending', 'awaiting_verification', 'awaiting_review', 'underpaid'].includes(orderStatus)) {
        poll = setTimeout(() => refreshOrder(id, requestVersion), 7000);
    }
}

async function refreshOrder(id, requestVersion) {
    if (version !== requestVersion) return;
    if (document.hidden || busy || (content.contains(document.activeElement) && document.activeElement.matches('input, select, textarea'))) {
        poll = setTimeout(() => refreshOrder(id, requestVersion), 7000);
        return;
    }
    try {
        await orderDetail(id, requestVersion, true);
    } catch (error) {
        if (version === requestVersion) {
            notify(error.message, true);
            content.append(button('تحديث الطلب', () => render('order', { id })));
        }
    }
}

const notifications = isCustomer ? mountOrderNotifications({
    request: api,
    openOrder: notification => render('order', { id: notification.order_id }),
}) : null;

for (const node of navigation) node.addEventListener('click', () => { if (!busy) render(node.dataset.section); });
controls[0].addEventListener('change', () => mutate(async () => {
    version++;
    stopOrderUpdates();
    await selectStore(controls[0].value);
    notifications?.reset();
    await render('catalog');
}));
controls[1].addEventListener('change', () => {
    if (busy) return;
    state.branch = state.branches.find(row => row.id === Number(controls[1].value));
    notifications?.reset();
    render('catalog');
});
controls[2].addEventListener('change', () => {
    if (busy) return;
    state.currency = controls[2].value;
    render(state.view === 'order' ? 'orders' : state.view);
});

async function start() {
    navigation.forEach(node => { node.disabled = true; });
    try {
        state.stores = await api('/stores', { scoped: false });
        if (!state.stores.length) {
            content.replaceChildren(el('p', 'ما في متاجر متاحة حالياً.', 'empty'));
            return;
        }
        await selectStore(state.stores.find(row => row.slug === 'default')?.id);
        await render(state.view);
        notifications?.start();
    } catch (error) {
        notify(error.message, true);
        content.replaceChildren(button('إعادة المحاولة', start));
    } finally {
        navigation.forEach(node => { node.disabled = false; });
    }
}

start();
