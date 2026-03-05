document.addEventListener('DOMContentLoaded', () => {
    const btnPlay = document.getElementById('btn-play-spectacle');
    const container = document.getElementById('spectacles-container');
    const saveBtn = document.getElementById('btn-save-order');

    // Gestion du lancement du spectacle
    if (btnPlay) {
        btnPlay.addEventListener('click', () => {
            const spectacleId = btnPlay.getAttribute('data-spectacle-id');
            const url = btnPlay.getAttribute('data-url');
            executeSpectacle(spectacleId, url, false);
        });
    }

    // Gestion du mouvement des sequences (FlÃ¨ches)
    if (container) {
        container.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-move-up, .btn-move-down');
            if (!btn) return;

            const currentItem = btn.closest('.sequence-item');
            if (!currentItem) return;

            // Use the direct parent that contains the .sequence-item elements
            const listContainer = currentItem.parentElement;
            if (!listContainer) return;

            if (btn.classList.contains('btn-move-up')) {
                const prev = currentItem.previousElementSibling;
                if (prev && prev.classList.contains('sequence-item')) {
                    listContainer.insertBefore(currentItem, prev);
                    saveBtn.style.display = 'inline-block';
                }
            }
            else if (btn.classList.contains('btn-move-down')) {
                const next = currentItem.nextElementSibling;
                if (next && next.classList.contains('sequence-item')) {
                    listContainer.insertBefore(next, currentItem);
                    saveBtn.style.display = 'inline-block';
                }
            }
        });
    }

    // Sauvegarde de l'ordre
    if (saveBtn) {
        saveBtn.addEventListener('click', () => {
            const url = saveBtn.getAttribute('data-url');
            const sequenceIds = Array.from(container.querySelectorAll('.sequence-item'))
                                  .map(el => el.getAttribute('data-sequence-id'));

            const formData = new FormData();
            formData.append('orderedIds', JSON.stringify(sequenceIds));

            fetch(url, { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        alert("Order saved successfully!");
                        saveBtn.style.display = 'none';
                    }
                })
                .catch(err => console.error("Save error:", err));
        });
    }
});

/**
 * Fonction d'exÃ©cution de la sÃ©quence
 */
function executeSpectacle(id, url, force = false) {
    const formData = new FormData();
    formData.append('idSpectacle', id);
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
