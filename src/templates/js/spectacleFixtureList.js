document.addEventListener('DOMContentLoaded', () => {
    // Délégation d'événements pour gérer tous les boutons, même après merges/DOM changes
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-play-fixture');
        if (!btn) return;
        const fixtureId = btn.getAttribute('data-fixture-id');
        const url = btn.getAttribute('data-url');
        executeSpectacle(fixtureId, url, false);
    });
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