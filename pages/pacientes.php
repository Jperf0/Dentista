<section class="content">
  <div class="row">
    <h1 class="h1">Pacientes</h1>
    <button class="btn btn--primary" id="btnNewPatient">+ Nuevo paciente</button>
  </div>

  <div class="panel">
    <div class="panel__header">
      <h2 class="h2">Listado</h2>
      <input class="input" id="patientSearch" placeholder="Buscar por nombre, teléfono o email…" />
    </div>

    <div class="table-wrap">
      <table class="table" id="patientsTable">
        <thead>
          <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Teléfono</th>
            <th>Email</th>
            <th>Notas</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr><td colspan="6" class="muted">Cargando…</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Modal -->
  <div class="modal" id="patientModal" hidden>
    <div class="modal__card">
      <div class="modal__header">
        <div>
          <div class="modal__title" id="patientModalTitle">Nuevo paciente</div>
          <div class="modal__sub">Información básica del paciente</div>
        </div>
        <button type="button" class="iconbtn" id="patientModalClose" aria-label="Cerrar">✕</button>
      </div>

      <form id="patientForm" class="form">
        <input type="hidden" id="patientId" />

        <div class="grid2">
          <div>
            <label class="label">Nombre(s)</label>
            <input class="input" id="firstName" required />
          </div>
          <div>
            <label class="label">Apellidos</label>
            <input class="input" id="lastName" required />
          </div>
        </div>

        <div class="grid2">
          <div>
            <label class="label">Teléfono</label>
            <input class="input" id="phone" />
          </div>
          <div>
            <label class="label">Email</label>
            <input class="input" id="email" type="email" />
          </div>
        </div>

        <div>
          <label class="label">Dirección</label>
          <input class="input" id="address" />
        </div>

        <div>
          <label class="label">Notas</label>
          <textarea class="textarea" id="notes" rows="3"></textarea>
        </div>

        <div class="row row--end">
          <button type="button" class="btn" id="patientDeleteBtn" hidden>Eliminar</button>
          <button type="submit" class="btn btn--primary">Guardar</button>
        </div>
      </form>

      <div class="panel" id="historyPanel" style="margin:10px 14px 0;">
        <div class="panel__header">
          <h3 class="h2">Historial clínico</h3>
        </div>
        <div id="historyList" class="muted">Guarda el paciente para cargar historial.</div>
        <form id="historyForm" class="form" style="padding:0; margin-top:10px;">
          <div class="grid2">
            <div>
              <label class="label">Diagnóstico</label>
              <input class="input" id="historyDiagnosis" />
            </div>
            <div>
              <label class="label">Tratamiento</label>
              <input class="input" id="historyTreatment" />
            </div>
          </div>
          <div>
            <label class="label">Notas</label>
            <textarea class="textarea" id="historyNotes" rows="3"></textarea>
          </div>
          <div class="row row--end" style="margin-top:10px;">
            <button type="submit" class="btn btn--primary">Agregar entrada</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>