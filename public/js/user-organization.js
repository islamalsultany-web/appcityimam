(() => {
    'use strict';
    const division = document.getElementById('division');
    const unit = document.getElementById('unit');
    const pairs = JSON.parse(document.getElementById('user-organization-options').textContent);
    division.addEventListener('change', () => {
        const placeholder = unit.options[0].cloneNode(true);
        placeholder.selected = true;
        unit.replaceChildren(placeholder);
        pairs.filter(pair => pair[0] === division.value).forEach(pair => {
            unit.add(new Option(pair[1], pair[1]));
        });
        unit.value = '';
    });
})();
