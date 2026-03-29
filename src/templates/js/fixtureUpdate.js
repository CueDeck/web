document.addEventListener('DOMContentLoaded', function() {
    const modeCountInput = document.getElementById('modeCount');
    const container = document.getElementById('modeFieldsContainer');

    const channelTypes = CHANNEL_TYPES;
    const existingModes = typeof EXISTING_MODES !== 'undefined' ? EXISTING_MODES : {};

    // Prepare channel types as an array
    const channelTypeList = Array.isArray(channelTypes) ? channelTypes : Object.values(channelTypes);

    // Setup local autocomplete (undo fusion)
    function setupAutocomplete(input) {
        const container = document.createElement('div');
        container.className = 'autocomplete-list';
        container.style.display = 'none';
        input.parentNode.style.position = 'relative';
        input.parentNode.appendChild(container);

        let selectedIndex = -1;

        function showMatches(filtered) {
            container.innerHTML = '';
            if (!filtered.length) {
                container.style.display = 'none';
                selectedIndex = -1;
                return;
            }
            filtered.forEach((m, idx) => {
                const item = document.createElement('div');
                item.className = 'autocomplete-item';
                item.textContent = m;
                item.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    input.value = m;
                    container.style.display = 'none';
                });
                container.appendChild(item);
            });
            selectedIndex = -1;

            // position dropdown directly under the input
            const top = input.offsetTop + input.offsetHeight + 4; // small gap
            const left = input.offsetLeft;
            const width = input.offsetWidth;
            container.style.top = top + 'px';
            container.style.left = left + 'px';
            container.style.width = width + 'px';

            container.style.display = 'block';
        }

        function updateHover() {
            const children = Array.from(container.children);
            children.forEach((c, i) => c.classList.toggle('highlight', i === selectedIndex));
        }

        input.addEventListener('input', () => {
            const val = input.value.trim().toLowerCase();
            if (val === '') { container.style.display = 'none'; return; }
            const matches = channelTypeList.filter(t => t.toLowerCase().startsWith(val));
            showMatches(matches);
        });

        input.addEventListener('focus', () => showMatches(channelTypeList));

        input.addEventListener('keydown', (e) => {
            if (container.style.display === 'none') return;
            const len = container.children.length;
            if (e.key === 'ArrowDown') { selectedIndex = Math.min(selectedIndex + 1, len - 1); updateHover(); e.preventDefault(); }
            else if (e.key === 'ArrowUp') { selectedIndex = Math.max(selectedIndex - 1, 0); updateHover(); e.preventDefault(); }
            else if (e.key === 'Enter') { if (selectedIndex >= 0 && container.children[selectedIndex]) { input.value = container.children[selectedIndex].textContent; container.style.display = 'none'; e.preventDefault(); } }
            else if (e.key === 'Escape') { container.style.display = 'none'; selectedIndex = -1; }
        });

        input.addEventListener('blur', () => setTimeout(() => { container.style.display = 'none'; selectedIndex = -1; }, 150));
    }

    // common autocomplete available in fixtureCommon.js -> setupAutocomplete(input)


    // --- Fonction pour générer les champs de CHANNEL pour un MODE donné ---
    function generateChannelFields(modeIndex, channelCountInput, channelContainer) {
        channelContainer.innerHTML = '';
        const count = parseInt(channelCountInput.value, 10);

        if (isNaN(count) || count <= 0) {
            return;
        }

        // Récupérer les données existantes de ce mode si elles existent
        const currentMode = existingModes[modeIndex] || {};
        const existingChannels = Array.isArray(currentMode.channel) ? currentMode.channel : []

        for (let j = 0; j <= count-1; j++) {
            const channelDiv = document.createElement('div');
            channelDiv.style.marginLeft = '20px';
            channelDiv.style.marginTop = '8px';

            // Récupérer le type existant du canal pour le pré-sélectionner
            const existingChannelData = existingChannels[j] || {};
            const existingType = existingChannelData.type || '';
            const isTechnicalChecked = existingChannelData.IsTechnical === 1 ? 'checked' : '';

            let channelHtml = '';
            if (existingChannelData.id) {
                channelHtml += `
                    <input type="hidden"
                        name="modes[${modeIndex}][channels][${j}][id]"
                        value="${existingChannelData.id}">
                `;
            }

            channelHtml += `
                <label for="channel_type_${modeIndex}_${j}">Type Canal ${j+1} :</label>
                <input type="text"
                       id="channel_type_${modeIndex}_${j}"
                       class="channel-autocomplete"
                       name="modes[${modeIndex}][channels][${j}][type]"
                       value="${existingType}"
                       autocomplete="off"
                       required>
            `;

            // Champ Hidden (pour 0) et Checkbox (avec état prédéfini)
            channelHtml += `
                <div style="margin-top: 5px;">
                    <input type="hidden"
                           name="modes[${modeIndex}][channels][${j}][IsTechnical]"
                           value="0">
                    <input type="checkbox"
                           id="channel_technical_${modeIndex}_${j}"
                           name="modes[${modeIndex}][channels][${j}][IsTechnical]"
                           value="1"
                           ${isTechnicalChecked}>
                    <label for="channel_technical_${modeIndex}_${j}">Technical Channel</label>
                </div>
            `;

            channelDiv.innerHTML = channelHtml;
            channelDiv.style.position = 'relative';
            channelContainer.appendChild(channelDiv);

            // attach custom autocomplete
            const inputEl = document.getElementById(`channel_type_${modeIndex}_${j}`);
            if (inputEl) setupAutocomplete(inputEl);
        }
    }


    // Fonction pour générer les champs de Mode
    function generateModeFields() {
        container.innerHTML = '';
        const count = parseInt(modeCountInput.value, 10);

        if (isNaN(count) || count <= 0) {
            return;
        }

        for (let i = 0; i <= count-1; i++) {
            // Récupérer les données existantes de ce mode si elles existent
            const existingMode = existingModes[i] || {};
            const modeNameValue = existingMode.name || '';
            const channelCountValue = existingMode.channelCount || 0;

            const modeGroup = document.createElement('fieldset');
            modeGroup.style.marginTop = '15px';
            modeGroup.style.border = '1px solid #ccc';
            modeGroup.style.padding = '10px';
            if (existingMode.id) {
                const idModeInput = document.createElement('input');
                idModeInput.type = 'hidden';
                idModeInput.name = `modes[${i}][id]`;
                idModeInput.value = existingMode.id;
                modeGroup.appendChild(idModeInput);
            }

            const legend = document.createElement('legend');
            legend.textContent = `Details of Mode ${i+1}:`;
            modeGroup.appendChild(legend);

            // Champ pour le nom du mode (avec valeur existante)
            const nameDiv = document.createElement('div');
            nameDiv.innerHTML = `
                <label for="mode_name_${i}">Name of mode ${i+1} :</label>
                <input type="text" id="mode_name_${i}" name="modes[${i}][name]" value="${modeNameValue}" required>
            `;
            modeGroup.appendChild(nameDiv);

            // Champ pour le nombre de canaux du mode (avec valeur existante)
            const channelsDiv = document.createElement('div');
            channelsDiv.innerHTML = `
                <label for="mode_channels_${i}">Number of channels (Mode ${i+1}) :</label>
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
