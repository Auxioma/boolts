/**
 * Liste des cartes du slider de l'accueil (back-office) : ordre par glisser-déposer
 * et confirmation avant suppression. Template : templates/admin/home_slider/index.html.twig.
 */
document.querySelectorAll('.hs-list').forEach((list) => {
    let dragged = null;
    let initialOrder = '';

    const ids = () => [...list.children].map((item) => Number(item.dataset.id));

    list.addEventListener('dragstart', (event) => {
        dragged = event.target.closest('.hs-item');
        initialOrder = ids().join();
        event.dataTransfer.effectAllowed = 'move';
        requestAnimationFrame(() => dragged?.classList.add('is-dragging'));
    });

    list.addEventListener('dragover', (event) => {
        // Une carte ne change pas de rangée : les deux formats sont différents.
        if (!dragged) {
            return;
        }

        event.preventDefault();
        const target = event.target.closest('.hs-item');

        if (!target || target === dragged) {
            return;
        }

        const items = [...list.children];
        target[items.indexOf(dragged) < items.indexOf(target) ? 'after' : 'before'](dragged);
    });

    list.addEventListener('drop', (event) => event.preventDefault());

    list.addEventListener('dragend', async () => {
        dragged?.classList.remove('is-dragging');
        dragged = null;

        if (ids().join() === initialOrder) {
            return;
        }

        const response = await fetch(list.dataset.reorderUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': list.dataset.token },
            body: JSON.stringify({ ids: ids() }),
        }).catch(() => null);

        if (!response?.ok) {
            window.alert('Le nouvel ordre n’a pas pu être enregistré. Rechargez la page et réessayez.');
        }
    });
});

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});
