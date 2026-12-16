const normalize = value => value.toLocaleLowerCase('vi').normalize('NFD').replace(/\p{M}/gu, '').replaceAll('đ', 'd').trim();

for (const list of document.querySelectorAll('[data-list]')) {
    const rows = [...list.querySelectorAll('[data-row]')];
    const query = list.querySelector('[data-query]');
    const stock = list.querySelector('[data-stock-filter]');
    const result = list.querySelector('[data-result]');
    const feedback = list.querySelector('[data-feedback]');
    const texts = rows.map(row => normalize([...row.cells].slice(0, stock ? 2 : 3).map(cell => cell.textContent).join(' ')));
    function filter() {
        const search = normalize(query.value);
        let count = 0;
        rows.forEach((row, i) => {
            row.hidden = !texts[i].includes(search) || Boolean(stock?.value && row.dataset.stock !== stock.value);
            if (!row.hidden) count++;
        });
        feedback.hidden = !search && !stock?.value;
        result.textContent = count ? `Tìm thấy ${count} kết quả.` : 'Không có kết quả phù hợp.';
    }
    if (rows.length) list.querySelectorAll('[data-search-box]').forEach(box => box.hidden = false);
    list.querySelector('[data-reset]').addEventListener('click', () => {
        query.value = '';
        if (stock) stock.value = '';
        filter();
        query.focus();
    });
    query.addEventListener('input', filter);
    stock?.addEventListener('change', filter);
    filter();
}

const printButton = document.querySelector('[data-print]');
if (printButton) {
    printButton.hidden = false;
    printButton.addEventListener('click', () => window.print());
}

const passwordButton = document.querySelector('[data-password]');
if (passwordButton) {
    passwordButton.hidden = false;
    passwordButton.addEventListener('click', () => {
        const password = document.querySelector('#password');
        const reveal = password.type === 'password';
        password.type = reveal ? 'text' : 'password';
        passwordButton.textContent = reveal ? 'Ẩn mật khẩu' : 'Hiện mật khẩu';
    });
}
