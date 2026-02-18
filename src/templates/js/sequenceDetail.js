document.addEventListener('DOMContentLoaded', () => {
    const btnPlay = document.getElementById('btn-play-sequence');
    const container = document.getElementById('scenes-container');
    const saveBtn = document.getElementById('btn-save-order');

    // Gestion du lancement de la sÃ©quence
    if (btnPlay) {
        btnPlay.addEventListener('click', () => {
            const sequenceId = btnPlay.getAttribute('data-sequence-id');
            const url = btnPlay.getAttribute('data-url');
            executeSequence(sequenceId, url, false);
        });
    }

    // Gestion du mouvement des scÃ¨nes (FlÃ¨ches)
    if (container) {
        container.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-move-up, .btn-move-down');
            if (!btn) return;

            const currentItem = btn.closest('.scene-item');
            if (!currentItem) return;

            // Use the direct parent that contains the .scene-item elements
            const listContainer = currentItem.parentElement;
            if (!listContainer) return;

            if (btn.classList.contains('btn-move-up')) {
                const prev = currentItem.previousElementSibling;
                if (prev && prev.classList.contains('scene-item')) {
                    listContainer.insertBefore(currentItem, prev);
                    saveBtn.style.display = 'inline-block';
                }
            }
            else if (btn.classList.contains('btn-move-down')) {
                const next = currentItem.nextElementSibling;
                if (next && next.classList.contains('scene-item')) {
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
            const sceneIds = Array.from(container.querySelectorAll('.scene-item'))
                                  .map(el => el.getAttribute('data-scene-id'));

            const formData = new FormData();
            formData.append('orderedIds', JSON.stringify(sceneIds));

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
function executeSequence(id, url, force = false) {
    const formData = new FormData();
    formData.append('idSequence', id);
    formData.append('force', force);

    fetch(url, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'conflict') {
            if (confirm("A sequence is already in progress. Do you want to stop it to start this one?")) {
                executeSequence(id, url, true);
            }
        }
    })
    .catch(err => console.error("AJAX error:", err));
}
