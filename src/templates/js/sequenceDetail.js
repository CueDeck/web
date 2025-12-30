document.addEventListener('DOMContentLoaded', () => {
    const btnPlay = document.getElementById('btn-play-sequence');

    if (btnPlay) {
        btnPlay.addEventListener('click', () => {
            const sequenceId = btnPlay.getAttribute('data-sequence-id');
            const url = btnPlay.getAttribute('data-url');
            executeSequence(sequenceId, url, false);
        });
    }
});

function executeSequence(id, url, force = false) {
    console.log("Attempting to start sequence...");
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
            if (confirm("A sequence is already in progress. Do you want to stop it to start this one ?")) {
                executeSequence(id, url, true);
            }
        } else if (data.status === 'success') {
            console.log("Sequence started successfully.");
        }
    })
    .catch(err => console.error("AJAX error:", err));
}