document.addEventListener('DOMContentLoaded', function() {
    const modeCountInput = document.getElementById('modeCount');
    const container = document.getElementById('modeFieldsContainer');

    const channelTypes = CHANNEL_TYPES;

    // --- Fonction pour générer les champs de CHANNEL pour un MODE donné ---
    function generateChannelFields(modeIndex, channelCountInput, channelContainer) {
        channelContainer.innerHTML = '';

        const count = parseInt(channelCountInput.value, 10);

        if (isNaN(count) || count <= 0) {
            return;
        }

        for (let j = 0; j <= count - 1; j++) {
            const channelDiv = document.createElement('div');
            channelDiv.style.marginLeft = '20px';
            channelDiv.style.marginTop = '8px';
            
            // 💡 CORRECTION : Utiliser une seule variable pour construire le HTML
            let channelHtml = `
                <label for="channel_type_${modeIndex}_${j}">Type Canal ${j+1} :</label>
                <select id="channel_type_${modeIndex}_${j}"  
                        name="modes[${modeIndex}][channels][${j}][type]"  
                        required>
                    <option value="">-- Select a type --</option>
            `;

            // Ajouter les options de l'énumération
            for (const value in channelTypes) {
                const enumValue = channelTypes[value]; // Ex: 'R', 'G', 'B', 'DIMMER'
                channelHtml += `<option value="${enumValue}">${enumValue}</option>`;
            }
            channelHtml += `</select>`;

            channelHtml += `
                <div style="margin-top: 5px;">
                    <input type="hidden" 
                           name="modes[${modeIndex}][channels][${j}][isTechnical]" 
                           value="0">

                    <input type="checkbox" 
                           id="channel_technical_${modeIndex}_${j}" 
                           name="modes[${modeIndex}][channels][${j}][isTechnical]" 
                           value="1"> 
                    <label for="channel_technical_${modeIndex}_${j}">Technical Channel</label>
                </div>
            `;
            
            // Assigner le HTML complet au conteneur
            channelDiv.innerHTML = channelHtml; 

            channelContainer.appendChild(channelDiv);
        }
    }


    // --- Fonction pour générer les champs de MODE (y compris les écouteurs de canaux) ---
    function generateModeFields() {
        container.innerHTML = ''; 

        const count = parseInt(modeCountInput.value, 10);

        if (isNaN(count) || count <= 0) {
            return;
        }

        for (let i = 0; i <= count - 1; i++) {
            // Création du groupe de mode
            const modeGroup = document.createElement('fieldset');
            modeGroup.style.marginTop = '15px';
            modeGroup.style.border = '1px solid #ccc';
            modeGroup.style.padding = '10px';
            
            const legend = document.createElement('legend');
            legend.textContent = `Détails du Mode ${i+1}:`;
            modeGroup.appendChild(legend);

            // Champ pour le nom du mode
            const nameDiv = document.createElement('div');
            nameDiv.innerHTML = `
                <label for="mode_name_${i}">Name of mode ${i+1} :</label>
                <input type="text" id="mode_name_${i}" name="modes[${i}][name]" required>
            `;
            modeGroup.appendChild(nameDiv);

            // Champ pour le nombre de canaux du mode
            const channelsDiv = document.createElement('div');
            channelsDiv.innerHTML = `
                <label for="mode_channels_${i}">Number of channels (Mode ${i+1}) :</label>
                <input type="number" id="mode_channels_${i}" name="modes[${i}][channel_count]" min="1" required>
            `;
            modeGroup.appendChild(channelsDiv);
            
            // NOUVEAU CONTENEUR pour les détails des canaux de ce mode spécifique
            const channelDetailContainer = document.createElement('div');
            channelDetailContainer.id = `channel_details_container_${i}`;
            modeGroup.appendChild(channelDetailContainer);

            container.appendChild(modeGroup);
            
            
            // --- AJOUT DE L'ÉCOUTEUR D'ÉVÉNEMENT POUR CE CHAMP 'NOMBRE DE CANAUX' ---
            const channelCountInput = document.getElementById(`mode_channels_${i}`);
            
            // Lier l'événement 'input' à la nouvelle fonction
            channelCountInput.addEventListener('input', function() {
                generateChannelFields(i, channelCountInput, channelDetailContainer);
            });
            
            // Générer les champs au chargement si une valeur existe déjà
            generateChannelFields(i, channelCountInput, channelDetailContainer);
        }
    }

    // Écouter l'événement 'input' sur le champ 'modeCount'
    modeCountInput.addEventListener('input', generateModeFields);
    
    // Générer les champs de mode au chargement de la page
    generateModeFields(); 
});