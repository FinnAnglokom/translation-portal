/*
 * Lets project managers add and remove orders on the new job form.
 */
(function () {
    const field = document.querySelector('[data-orders]');
    if (!field) return;

    const list = field.querySelector('[data-order-list]');
    const template = field.querySelector('[data-order-template]');
    let nextIndex = list.querySelectorAll('[data-order]').length;

    function renumber() {
        const blocks = list.querySelectorAll('[data-order]');
        blocks.forEach((block, position) => {
            block.querySelector('[data-order-number]').textContent = position + 1;
            block.querySelector('[data-remove-order]').hidden = blocks.length === 1;
        });
    }

    field.querySelector('[data-add-order]').addEventListener('click', () => {
        const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        list.insertAdjacentHTML('beforeend', html);
        renumber();
        const added = list.lastElementChild;
        added.querySelector('input[type=text]').focus();
    });

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-order]');
        if (!button) return;
        button.closest('[data-order]').remove();
        renumber();
    });
})();
