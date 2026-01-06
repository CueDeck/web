document.addEventListener('DOMContentLoaded', function() {
    const sliders = document.querySelectorAll('.config-slider');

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
});
