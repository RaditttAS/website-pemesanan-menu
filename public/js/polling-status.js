(() => {
    const root = document.querySelector('[data-polling-status]');

    if (!root) {
        return;
    }

    const ordersContainer = document.querySelector('[data-orders]');
    const emptyMessage = document.querySelector('[data-empty-orders]');
    const validTotal = document.querySelector('[data-valid-total]');
    const networkError = document.querySelector('[data-network-error]');
    const closedMessage = document.querySelector('[data-session-closed]');
    const orderAgain = document.querySelector('[data-order-again]');
    const endpoint = root.dataset.url;
    const interval = Number(root.dataset.interval) || 5000;
    let requestInProgress = false;

    const createTextElement = (tagName, className, text) => {
        const element = document.createElement(tagName);

        if (className) {
            element.className = className;
        }

        element.textContent = text;

        return element;
    };

    const renderOrder = (order) => {
        const article = document.createElement('article');
        article.className = 'customer-order-card';
        article.dataset.orderId = String(order.id_pesanan);

        const heading = document.createElement('div');
        heading.className = 'customer-order-heading';
        heading.append(
            createTextElement('h2', '', `Pesanan #${order.id_pesanan}`)
        );

        const status = createTextElement(
            'span',
            `order-status order-status--${order.status_pesanan}`,
            order.status_label
        );
        const statusDalamProses = ['menunggu', 'diproses', 'selesai'].includes(order.status_pesanan);

        if (!statusDalamProses) {
            heading.append(status);
        }

        article.append(heading);
        article.append(
            createTextElement('p', 'customer-order-time', order.waktu_pesan)
        );

        if (statusDalamProses) {
            const progress = document.createElement('ol');
            progress.className = 'order-progress';
            const steps = ['menunggu', 'diproses', 'selesai'];
            const labels = ['Menunggu', 'Diproses', 'Selesai'];
            const current = steps.indexOf(order.status_pesanan);

            steps.forEach((step, index) => {
                const item = document.createElement('li');
                const isDone = order.status_pesanan === 'selesai' || index < current;
                const isCurrent = order.status_pesanan !== 'selesai' && index === current;

                if (isDone) {
                    item.classList.add('is-done');
                } else if (isCurrent) {
                    item.classList.add('is-current');
                }
                item.append(
                    createTextElement('span', '', isDone ? '✓' : String(index + 1)),
                    createTextElement('strong', '', labels[index])
                );
                progress.append(item);
            });
            article.append(progress);
        }

        const items = document.createElement('ul');
        items.className = 'customer-order-items';

        order.items.forEach((item) => {
            const line = document.createElement('li');
            line.append(
                createTextElement('span', '', `${item.jumlah}× ${item.nama_menu}`),
                createTextElement('span', '', item.subtotal)
            );
            items.append(line);
        });

        const total = document.createElement('li');
        total.className = 'order-total';
        total.append(
            createTextElement('strong', '', 'Total'),
            createTextElement('strong', '', order.total)
        );
        items.append(total);
        article.append(items);

        if (order.pesan_status) {
            article.append(
                createTextElement(
                    'p',
                    'customer-order-reason',
                    order.pesan_status
                )
            );
        }

        return article;
    };

    const renderStatus = (data) => {
        if (!Array.isArray(data.orders)) {
            throw new Error('Bentuk data status tidak valid.');
        }

        ordersContainer.replaceChildren(
            ...data.orders.map((order) => renderOrder(order))
        );
        emptyMessage.hidden = data.orders.length > 0;
        validTotal.textContent = data.total_valid;
        closedMessage.hidden = !data.session_closed;

        if (data.session_closed && orderAgain) {
            orderAgain.removeAttribute('href');
            orderAgain.setAttribute('aria-disabled', 'true');
            orderAgain.classList.add('is-disabled');

            if (orderAgain instanceof HTMLButtonElement) {
                orderAgain.disabled = true;
            }
        }
    };

    const updateStatus = async () => {
        if (requestInProgress || document.hidden) {
            return;
        }

        requestInProgress = true;

        try {
            const response = await fetch(endpoint, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                cache: 'no-store',
            });

            if (!response.ok) {
                throw new Error('Permintaan status pesanan gagal.');
            }

            renderStatus(await response.json());
            networkError.hidden = true;
        } catch (error) {
            console.error(error);
            networkError.textContent =
                'Koneksi terputus. Mencoba memuat ulang...';
            networkError.hidden = false;
        } finally {
            requestInProgress = false;
        }
    };

    updateStatus();
    window.setInterval(updateStatus, interval);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            updateStatus();
        }
    });
})();
