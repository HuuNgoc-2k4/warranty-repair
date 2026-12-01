const rail = document.querySelector('#site-rail');
const toggle = document.querySelector('.rail-toggle');
const mobile = matchMedia('(max-width: 900px)');

function syncLayout() {
    if (rail.open && (mobile.matches || rail.matches(':modal'))) rail.close();
    if (!mobile.matches && !rail.open) rail.show();
    toggle.setAttribute('aria-expanded', 'false');
}

toggle.addEventListener('click', () => {
    rail.showModal();
    toggle.setAttribute('aria-expanded', 'true');
});
rail.querySelector('.rail-close').addEventListener('click', () => rail.close());
rail.addEventListener('close', () => toggle.setAttribute('aria-expanded', 'false'));
rail.addEventListener('click', event => {
    if (mobile.matches && (event.target === rail || event.target.closest('a'))) rail.close();
});

function syncSection() {
    const section = location.hash || '#dau-trang';
    for (const link of rail.querySelectorAll('a[href^="#"]')) {
        if (link.hash === section) link.setAttribute('aria-current', 'location');
        else link.removeAttribute('aria-current');
    }
}
window.addEventListener('hashchange', syncSection);
mobile.addEventListener('change', syncLayout);
syncLayout();
syncSection();
