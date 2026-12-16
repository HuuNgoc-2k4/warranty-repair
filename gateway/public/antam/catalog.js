const form = document.querySelector('#catalog-filter');
const search = form.elements.q;
const category = form.querySelector('input[name="category"]');
const tabs = [...form.querySelectorAll('button[name="category"]')];
let timer;
let pending;

function cancelRefresh() {
    clearTimeout(timer);
    pending?.abort();
}

async function refresh() {
    cancelRefresh();
    const request = new AbortController();
    pending = request;
    const url = new URL(form.action);
    url.search = new URLSearchParams(new FormData(form)).toString();
    try {
        const response = await fetch(url, {signal: request.signal});
        if (!response.ok) throw new Error();
        const documentCopy = new DOMParser().parseFromString(await response.text(), 'text/html');
        const results = documentCopy.querySelector('#catalog-results');
        if (!results || documentCopy.querySelector('.notice.error')) throw new Error();
        if (request.signal.aborted) return;
        document.querySelector('#catalog-results').replaceWith(results);
        history.replaceState(null, '', url);
    } catch {
        if (!request.signal.aborted) location.assign(url);
    }
}

form.addEventListener('submit', event => {
    event.preventDefault();
    if (event.submitter?.name === 'category') {
        category.value = event.submitter.value;
        tabs.forEach(tab => tab.setAttribute('aria-pressed', String(tab === event.submitter)));
    }
    refresh();
});
search.addEventListener('input', () => {
    cancelRefresh();
    timer = setTimeout(refresh, 250);
});
form.elements.stock.addEventListener('change', refresh);
