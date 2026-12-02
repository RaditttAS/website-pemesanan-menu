document.querySelectorAll('[data-kitchen-polling]').forEach((container) => {
    const orders = container.querySelector('[data-kitchen-orders]');
    const url = container.dataset.url;
    const interval = Number(container.dataset.interval || 5000);
    let active = true;
    let requestInProgress = false;

    const createTextElement = (tagName, className, text) => {
        const element = document.createElement(tagName);
        element.className = className;
        element.textContent = text;
        return element;
    };

    const renderOrder = (order) => {
        const card = document.createElement('article');
        card.className = 'staff-card kitchen-card';
        card.dataset.orderId = String(order.id);

        const table = document.createElement('div');
        table.className = 'table-number-tile';
        table.append(
            createTextElement('span', '', 'MEJA'),
            createTextElement('strong', '', order.meja)
        );

        const content = document.createElement('div');
        content.className = 'kitchen-card-main';
        const heading = document.createElement('div');
        heading.className = 'kitchen-card-heading';
        heading.append(
            createTextElement('span', `order-status order-status--${order.status}`, order.status_label),
            createTextElement('time', 'staff-muted', order.waktu.slice(-5))
        );

        const items = document.createElement('ul');
        items.className = 'kitchen-items';
        order.items.forEach((item) => {
            const row = document.createElement('li');
            row.append(
                createTextElement('strong', '', `${item.jumlah}×`),
                createTextElement('span', '', item.nama)
            );
            items.append(row);
        });
        content.append(heading, items);

        const link = createTextElement('a', 'staff-secondary-button kitchen-detail-link', 'Lihat Detail');
        link.href = `/dapur/pesanan/${order.id}`;
        card.append(table, content, link);
        return card;
    };

    const update = async () => {
        if (!active || requestInProgress || document.hidden) {
            return;
        }

        requestInProgress = true;

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            if (response.status === 401) {
                active = false;
                window.location.assign('/login');
                return;
            }

            if (!response.ok) {
                throw new Error(`Polling pesanan gagal (${response.status}).`);
            }

            const data = await response.json();
            orders.replaceChildren(...data.orders.map(renderOrder));

            if (data.orders.length === 0) {
                orders.append(createTextElement('p', 'staff-card staff-muted', 'Belum ada pesanan pada filter ini.'));
            }

            Object.entries(data.counts).forEach(([status, count]) => {
                const element = container.querySelector(`[data-count="${status}"]`);
                if (element) {
                    element.textContent = String(count);
                }
            });
            const allCount = container.querySelector('[data-count="semua"]');
            if (allCount) {
                allCount.textContent = String(Object.values(data.counts).reduce((sum, count) => sum + count, 0));
            }
        } catch (error) {
            console.error(error);
        } finally {
            requestInProgress = false;
        }
    };

    window.setInterval(update, interval);
    document.addEventListener('visibilitychange', update);
});
