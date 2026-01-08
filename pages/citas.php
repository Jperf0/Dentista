<section class="content">
  <div class="row">
    <h1 class="h1">Citas</h1>
    <button class="btn btn--primary" id="btnNewAppt">+ Nueva cita</button>
  </div>

  <div class="panel">
    <div class="panel__header">
      <h2 class="h2">Agenda</h2>
      <input class="input" id="apptSearch" placeholder="Buscar por paciente o motivo…" />
    </div>

    <div class="table-wrap">
      <table class="table" id="apptsTable">
        <thead>
          <tr>
            <th>ID</th>
            <th>Fecha</th>
            <th>Paciente</th>
            <th>Motivo</th>
            <th>Estatus</th>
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
  <div class="modal" id="apptModal" hidden>
    <div class="modal__card">
      <div class="modal__header">
        <div>
          <div class="modal__title" id="apptModalTitle">Nueva cita</div>
          <div class="modal__sub">Asigna paciente, fecha y motivo</div>
        </div>
        <button type="button" class="iconbtn" id="apptModalClose" aria-label="Cerrar">✕</button>
      </div>

      <form id="apptForm" class="form">
        <input type="hidden" id="apptId" />

        <div>
          <label class="label">Paciente</label>
          <select class="input" id="apptPatient" required></select>
        </div>

        <div class="grid2">
          <div>
            <label class="label">Fecha y hora</label>
            <input class="input" id="startsAt" type="datetime-local" required />
          </div>
          <div>
            <label class="label">Estatus</label>
            <select class="input" id="status">
              <option value="programada">Programada</option>
              <option value="confirmada">Confirmada</option>
              <option value="completada">Completada</option>
              <option value="cancelada">Cancelada</option>
              <option value="no_asistio">No asistió</option>
            </select>
          </div>
        </div>

        <div>
          <label class="label">Motivo</label>
          <input class="input" id="reason" />
        </div>

        <div>
          <label class="label">Notas</label>
          <textarea class="textarea" id="apptNotes" rows="3"></textarea>
        </div>

        <div class="row row--end">
          <button type="button" class="btn" id="apptDeleteBtn" hidden>Eliminar</button>
          <button type="submit" class="btn btn--primary">Guardar</button>
        </div>
      </form>
    </div>
  </div>
</section>