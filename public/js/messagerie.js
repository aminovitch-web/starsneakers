document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.querySelector('.new-request-dialog');
    const openButtons = document.querySelectorAll('[data-open-new]');
    const closeButtons = document.querySelectorAll('[data-close-dialog]');

    if (dialog) {
        openButtons.forEach((button) => {
            button.addEventListener('click', () => {
                if (!dialog.open) dialog.showModal();
                dialog.querySelector('#message-subject')?.focus();
            });
        });

        closeButtons.forEach((button) => button.addEventListener('click', () => dialog.close()));
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });

        if (dialog.hasAttribute('data-auto-open')) {
            dialog.showModal();
            dialog.querySelector('.messagerie-error')?.focus();
        }
    }

    const search = document.querySelector('#conversation-search');
    const filters = [...document.querySelectorAll('[data-status-filter]')];
    const conversations = [...document.querySelectorAll('.conversation-item')];
    const noResults = document.querySelector('[data-no-results]');
    let activeStatus = 'all';

    const updateConversationList = () => {
        const query = (search?.value || '').trim().toLocaleLowerCase('fr');
        let visibleCount = 0;

        conversations.forEach((conversation) => {
            const matchesStatus = activeStatus === 'all' || conversation.dataset.status === activeStatus;
            const matchesSearch = (conversation.dataset.search || '').toLocaleLowerCase('fr').includes(query);
            const visible = matchesStatus && matchesSearch;
            conversation.hidden = !visible;
            if (visible) visibleCount += 1;
        });

        if (noResults) noResults.hidden = visibleCount > 0 || conversations.length === 0;
    };

    search?.addEventListener('input', updateConversationList);
    filters.forEach((filter) => {
        filter.addEventListener('click', () => {
            activeStatus = filter.dataset.statusFilter || 'all';
            filters.forEach((item) => {
                const isActive = item === filter;
                item.classList.toggle('is-active', isActive);
                item.setAttribute('aria-pressed', String(isActive));
            });
            updateConversationList();
        });
    });
});
