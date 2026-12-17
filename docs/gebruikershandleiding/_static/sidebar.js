// Lets the reader close (and reopen) the open branch of the sidebar index.
// The theme only renders the branch of the current page, so only those items get a toggle.
document.addEventListener('DOMContentLoaded', () => {
    const nav = document.querySelector('main.sidemenu > nav');
    if (!nav) {
        return;
    }

    nav.querySelectorAll('li.current').forEach((item) => {
        const link = item.querySelector(':scope > a');
        if (!link || !item.querySelector(':scope > ul')) {
            return;
        }

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'sidebar-toggle';

        button.setAttribute('aria-label', `Onderdelen van ${link.textContent.trim()}`);

        const setOpen = (open) => {
            item.classList.toggle('is-closed', !open);
            button.setAttribute('aria-expanded', String(open));
        };

        setOpen(true);
        button.addEventListener('click', () => setOpen(item.classList.contains('is-closed')));
        item.classList.add('has-toggle');
        item.insertBefore(button, link);
    });
});
