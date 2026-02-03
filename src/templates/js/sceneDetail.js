document.addEventListener('DOMContentLoaded', function() {
    const sliders = document.querySelectorAll('.config-slider');
    const btnPlay = document.getElementById('btn-play-scene');

    sliders.forEach(slider => {
        const channelNum = slider.getAttribute('data-channel-num');
        const valueDisplay = document.getElementById(`value-display-${channelNum}`);
        
        if (valueDisplay) { 
            // Événement déclenché à chaque mouvement du curseur
            slider.addEventListener('input', function() {
                valueDisplay.textContent = this.value;
            });
        }
    });

    if (btnPlay) {
        btnPlay.addEventListener('click', (event) => {
            event.preventDefault();
            const sceneId = btnPlay.getAttribute('data-scene-id');
            const url = btnPlay.getAttribute('data-url');
            const logUrl = btnPlay.getAttribute('data-log-url');
            // Open the log page in a new window/tab immediately
            if (logUrl) {
                window.open(logUrl, '_blank', 'width=900,height=700');
            }
            executeScene(sceneId, url, false);
        });
    }
});



/**
 * Fonction d'exécution de la scene
 */
function executeScene(id, url, force = false) {
    const formData = new FormData();
    formData.append('idScene', id);
    formData.append('force', force);

    fetch(url, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'conflict') {
            if (confirm("A spectacle is already in progress. Do you want to stop it to start this one?")) {
                executeScene(id, url, true);
            }
        }
    })
    .catch(err => console.error("AJAX error:", err));
}
