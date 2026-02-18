document.addEventListener('DOMContentLoaded', function() {
    const fixtureSelect = document.getElementById('idfixture');
    const modeContainer = document.getElementById('modeContainer');
    const modeSelect = document.getElementById('idMode');

    const modesData = MODES_BY_FIXTURE;

    function updateModes(selectedFixtureId) {
        modeSelect.innerHTML = '<option value="">-- Select a mode --</option>';

        if (selectedFixtureId && modesData[selectedFixtureId]) {
            const modes = modesData[selectedFixtureId];

            // 2. Ajouter les options pour la Fixture sÃ©lectionnÃ©e
            modes.forEach(mode => {
                const option = document.createElement('option');
                option.value = mode.id;
                option.textContent = mode.name;
                modeSelect.appendChild(option);
            });

            // 3. Afficher le conteneur du Mode
            modeContainer.style.display = 'block';
        } else {
            // 4. Cacher le conteneur si aucune Fixture n'est sÃ©lectionnÃ©e
            modeContainer.style.display = 'none';
        }
    }

    // Ã‰couter le changement sur le sÃ©lecteur de Fixture
    fixtureSelect.addEventListener('change', function() {
        updateModes(this.value);
    });

    // ExÃ©cuter au chargement pour initialiser l'Ã©tat (utile si l'utilisateur revient aprÃ¨s une erreur de soumission)
    updateModes(fixtureSelect.value);
});
