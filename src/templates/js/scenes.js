document.addEventListener('DOMContentLoaded', function () {
    const toggleButton = document.getElementById('toggle-delete-mode');
    const deleteElements = document.querySelectorAll('.delete-mode');
    let visible = false;

    function updateVisibility() {
        deleteElements.forEach(el => {
            el.style.display = visible ? '' : 'none'; // '' remet le style par défaut
        });
    }

    updateVisibility(); // cacher au chargement

    toggleButton.addEventListener('click', function () {
        visible = !visible;
        updateVisibility();
    });
});
