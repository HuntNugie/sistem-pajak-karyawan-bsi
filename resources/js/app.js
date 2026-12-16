import Chart from 'chart.js/auto';

window.Chart = Chart;

document.addEventListener('DOMContentLoaded', () => {
    // Sidebar mobile drawer toggle
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openBtn = document.getElementById('open-sidebar-btn');
    const closeBtn = document.getElementById('close-sidebar-btn');

    const toggleSidebar = (open) => {
        if (!sidebar || !backdrop) return;
        if (open) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }
    };

    if (openBtn) openBtn.addEventListener('click', () => toggleSidebar(true));
    if (closeBtn) closeBtn.addEventListener('click', () => toggleSidebar(false));
    if (backdrop) backdrop.addEventListener('click', () => toggleSidebar(false));

    // Global Delete Confirmation Modal
    const deleteModal = document.getElementById('delete-confirm-modal');
    const deleteForm = document.getElementById('delete-confirm-form');
    const deleteMessage = document.getElementById('delete-confirm-message');
    const deleteCancelBtn = document.getElementById('delete-cancel-btn');

    document.querySelectorAll('[data-confirm-delete]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const action = btn.getAttribute('data-action');
            const label = btn.getAttribute('data-label') || 'data ini';
            if (deleteForm && deleteModal && action) {
                deleteForm.setAttribute('action', action);
                if (deleteMessage) {
                    deleteMessage.textContent = `Apakah Anda yakin ingin menghapus ${label}? Tindakan ini tidak dapat dibatalkan.`;
                }
                deleteModal.classList.remove('hidden');
                deleteModal.classList.add('flex');
            }
        });
    });

    const closeDeleteModal = () => {
        if (!deleteModal) return;
        deleteModal.classList.add('hidden');
        deleteModal.classList.remove('flex');
    };

    if (deleteCancelBtn) deleteCancelBtn.addEventListener('click', closeDeleteModal);
    if (deleteModal) {
        deleteModal.addEventListener('click', (e) => {
            if (e.target === deleteModal) closeDeleteModal();
        });
    }

    // Auto-dismiss flash toast after 5 seconds
    document.querySelectorAll('[data-auto-dismiss]').forEach((el) => {
        const closeBtnEl = el.querySelector('[data-dismiss-alert]');
        if (closeBtnEl) {
            closeBtnEl.addEventListener('click', () => el.remove());
        }
        setTimeout(() => {
            el.classList.add('opacity-0', 'transition-opacity', 'duration-300');
            setTimeout(() => el.remove(), 350);
        }, 6000);
    });
});
