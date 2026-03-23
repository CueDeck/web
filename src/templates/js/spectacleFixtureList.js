document.addEventListener('DOMContentLoaded', () => {
    const btnPlays = document.querySelectorAll('.btn-play-fixture');

    // Gestion du lancement du spectacle pour chaque fixture
    if (btnPlays.length) {
        btnPlays.forEach(btn => {
            btn.addEventListener('click', (e) => {
                const target = e.currentTarget;
                const fixtureId = target.getAttribute('data-fixture-id');
                const url = target.getAttribute('data-url');
                executeSpectacle(fixtureId, url, false);
            });
        });
    }
});



function executeSpectacle(id, url, force = false) {
    const formData = new FormData();
    formData.append('idFixture', id);
    formData.append('force', force);

    fetch(url, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'conflict') {
            if (confirm("A spectacle is already in progress. Do you want to stop it to start this one?")) {
                executeSpectacle(id, url, true);
            }
        }
    })
    .catch(err => console.error("AJAX error:", err));
}