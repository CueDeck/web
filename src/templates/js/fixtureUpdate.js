document.addEventListener('DOMContentLoaded', function() {
    const modeCountInput = document.getElementById('modeCount');
    const container = document.getElementById('modeFieldsContainer');

    const channelTypes = CHANNEL_TYPES;
    const existingModes = typeof EXISTING_MODES !== 'undefined' ? EXISTING_MODES : {}; 


    // --- Fonction pour générer les champs de CHANNEL pour un MODE donné ---
    function generateChannelFields(modeIndex, channelCountInput, channelContainer) {
        channelContainer.innerHTML = '';
        const count = parseInt(channelCountInput.value, 10);

        if (isNaN(count) || count <= 0) {
            return;
        }

        // Récupérer les données existantes de ce mode si elles existent
        const existingChannels = existingModes[modeIndex] && existingModes[modeIndex].channels 
            ? existingModes[modeIndex].channels 
            : {};
        
        for (let j = 1; j <= count; j++) {
            const channelDiv = document.createElement('div');
            channelDiv.style.marginLeft = '20px';
            channelDiv.style.marginTop = '8px';
            
            // Récupérer le type existant du canal pour le pré-sélectionner
            const existingType = existingChannels[j] ? existingChannels[j].type : '';
            const isTechnicalChecked = existingChannels[j] && existingChannels[j].isTechnical === '1' ? 'checked' : '';


            let channelHtml = `
                <label for="channel_type_${modeIndex}_${j}">Type Canal ${j} :</label>
                <select id="channel_type_${modeIndex}_${j}"  
                        name="modes[${modeIndex}][channels][${j}][type]"  
                        required>
                    <option value="">-- Choisir un type --</option>
            `;

            for (const value in channelTypes) {
                const enumValue = channelTypes[value]; 
                // Pré-sélectionner l'option existante
                const selected = enumValue === existingType ? 'selected' : '';
                channelHtml += `<option value="${enumValue}" ${selected}>${enumValue}</option>`; 
            }
            
            channelHtml += `</select>`;

            // Champ Hidden (pour 0) et Checkbox (avec état prédéfini)
            channelHtml += `
                <div style="margin-top: 5px;">
                    <input type="hidden" 
                           name="modes[${modeIndex}][channels][${j}][isTechnical]" 
                           value="0"> 
                    <input type="checkbox" 
                           id="channel_technical_${modeIndex}_${j}" 
                           name="modes[${modeIndex}][channels][${j}][isTechnical]" 
                           value="1" 
                           ${isTechnicalChecked}> 
                    <label for="channel_technical_${modeIndex}_${j}">Canal Technique</label>
                </div>
            `;
            
            channelDiv.innerHTML = channelHtml; 
            channelContainer.appendChild(channelDiv);
        }
    }


    // Fonction pour générer les champs de Mode
    function generateModeFields() {
        container.innerHTML = ''; 
        const count = parseInt(modeCountInput.value, 10);

        if (isNaN(count) || count <= 0) {
            return;
        }

        for (let i = 1; i <= count; i++) {
            // Récupérer les données existantes de ce mode si elles existent
            const existingMode = existingModes[i] ? existingModes[i] : {};
            const modeNameValue = existingMode.name || '';
            const channelCountValue = existingMode.channel_count || 0;

            const modeGroup = document.createElement('fieldset');
            modeGroup.style.marginTop = '15px';
            modeGroup.style.border = '1px solid #ccc';
            modeGroup.style.padding = '10px';
            
            const legend = document.createElement('legend');
            legend.textContent = `Détails du Mode ${i}:`;
            modeGroup.appendChild(legend);

            // Champ pour le nom du mode (avec valeur existante)
            const nameDiv = document.createElement('div');
            nameDiv.innerHTML = `
                <label for="mode_name_${i}">Nom du mode ${i} :</label>
                <input type="text" id="mode_name_${i}" name="modes[${i}][name]" value="${modeNameValue}" required>
            `;
            modeGroup.appendChild(nameDiv);

            // Champ pour le nombre de canaux du mode (avec valeur existante)
            const channelsDiv = document.createElement('div');
            channelsDiv.innerHTML = `
                <label for="mode_channels_${i}">Nombre de canaux (Mode ${i}) :</label>
                <input type="number" 
                       id="mode_channels_${i}" 
                       name="modes[${i}][channel_count]" 
                       min="1" 
                       value="${channelCountValue}" 
                       required>
            `;
            modeGroup.appendChild(channelsDiv);
            
            const channelDetailContainer = document.createElement('div');
            channelDetailContainer.id = `channel_details_container_${i}`;
            modeGroup.appendChild(channelDetailContainer);

            container.appendChild(modeGroup);
            
            const channelCountInput = document.getElementById(`mode_channels_${i}`);
            
            channelCountInput.addEventListener('input', function() {
                generateChannelFields(i, channelCountInput, channelDetailContainer);
            });
            
            if (channelCountValue > 0) {
                 generateChannelFields(i, channelCountInput, channelDetailContainer);
            }
        }
    }

    modeCountInput.addEventListener('input', generateModeFields);
    
    generateModeFields(); 
});