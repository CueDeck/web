document.addEventListener('DOMContentLoaded', function() {
    const fixtureSelect = document.getElementById('idfixture');
    const modeContainer = document.getElementById('modeContainer');
    const modeSelect = document.getElementById('idMode');

    const modesData = MODES_BY_FIXTURE;

    function updateModes(selectedFixtureId) {
        modeSelect.innerHTML = '<option value="">-- Choisir un mode --</option>';

        if (selectedFixtureId && modesData[selectedFixtureId]) {
            const modes = modesData[selectedFixtureId];
            
            // 2. Ajouter les options pour la Fixture sélectionnée
            modes.forEach(mode => {
                const option = document.createElement('option');
                option.value = mode.id;
                option.textContent = mode.name;
                modeSelect.appendChild(option);
            });

            // 3. Afficher le conteneur du Mode
            modeContainer.style.display = 'block';
        } else {
            // 4. Cacher le conteneur si aucune Fixture n'est sélectionnée
            modeContainer.style.display = 'none';
        }
    }

    // Écouter le changement sur le sélecteur de Fixture
    fixtureSelect.addEventListener('change', function() {
        updateModes(this.value);
    });
    
    // Exécuter au chargement pour initialiser l'état (utile si l'utilisateur revient après une erreur de soumission)
    updateModes(fixtureSelect.value);
});