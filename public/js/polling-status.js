(() => {
    const root = document.querySelector('[data-polling-status]');

    if (!root) {
        return;
    }

    const ordersContainer = document.querySelector('[data-orders]');
    const emptyMessage = document.querySelector('[data-empty-orders]');
    const statusContent = document.querySelector('[data-status-content]');
    const emptyActions = document.querySelector('[data-empty-actions]');
    const orderActions = document.querySelector('[data-order-actions]');
    const validTotal = document.querySelector('[data-valid-total]');
    const networkError = document.querySelector('[data-network-error]');
    const closedMessage = document.querySelector('[data-session-closed]');
    const orderAgain = document.querySelector('[data-order-again]');
    const endpoint = root.dataset.url;
    const interval = Number(root.dataset.interval) || 5000;
    let requestInProgress = false;
    const orderMenuDialog = document.querySelector('[data-order-menu-dialog]');
    const orderMenuTitle = orderMenuDialog?.querySelector('[data-order-menu-dialog-title]');
    const orderMenuContent = orderMenuDialog?.querySelector('[data-order-menu-content]');
    const orderMenuTotal = orderMenuDialog?.querySelector('[data-order-menu-total]');
    const orderMenuClose = orderMenuDialog?.querySelector('[data-order-menu-close]');

    if (
        !(orderMenuDialog instanceof HTMLDialogElement)
        || !(orderMenuTitle instanceof HTMLElement)
        || !(orderMenuContent instanceof HTMLElement)
        || !(orderMenuTotal instanceof HTMLElement)
        || !(orderMenuClose instanceof HTMLButtonElement)
    ) {
        throw new Error('Elemen popup rincian menu pesanan tidak ditemukan.');
    }

    let previousBodyOverflow = '';
    let lastOrderMenuTrigger = null;

    ordersContainer.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element
            ? event.target.closest('[data-order-menu-button]')
            : null;

        if (!(trigger instanceof HTMLButtonElement)) {
            return;
        }

        const card = trigger.closest('.customer-order-card');
        const menuTemplate = card?.querySelector('template[data-order-menu-template]');

        if (!card || !(menuTemplate instanceof HTMLTemplateElement)) {
            console.error(new Error('Template rincian menu pesanan tidak ditemukan.'));
            return;
        }

        const menuDetails = menuTemplate.content.cloneNode(true);
        const orderDetails = menuDetails.querySelector('.customer-order-details');
        const total = menuDetails.querySelector('.customer-order-total');

        if (!(orderDetails instanceof HTMLElement) || !(total instanceof HTMLElement)) {
            console.error(new Error('Rincian atau total pesanan tidak ditemukan.'));
            return;
        }

        const totalLabel = total.querySelector('strong');

        if (!(totalLabel instanceof HTMLElement)) {
            console.error(new Error('Label total pesanan tidak ditemukan.'));
            return;
        }

        totalLabel.textContent = 'Total:';
        orderMenuTitle.textContent = `Menu Pesanan #${card.dataset.orderId}`;
        total.remove();
        orderMenuContent.replaceChildren(orderDetails);
        orderMenuTotal.replaceChildren(...total.childNodes);
        lastOrderMenuTrigger = trigger;
        orderMenuDialog.showModal();
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        orderMenuTitle.focus();
    });

    orderMenuClose.addEventListener('click', () => {
        orderMenuDialog.close();
    });

    orderMenuDialog.addEventListener('close', () => {
        document.body.style.overflow = previousBodyOverflow;
        orderMenuContent.replaceChildren();
        orderMenuTotal.replaceChildren();

        if (lastOrderMenuTrigger?.isConnected) {
            lastOrderMenuTrigger.focus();
        } else {
            ordersContainer.querySelector('[data-order-menu-button]')?.focus();
        }
    });

    const createTextElement = (tagName, className, text) => {
        const element = document.createElement(tagName);

        if (className) {
            element.className = className;
        }

        element.textContent = text;

        return element;
    };

    const timelineIcons = {
        menunggu: [
            ['path', { d: 'M8 4h8l2 2v14H6V4h2z' }],
            ['path', { d: 'M9 10h6M9 14h6M9 18h4' }],
        ],
        diproses: [
            ['path', { d: 'M5 10h14v6a4 4 0 0 1-4 4H9a4 4 0 0 1-4-4z' }],
            ['path', { d: 'M4 10h16M8 6c0-1 1-1 1-2M12 6c0-1 1-1 1-2M16 6c0-1 1-1 1-2' }],
        ],
        selesai: [
            ['circle', { cx: '12', cy: '12', r: '9' }],
            ['path', { d: 'm8 12 2.5 2.5L16 9' }],
        ],
    };

    const createTimelineIcon = (status) => {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '1.8');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');

        (timelineIcons[status] || []).forEach(([tagName, attributes]) => {
            const shape = document.createElementNS('http://www.w3.org/2000/svg', tagName);
            Object.entries(attributes).forEach(([name, value]) => {
                shape.setAttribute(name, value);
            });
            svg.append(shape);
        });

        return svg;
    };

    const renderOrder = (order) => {
        const article = document.createElement('article');
        article.className = 'customer-order-card';
        article.dataset.orderId = String(order.id_pesanan);

        const orderInfo = document.createElement('div');
        orderInfo.className = 'customer-order-info';

        const heading = document.createElement('div');
        heading.className = 'customer-order-heading';
        heading.append(
            createTextElement('h2', '', `Pesanan #${order.id_pesanan}`)
        );
        heading.append(
            createTextElement('p', 'customer-order-time', order.waktu_pesan)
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

        orderInfo.append(heading);

        if (statusDalamProses) {
            const progress = document.createElement('ol');
            progress.className = 'order-progress order-progress--single';

            const steps = [
                {
                    status: 'menunggu',
                    label: 'Menunggu',
                    description: 'Pesanan diterima dan menunggu diproses.',
                },
                {
                    status: 'diproses',
                    label: 'Diproses',
                    description: 'Pesanan sedang disiapkan oleh dapur.',
                },
                {
                    status: 'selesai',
                    label: 'Selesai',
                    description: 'Pesanan selesai disiapkan.',
                },
            ];
            const current = steps.findIndex((step) => step.status === order.status_pesanan);

            steps.forEach((step, index) => {
                if (step.status !== order.status_pesanan) {
                    return;
                }

                const item = document.createElement('li');
                const isDone = order.status_pesanan === 'selesai' || index < current;
                const isCurrent = order.status_pesanan !== 'selesai' && index === current;

                if (isDone) {
                    item.classList.add('is-done');
                } else if (isCurrent) {
                    item.classList.add('is-current');
                }

                const progressCard = document.createElement('div');
                progressCard.className = 'order-progress-card';

                const icon = document.createElement('span');
                icon.className = 'order-progress-icon';
                icon.setAttribute('aria-hidden', 'true');
                icon.append(createTimelineIcon(step.status));

                const content = document.createElement('div');
                content.className = 'order-progress-content';
                const stepHeading = document.createElement('div');
                stepHeading.className = 'order-progress-heading';
                stepHeading.append(createTextElement('strong', '', step.label));
                const timestamp = {
                    menunggu: order.waktu_pesan_jam,
                    diproses: order.waktu_diproses,
                    selesai: order.waktu_selesai,
                }[step.status];

                if (timestamp) {
                    stepHeading.append(createTextElement('time', 'order-progress-time', timestamp));
                }
                content.append(
                    stepHeading,
                    createTextElement('p', 'order-progress-description', step.description)
                );
                progressCard.append(icon, content);
                item.append(progressCard);
                progress.append(item);
            });
            orderInfo.append(progress);
        }

        const orderDetails = document.createElement('div');
        orderDetails.className = 'customer-order-details';

        const categoryItems = new Map();
        order.items.forEach((item) => {
            const categoryId = String(item.id_kategori ?? 'tanpa-kategori');

            if (!categoryItems.has(categoryId)) {
                categoryItems.set(categoryId, {
                    name: item.nama_kategori || 'Kategori lainnya',
                    items: [],
                });
            }

            categoryItems.get(categoryId).items.push(item);
        });

        const categoryGroups = document.createElement('div');
        categoryGroups.className = 'customer-menu-groups customer-cart-groups customer-status-order-groups';

        [...categoryItems.values()]
            .sort((a, b) => a.name.localeCompare(b.name, 'id', { sensitivity: 'base' }))
            .forEach((category) => {
                const categoryPanel = document.createElement('section');
                categoryPanel.className = 'customer-category customer-cart-category-panel';
                categoryPanel.append(createTextElement('h2', '', category.name));

                const list = document.createElement('div');
                list.className = 'customer-cart-list';

                category.items
                    .sort((a, b) => a.nama_menu.localeCompare(b.nama_menu, 'id', { sensitivity: 'base' }))
                    .forEach((item) => {
                        const card = document.createElement('article');
                        card.className = 'customer-cart-card customer-confirmation-item';

                        const image = createTextElement(
                            'div',
                            'menu-image-placeholder customer-cart-image-placeholder',
                            '🍲'
                        );
                        image.setAttribute('aria-hidden', 'true');

                        const content = document.createElement('div');
                        content.className = 'customer-cart-content';

                        const heading = document.createElement('div');
                        heading.className = 'customer-cart-heading';
                        const itemInfo = document.createElement('div');
                        itemInfo.className = 'customer-cart-item-info';
                        itemInfo.append(createTextElement('h3', '', item.nama_menu));
                        heading.append(itemInfo);

                        const summary = document.createElement('div');
                        summary.className = 'customer-cart-summary';
                        summary.append(
                            createTextElement('strong', 'customer-subtotal', item.subtotal)
                        );
                        const quantity = createTextElement(
                            'span',
                            'customer-confirmation-quantity',
                            `x${item.jumlah}`
                        );
                        quantity.setAttribute(
                            'aria-label',
                            `Jumlah item dipesan: ${item.jumlah}`
                        );
                        summary.append(quantity);

                        content.append(heading, summary);
                        card.append(image, content);
                        list.append(card);
                    });

                categoryPanel.append(list);
                categoryGroups.append(categoryPanel);
            });

        orderDetails.append(categoryGroups);

        const total = document.createElement('div');
        total.className = 'customer-order-total';
        total.append(
            createTextElement('strong', '', 'Total'),
            createTextElement('strong', '', order.total)
        );
        orderDetails.append(total);

        if (order.pesan_status) {
            orderInfo.append(
                createTextElement(
                    'p',
                    'customer-order-reason',
                    order.pesan_status
                )
            );
        }

        const menuButton = createTextElement(
            'button',
            'customer-button customer-order-menu-trigger',
            'Lihat Menu'
        );
        menuButton.type = 'button';
        menuButton.dataset.orderMenuButton = '';
        menuButton.setAttribute('aria-haspopup', 'dialog');
        menuButton.setAttribute('aria-controls', 'customer-order-menu-dialog');

        const menuTemplate = document.createElement('template');
        menuTemplate.dataset.orderMenuTemplate = '';
        menuTemplate.content.append(orderDetails);

        article.append(orderInfo, menuButton, menuTemplate);

        return article;
    };

    const renderStatus = (data) => {
        if (!Array.isArray(data.orders)) {
            throw new Error('Bentuk data status tidak valid.');
        }

        ordersContainer.replaceChildren(
            ...data.orders.map((order) => renderOrder(order))
        );
        const hasOrders = data.orders.length > 0;

        emptyMessage.hidden = hasOrders;
        statusContent.hidden = !hasOrders;
        emptyActions.hidden = hasOrders;
        orderActions.hidden = !hasOrders;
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
