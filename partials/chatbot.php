<!-- === CHATBOT FLOTANTE (usa TU backend en :3000) === -->
<button id="chatbot-toggle">¿Necesitas ayuda?</button>

<div id="chatbot-container">
  <div id="chatbot-header">
    <span>Asistente Dental</span>
    <button id="chatbot-close" class="chatbot-x">✕</button>
  </div>
  <div id="chatbot-messages"></div>
  <div id="chatbot-input-area">
    <input type="text" id="chatbot-text" placeholder="Escribe tu pregunta..." />
    <button id="chatbot-send">➤</button>
  </div>
</div>

<!-- TOASTS -->
<div id="toastHost" style="position:fixed;top:16px;right:16px;display:flex;flex-direction:column;gap:10px;z-index:4000;"></div>

<!-- CONFIRM MODAL -->
<div class="modal" id="confirmModal" hidden>
  <div class="modal__card" style="width:520px;">
    <div class="modal__header">
      <div>
        <div class="modal__title" id="confirmTitle">Confirmar</div>
        <div class="modal__sub" id="confirmText">¿Estás seguro?</div>
      </div>
      <button type="button" class="iconbtn" id="confirmClose" aria-label="Cerrar">✕</button>
    </div>
    <div class="form">
      <div class="row row--end" style="gap:10px;">
        <button class="btn" id="confirmCancel" type="button">Cancelar</button>
        <button class="btn btn--primary" id="confirmOk" type="button">Sí, continuar</button>
      </div>
    </div>
  </div>
</div>