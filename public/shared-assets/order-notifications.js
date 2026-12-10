'use strict';

function mountOrderNotifications({ request, openOrder }) {
    const root = document.querySelector('[data-order-notifications]');
    if (!root) return null;

    const get = key => root.querySelector('[data-notification-' + key + ']');
    const toggle = get('toggle');
    const drawer = root.querySelector('#notification-drawer');
    const list = get('list');
    const count = get('count');
    const feedback = get('feedback');
    const readAll = get('read-all');
    const pages = get('pages');
    const previous = get('previous');
    const next = get('next');
    const current = get('page');
    let scope = 0;
    let sequence = 0;
    let page = 1;
    let busy = false;
    let signature = '';

    function showMessage(text = '') {
        feedback.textContent = text;
        feedback.hidden = !text;
    }

    function close(focus = false) {
        drawer.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        if (focus) toggle.focus();
    }

    function row(notification) {
        const item = document.createElement('li');
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'notification-row';
        if (!notification.read_at) button.dataset.unread = '';
        const title = document.createElement('strong');
        title.textContent = notification.title;
        const message = document.createElement('span');
        message.textContent = notification.message;
        const time = document.createElement('time');
        time.dateTime = notification.created_at;
        time.textContent = new Date(notification.created_at).toLocaleString('ar', { dateStyle: 'short', timeStyle: 'short' });
        button.append(title, message, time);
        button.addEventListener('click', () => change(async () => {
            if (!notification.read_at) await request('/notifications/' + notification.id + '/read', { method: 'PATCH' });
        }, () => {
            close();
            openOrder(notification);
        }));
        item.append(button);
        return item;
    }

    async function refresh() {
        if (busy) return;
        const ticket = ++sequence;
        try {
            const data = await request('/notifications?page=' + (drawer.hidden ? 1 : page));
            if (ticket !== sequence) return;

            if (count.textContent !== String(data.unread_count)) count.textContent = data.unread_count;
            count.hidden = data.unread_count === 0;
            count.setAttribute('aria-label', data.unread_count + ' إشعار غير مقروء');
            readAll.disabled = data.unread_count === 0;
            if (drawer.hidden) return;

            page = data.current_page;
            pages.hidden = data.last_page < 2;
            current.textContent = data.current_page + ' / ' + data.last_page;
            previous.disabled = data.current_page <= 1;
            next.disabled = data.current_page >= data.last_page;
            showMessage(data.data.length ? '' : 'ما في إشعارات بهالفرع.');
            const updated = JSON.stringify(data.data);
            if (updated !== signature) {
                list.replaceChildren(...data.data.map(row));
                signature = updated;
            }
        } catch {
            if (ticket === sequence && !drawer.hidden) showMessage('تعذّر تحميل الإشعارات. جرّب تفتحها مرة ثانية.');
        }
    }

    async function change(action, after) {
        if (busy) return;
        busy = true;
        sequence++;
        const activeScope = scope;
        readAll.disabled = true;
        let failed = false;
        try {
            await action();
            if (activeScope === scope) after?.();
        } catch {
            failed = true;
        } finally {
            busy = false;
        }

        const ticket = sequence + 1;
        await refresh();
        if (failed && activeScope === scope && ticket === sequence) showMessage('تعذّر تحديث الإشعار.');
    }

    toggle.addEventListener('click', () => {
        if (!drawer.hidden) {
            close();
            return;
        }
        drawer.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        refresh();
    });
    readAll.addEventListener('click', () => change(() => request('/notifications/read-all', { method: 'PATCH' })));
    previous.addEventListener('click', () => { if (!busy && page > 1) { page--; refresh(); } });
    next.addEventListener('click', () => { if (!busy) { page++; refresh(); } });
    root.addEventListener('keydown', event => { if (event.key === 'Escape') close(true); });
    document.addEventListener('click', event => { if (!root.contains(event.target)) close(); });

    return {
        reset() {
            scope++;
            sequence++;
            page = 1;
            signature = '';
            count.hidden = true;
            readAll.disabled = true;
            list.replaceChildren();
            pages.hidden = true;
            showMessage();
            close();
            refresh();
        },
        start() {
            toggle.disabled = false;
            this.reset();
            setInterval(() => { if (!document.hidden) refresh(); }, 15000);
            document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
        },
    };
}
