(function () {
    const fileInput = document.getElementById('qlcFixture');
    const importButton = document.getElementById('qlcImportButton');
    const fileNameLabel = document.getElementById('qlcImportFilename');
    const form = document.getElementById('qlcImportForm');

    if (!fileInput || !importButton || !form || !fileNameLabel) {
        return;
    }

    importButton.addEventListener('click', function () {
        fileInput.click();
    });

    fileInput.addEventListener('change', function () {
        if (this.files && this.files.length > 0) {
            fileNameLabel.textContent = this.files[0].name;
            form.submit();
        }
    });
})();
