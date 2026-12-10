function toggleADFields() {
    const type = document.getElementById('type_patient').value;
    const adFields = document.getElementById('adFields');
    adFields.style.display = type === 'AD' ? 'block' : 'none';
}

function addDiagnosticRow() {
    const container = document.getElementById('diagnosticsContainer');
    const row = document.createElement('div');
    row.className = 'diagnostic-row';
    row.innerHTML = `<input type="text" name="intitule[]" placeholder="Intitulé" required><textarea name="contenu[]" placeholder="Contenu du diagnostic" required></textarea><button type="button" onclick="removeRow(this)" class="btn-remove">✕</button>`;
    container.appendChild(row);
}

function addExamenRow() {
    const container = document.getElementById('examensContainer');
    const row = document.createElement('div');
    row.className = 'examen-row';
    row.innerHTML = `<input type="text" name="libelle[]" placeholder="Libellé" required><select name="type_examen[]"><option value="interne">Interne</option><option value="externe">Externe</option></select><button type="button" onclick="removeRow(this)" class="btn btn-sm btn-danger">✕</button>`;
    container.appendChild(row);
}

function addMedicamentRow() {
    const container = document.getElementById('medicamentsContainer');
    const row = document.createElement('div');
    row.className = 'medicament-row';
    row.innerHTML = `<input type="text" name="medicament[]" placeholder="Médicament" required><input type="text" name="posologie[]" placeholder="Posologie" required><input type="text" name="duree[]" placeholder="Durée" required><input type="text" name="voie_administration[]" placeholder="Voie" value="orale"><input type="text" name="qsp[]" placeholder="QSP"><button type="button" onclick="removeRow(this)" class="btn-remove">✕</button>`;
    container.appendChild(row);
}