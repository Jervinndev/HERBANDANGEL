(() => {
    const search = document.getElementById('customerSearch');
    const rows = Array.from(document.querySelectorAll('[data-search-row]'));
    const empty = document.getElementById('customerSearchEmpty');

    document.querySelectorAll('.customer-edit-button').forEach((button) => {
        button.addEventListener('click', () => {
            const dropdown = button.closest('.dropdown');
            if (dropdown) bootstrap.Dropdown.getOrCreateInstance(dropdown.querySelector('[data-bs-toggle="dropdown"]')).hide();
            document.getElementById('editCustomerId').value = button.dataset.id || '';
            document.getElementById('editCustomerName').value = button.dataset.name || '';
            document.getElementById('editCustomerPhone').value = button.dataset.phone || '';
            document.getElementById('editCustomerEmail').value = button.dataset.email || '';
            document.getElementById('editCustomerAddress').value = button.dataset.address || '';
        });
    });

    document.querySelectorAll('.customer-details-button').forEach((button) => {
        button.addEventListener('click', () => {
            const dropdown = button.closest('.dropdown');
            if (dropdown) bootstrap.Dropdown.getOrCreateInstance(dropdown.querySelector('[data-bs-toggle="dropdown"]')).hide();
            const name = button.dataset.name || '';
            const nameParts = name.trim().split(/\s+/).filter(Boolean);
            const initials = nameParts.length > 1
                ? nameParts[0].charAt(0) + nameParts[nameParts.length - 1].charAt(0)
                : (nameParts[0]?.charAt(0) || '?');
            document.getElementById('detailsCustomerAvatar').textContent = initials.toUpperCase();
            document.getElementById('detailsCustomerName').textContent = name;
            document.getElementById('detailsCustomerPhone').textContent = button.dataset.phone || 'Not provided';
            document.getElementById('detailsCustomerEmail').textContent = button.dataset.email || 'Not provided';
            document.getElementById('detailsCustomerAddress').textContent = button.dataset.address || 'Not provided';
            document.getElementById('detailsCustomerMotorcycles').textContent =
                `${button.dataset.motorcycles || '0'} linked motorcycle${button.dataset.motorcycles === '1' ? '' : 's'}`;
        });
    });

    if (search) {
        search.addEventListener('input', () => {
            const query = search.value.trim().toLowerCase();
            let visible = 0;

            rows.forEach((row) => {
                const matches = !query || (row.dataset.search || '').includes(query);
                row.hidden = !matches;
                if (matches) visible += 1;
            });

            if (empty) empty.hidden = visible > 0;
        });
    }
})();
