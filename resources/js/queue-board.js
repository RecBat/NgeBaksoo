const board = document.querySelector('[data-queue-board]');

if (board) {
    const render = (list, labels) => {
        const items = labels.length ? labels : [null];

        list.replaceChildren(...items.map((label) => {
            const li = document.createElement('li');
            if (label === null) {
                li.className = 'queue-board__empty';
                li.textContent = 'Belum ada';
            } else {
                li.textContent = label;
            }
            return li;
        }));
    };

    const refresh = async () => {
        if (document.hidden) return;

        try {
            const response = await fetch(board.dataset.url, { headers: { Accept: 'application/json' } });
            if (!response.ok) return;

            const { board: columns } = await response.json();

            columns.forEach((column) => {
                const root = board.querySelector(`[data-board-column="${column.type}"]`);
                if (!root) return;

                render(root.querySelector('[data-board-list="processing"]'), column.processing);
                render(root.querySelector('[data-board-list="ready"]'), column.ready);
                root.querySelector('[data-board-waiting]').textContent = column.waiting;
            });
        } catch (_) {
        }
    };

    setInterval(refresh, 5000);
}
