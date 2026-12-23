const initializePosPage = () => {
  const pageView = document.querySelector('.main-column')?.dataset.pageView;
  if (pageView === 'sales') {
    const tableSearch = document.querySelector('[data-table-search]');
    if (tableSearch) {
      const card = tableSearch.closest('.card');
      const rows = Array.from(card?.querySelectorAll('[data-search-row]') || []);
      const info = card?.querySelector('[data-page-info]');
      const previous = card?.querySelector('[data-page-prev]');
      const next = card?.querySelector('[data-page-next]');
      let page = 0;
      const pageSize = 25;
      const updateRows = () => {
        const query = tableSearch.value.toLowerCase();
        const matches = rows.filter((row) => row.textContent.toLowerCase().includes(query));
        const pages = Math.max(1, Math.ceil(matches.length / pageSize));
        page = Math.min(page, pages - 1);
        rows.forEach((row) => { row.hidden = true; });
        matches.slice(page * pageSize, (page + 1) * pageSize).forEach((row) => { row.hidden = false; });
        if (info) info.textContent = matches.length ? `Showing ${page * pageSize + 1}–${Math.min((page + 1) * pageSize, matches.length)} of ${matches.length}` : 'No matching records';
        if (previous) previous.disabled = page === 0;
        if (next) next.disabled = page >= pages - 1;
      };
      tableSearch.addEventListener('input', () => {
        page = 0;
        const hiddenQuery = card?.querySelector('form.management-filter-bar input[name="q"]');
        if (hiddenQuery) hiddenQuery.value = tableSearch.value;
        updateRows();
      });
      previous?.addEventListener('click', () => { page--; updateRows(); });
      next?.addEventListener('click', () => { page++; updateRows(); });
      updateRows();
    }
  }
  if (pageView !== 'pos') return;

  const page = document.querySelector('.pos-page[data-pos-page]');
  if (!page) return;
  const ordersPanel = document.querySelector('#posOrders');
  if (!ordersPanel) throw new Error('The POS order panel is missing.');

  const cards = Array.from(page.querySelectorAll('[data-product-card]'));
  const search = page.querySelector('#product-search');
  const categoryButtons = Array.from(page.querySelectorAll('[data-category-filter]'));
  const productGrid = page.querySelector('#product-grid');
  const emptyResults = page.querySelector('#pos-empty-results');
  const cartList = ordersPanel.querySelector('#cart-lines');
  const cartForm = ordersPanel.querySelector('#pos-form');
  const cartJson = ordersPanel.querySelector('#cart-json');
  const subtotalOutput = ordersPanel.querySelector('#cart-subtotal');
  const discountOutput = ordersPanel.querySelector('#cart-discount');
  const totalOutput = ordersPanel.querySelector('#cart-total');
  const changeOutput = ordersPanel.querySelector('#cart-change');
  const completeButton = ordersPanel.querySelector('#complete-sale');
  const paymentInput = ordersPanel.querySelector('#payment-method');
  const amountInput = ordersPanel.querySelector('#amount-paid');
  const amountLabel = ordersPanel.querySelector('[data-amount-label]');
  const customerSelect = ordersPanel.querySelector('#pos-customer');
  const dueDate = ordersPanel.querySelector('#due-date');
  const creditFields = ordersPanel.querySelector('#pos-credit-fields');
  const changeRow = ordersPanel.querySelector('#pos-change-row');
  const announcer = page.querySelector('#pos-announcer');
  const cart = new Map();
  let selectedCategory = 'all';

  const completedSaleModal = document.querySelector('#saleCompletedModal');
  if (completedSaleModal) {
    window.bootstrap.Modal.getOrCreateInstance(completedSaleModal).show();
  }

  const formatMoney = (value) => `₱${Number(value).toLocaleString('en-PH', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })}`;

  const makeElement = (tag, className, text = '') => {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text) element.textContent = text;
    return element;
  };

  const setFeedback = (message) => {
    if (announcer) announcer.textContent = message;
  };

  const applyFilters = () => {
    const query = search.value.trim().toLowerCase();
    let visibleCount = 0;
    cards.forEach((card) => {
      const matchesQuery = card.dataset.search.includes(query);
      const matchesCategory = selectedCategory === 'all' || card.dataset.category === selectedCategory;
      card.hidden = !matchesQuery || !matchesCategory;
      if (!card.hidden) visibleCount++;
    });

    emptyResults.hidden = visibleCount > 0;
    productGrid.hidden = cards.length === 0;
  };

  const updateProductButtons = () => {
    cards.forEach((card) => {
      const button = card.querySelector('[data-add-cart]');
      if (!button) return;
      const item = cart.get(Number(card.dataset.id));
      const outOfStock = Number(card.dataset.stock) === 0;
      button.disabled = outOfStock || (item && item.quantity >= item.stock);
      button.setAttribute('aria-label', outOfStock
        ? `${card.dataset.name} is out of stock`
        : button.disabled
          ? `Maximum stock reached for ${card.dataset.name}`
          : `Add ${card.dataset.name} to order`);
    });
  };

  const setQuantity = (id, quantity) => {
    const item = cart.get(id);
    if (!item) return;
    item.quantity = Math.max(1, Math.min(item.stock, Math.trunc(quantity)));
    renderCart();
  };

  const addProduct = (card) => {
    const id = Number(card.dataset.id);
    const stock = Number(card.dataset.stock);
    const item = cart.get(id) || {
      id,
      name: card.dataset.name,
      sku: card.dataset.sku,
      image: card.dataset.image,
      price: Number(card.dataset.price),
      stock,
      quantity: 0
    };
    if (item.quantity >= stock) {
      setFeedback(`Only ${stock} ${item.name} available in this branch.`);
      return;
    }
    item.quantity++;
    cart.set(id, item);
    setFeedback(`${item.name} added to the order.`);
    renderCart();
  };

  const renderCart = () => {
    cartList.replaceChildren();
    cartList.classList.toggle('is-empty', !cart.size);
    let subtotal = 0;
    let itemCount = 0;

    if (!cart.size) {
      cartList.append(makeElement('div', 'pos-cart-empty', 'Your order is empty.'));
    }

    cart.forEach((item) => {
      subtotal += item.price * item.quantity;
      itemCount += item.quantity;

      const row = makeElement('article', 'pos-cart-item');
      const imageWrap = makeElement('div', 'pos-cart-image');
      if (item.image) {
        const image = makeElement('img');
        image.src = item.image;
        image.alt = '';
        image.loading = 'lazy';
        imageWrap.append(image);
      } else {
        imageWrap.append(makeElement('i', 'bi bi-box-seam'));
      }

      const details = makeElement('div', 'pos-cart-details');
      details.append(makeElement('strong', 'pos-cart-name', item.name));
      details.append(makeElement('span', 'pos-cart-unit-price', `${formatMoney(item.price)} each`));
      const controls = makeElement('div', 'pos-quantity-control');
      const minus = makeElement('button', 'pos-quantity-button', '−');
      minus.type = 'button';
      minus.dataset.quantityStep = '-1';
      minus.dataset.id = String(item.id);
      minus.disabled = item.quantity <= 1;
      minus.setAttribute('aria-label', `Decrease ${item.name} quantity`);

      const quantity = makeElement('input', 'pos-quantity-input');
      quantity.type = 'number';
      quantity.min = '1';
      quantity.max = String(item.stock);
      quantity.value = String(item.quantity);
      quantity.dataset.quantityId = String(item.id);
      quantity.setAttribute('aria-label', `${item.name} quantity`);
      quantity.inputMode = 'numeric';

      const plus = makeElement('button', 'pos-quantity-button is-add', '+');
      plus.type = 'button';
      plus.dataset.quantityStep = '1';
      plus.dataset.id = String(item.id);
      plus.disabled = item.quantity >= item.stock;
      plus.setAttribute('aria-label', `Increase ${item.name} quantity`);
      controls.append(minus, quantity, plus);
      details.append(controls);

      const remove = makeElement('button', 'pos-remove-item');
      remove.type = 'button';
      remove.dataset.removeCartItem = String(item.id);
      remove.setAttribute('aria-label', `Remove ${item.name} from order`);
      remove.append(makeElement('i', 'bi bi-trash3'));

      row.append(imageWrap, details, remove);
      cartList.append(row);
    });

    const discountInput = ordersPanel.querySelector('#discount');
    const discountType = ordersPanel.querySelector('#discount-type').value;
    const rawDiscount = Number(discountInput.value);
    const discountValue = Number.isFinite(rawDiscount) ? Math.max(0, rawDiscount) : 0;
    const hasDiscountValue = discountInput.value.trim() !== '';
    const discount = discountType === 'percent'
      ? Math.round((subtotal * Math.min(discountValue, 100) / 100) * 100) / 100
      : discountValue;
    const discountValid = hasDiscountValue && rawDiscount >= 0 && (discountType === 'percent'
      ? discountValue <= 100
      : discount <= subtotal);
    const total = Math.max(0, subtotal - discount);
    const paid = Number(amountInput.value) || 0;
    const hasPaidValue = amountInput.value.trim() !== '' && Number.isFinite(Number(amountInput.value)) && paid >= 0;
    const isCredit = paymentInput.value === 'Credit';
    const creditValid = !isCredit || (
      customerSelect.value !== ''
      && dueDate.value !== ''
      && paid <= total
    );

    subtotalOutput.textContent = formatMoney(subtotal);
    discountOutput.textContent = `−${formatMoney(discount)}`;
    totalOutput.textContent = formatMoney(total);
    changeOutput.textContent = formatMoney(isCredit ? 0 : Math.max(0, paid - total));
    page.querySelector('#pos-mobile-total').textContent = formatMoney(total);
    page.querySelector('#pos-mobile-count').textContent = `${itemCount} ${itemCount === 1 ? 'item' : 'items'}`;
    cartJson.value = JSON.stringify(Array.from(cart.values(), (item) => ({
      id: item.id,
      quantity: item.quantity
    })));
    completeButton.disabled = cart.size === 0
      || !discountValid
      || !hasPaidValue
      || (!isCredit && paid < total)
      || !creditValid;
    discountInput.setCustomValidity(discountValid ? '' : 'Discount cannot exceed the subtotal or 100 percent.');
    updateProductButtons();
  };

  cards.forEach((card) => {
    card.querySelector('[data-add-cart]')?.addEventListener('click', () => addProduct(card));
  });

  search.addEventListener('input', applyFilters);
  search.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter') return;
    const query = search.value.trim().toLowerCase();
    const match = cards.find((card) => query !== ''
      && (card.dataset.barcode === query || card.dataset.sku === query));
    if (!match) {
      setFeedback(query ? 'No exact SKU or barcode match found.' : 'Enter a part name, SKU, or barcode.');
      return;
    }
    event.preventDefault();
    addProduct(match);
    search.value = '';
    applyFilters();
  });

  categoryButtons.forEach((button) => {
    button.addEventListener('click', () => {
      selectedCategory = button.dataset.categoryFilter;
      categoryButtons.forEach((categoryButton) => {
        const active = categoryButton === button;
        categoryButton.classList.toggle('is-active', active);
        categoryButton.setAttribute('aria-pressed', String(active));
      });
      applyFilters();
    });
  });

  page.querySelector('[data-view-all]').addEventListener('click', (event) => {
    event.preventDefault();
    search.value = '';
    categoryButtons[0]?.click();
  });

  cartList.addEventListener('click', (event) => {
    const button = event.target.closest('button');
    if (!button) return;
    if (button.dataset.quantityStep) {
      const item = cart.get(Number(button.dataset.id));
      if (item) setQuantity(item.id, item.quantity + Number(button.dataset.quantityStep));
    } else if (button.dataset.removeCartItem) {
      cart.delete(Number(button.dataset.removeCartItem));
      renderCart();
    }
  });

  cartList.addEventListener('change', (event) => {
    if (!event.target.matches('.pos-quantity-input')) return;
    const id = Number(event.target.dataset.quantityId);
    const item = cart.get(id);
    if (item) setQuantity(id, Number(event.target.value) || 1);
  });

  ordersPanel.querySelectorAll('[data-payment-choice]').forEach((button) => {
    button.addEventListener('click', () => {
      const isCredit = button.dataset.paymentChoice === 'Credit';
      paymentInput.value = button.dataset.paymentChoice;
      ordersPanel.querySelectorAll('[data-payment-choice]').forEach((tab) => {
        const active = tab === button;
        tab.classList.toggle('is-active', active);
        tab.setAttribute('aria-selected', String(active));
      });
      amountLabel.textContent = isCredit ? 'Initial payment' : 'Amount received';
      creditFields.hidden = !isCredit;
      dueDate.disabled = !isCredit;
      dueDate.required = isCredit;
      customerSelect.required = isCredit;
      changeRow.hidden = isCredit;
      renderCart();
    });
  });

  ['input', 'change'].forEach((eventName) => {
    ordersPanel.querySelector('#discount').addEventListener(eventName, renderCart);
    ordersPanel.querySelector('#discount-type').addEventListener(eventName, renderCart);
    amountInput.addEventListener(eventName, renderCart);
    customerSelect.addEventListener(eventName, renderCart);
    dueDate.addEventListener(eventName, renderCart);
  });

  cartForm.addEventListener('submit', (event) => {
    renderCart();
    if (completeButton.disabled) event.preventDefault();
  });

  applyFilters();
  renderCart();
};

window.addEventListener('ham:page-loaded', initializePosPage);
