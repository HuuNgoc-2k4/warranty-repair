<script>
// Helper dùng chung cho mọi trang, gắn lên window.UI (không phụ thuộc thư viện).
window.UI = {
    /** Menu mobile: nút mở/đóng, Esc để đóng, tự đóng khi bấm link. */
    initNav() {
        const toggle = document.querySelector('[data-nav-toggle]');
        const panel = document.getElementById('mobile-nav');
        if (!toggle || !panel) {
            return;
        }
        const setOpen = (open) => {
            panel.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));
        };
        toggle.addEventListener('click', () => setOpen(panel.hidden));
        panel.addEventListener('click', (event) => {
            if (event.target.closest('a')) {
                setOpen(false);
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !panel.hidden) {
                setOpen(false);
                toggle.focus();
            }
        });
    },

    /** Tra serial trong danh sách mẫu; trả về bản ghi hoặc null. */
    lookupSerial(serial, samples) {
        const key = String(serial || '').trim().toUpperCase();
        return samples[key] || null;
    }
};
window.UI.initNav();
</script>
