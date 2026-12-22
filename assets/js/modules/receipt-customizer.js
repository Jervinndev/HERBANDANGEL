const initializeReceiptCustomizerPage = () => {
  if (document.querySelector('.main-column')?.dataset.pageView !== 'receipt-customizer') return;

  const storageKey = 'ham.receipt-customization.v1';
  const defaults = {
    shopName: 'Herb & Angel Motorshop',
    logoDataUrl: '',
    address: '',
    phone: '',
    footer: 'Thank you for choosing Herb & Angel Motorshop!',
    labels: {
      receipt: 'Receipt',
      date: 'Date',
      cashier: 'Cashier',
      customer: 'Customer',
      subtotal: 'Subtotal',
      discount: 'Discount',
      total: 'Total',
      payment: 'Payment',
      amountPaid: 'Amount paid',
      change: 'Change',
      balanceDue: 'Balance due'
    }
  };
  const makeDefaultSettings = () => ({ ...defaults, labels: { ...defaults.labels } });
  const customizer = document.querySelector('[data-receipt-customizer]');
  const status = customizer?.querySelector('[data-receipt-status]');
  let settings = loadSettings();

  function showStatus(message, isError = false) {
    if (!status) return;
    status.textContent = message;
    status.classList.toggle('is-error', isError);
  }

  function isSafeLogoData(value) {
    return typeof value === 'string'
      && value.length <= 1400000
      && /^data:image\/(?:png|jpeg|webp);base64,/i.test(value);
  }

  function loadSettings() {
    try {
      const saved = window.localStorage.getItem(storageKey);
      if (!saved) return makeDefaultSettings();
      const parsed = JSON.parse(saved);
      if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
        throw new Error('Stored settings have an invalid format.');
      }

      const loaded = makeDefaultSettings();
      ['shopName', 'address', 'phone', 'footer'].forEach((key) => {
        if (typeof parsed[key] === 'string') loaded[key] = parsed[key];
      });
      if (isSafeLogoData(parsed.logoDataUrl)) loaded.logoDataUrl = parsed.logoDataUrl;
      if (parsed.labels && typeof parsed.labels === 'object' && !Array.isArray(parsed.labels)) {
        Object.keys(defaults.labels).forEach((key) => {
          if (typeof parsed.labels[key] === 'string') loaded.labels[key] = parsed.labels[key];
        });
      }
      return loaded;
    } catch (error) {
      showStatus('Could not load receipt settings. Defaults are being shown.', true);
      return makeDefaultSettings();
    }
  }

  function getValue(path) {
    return path.split('.').reduce((value, key) => value?.[key], settings) ?? '';
  }

  function setValue(path, value) {
    const keys = path.split('.');
    const lastKey = keys.pop();
    const target = keys.reduce((object, key) => object[key], settings);
    target[lastKey] = value;
  }

  function applySettings(root) {
    if (!root) return;
    const shopName = root.querySelector('[data-receipt-field="shopName"]');
    if (shopName) shopName.textContent = settings.shopName;

    const address = root.querySelector('[data-receipt-field="address"]');
    const phone = root.querySelector('[data-receipt-field="phone"]');
    if (address) address.textContent = settings.address || address.dataset.receiptDefault || '';
    if (phone) phone.textContent = settings.phone || phone.dataset.receiptDefault || '';

    const contact = root.querySelector('[data-receipt-contact]');
    if (contact) contact.hidden = !address?.textContent.trim() && !phone?.textContent.trim();

    const separator = root.querySelector('[data-receipt-contact-separator]');
    if (separator) separator.hidden = !address?.textContent.trim() || !phone?.textContent.trim();

    root.querySelectorAll('[data-receipt-label]').forEach((element) => {
      const key = element.dataset.receiptLabel;
      if (Object.prototype.hasOwnProperty.call(settings.labels, key)) element.textContent = settings.labels[key];
    });

    const footer = root.querySelector('[data-receipt-footer]');
    if (footer) footer.textContent = settings.footer;

    const logo = root.querySelector('[data-receipt-logo]');
    if (logo) {
      if (isSafeLogoData(settings.logoDataUrl)) {
        logo.src = settings.logoDataUrl;
        logo.hidden = false;
      } else {
        logo.removeAttribute('src');
        logo.hidden = true;
      }
    }
  }

  function updateReceiptViews() {
    document.querySelectorAll('[data-receipt-preview], [data-receipt-document]').forEach(applySettings);
  }

  function populateForm() {
    if (!customizer) return;
    customizer.querySelectorAll('[data-receipt-setting]').forEach((input) => {
      input.value = getValue(input.dataset.receiptSetting);
    });
  }

  if (customizer) {
    const form = customizer.querySelector('[data-receipt-form]');
    const logoInput = customizer.querySelector('[data-receipt-logo-input]');

    populateForm();
    updateReceiptViews();

    form?.querySelectorAll('[data-receipt-setting]').forEach((input) => {
      input.addEventListener('input', () => {
        setValue(input.dataset.receiptSetting, input.value);
        updateReceiptViews();
        showStatus('Preview updated. Save to apply this design to printed receipts.');
      });
    });

    logoInput?.addEventListener('change', () => {
      const file = logoInput.files?.[0];
      if (!file) return;
      if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.size > 1024 * 1024) {
        logoInput.value = '';
        showStatus('Choose a PNG, JPG, or WebP image smaller than 1 MB.', true);
        return;
      }
      const reader = new FileReader();
      reader.addEventListener('load', () => {
        if (typeof reader.result !== 'string' || !isSafeLogoData(reader.result)) {
          showStatus('The selected logo could not be read as an image.', true);
          return;
        }
        settings.logoDataUrl = reader.result;
        updateReceiptViews();
        showStatus('Logo preview updated. Save to keep the change.');
      });
      reader.addEventListener('error', () => showStatus('The selected logo could not be read.', true));
      reader.readAsDataURL(file);
    });

    form?.addEventListener('submit', (event) => {
      event.preventDefault();
      try {
        window.localStorage.setItem(storageKey, JSON.stringify(settings));
        showStatus('Receipt design saved in this browser.');
      } catch (error) {
        showStatus('Unable to save. The logo may be too large or browser storage may be unavailable.', true);
      }
    });

    customizer.querySelector('[data-receipt-reset]')?.addEventListener('click', () => {
      try {
        window.localStorage.removeItem(storageKey);
        settings = makeDefaultSettings();
        populateForm();
        if (logoInput) logoInput.value = '';
        updateReceiptViews();
        showStatus('Receipt design reset to defaults.');
      } catch (error) {
        showStatus('Unable to reset receipt settings in this browser.', true);
      }
    });
  } else {
    updateReceiptViews();
  }
};

window.addEventListener('ham:page-loaded', initializeReceiptCustomizerPage);
