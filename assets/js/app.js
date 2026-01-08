// Dentista/assets/js/app.js
// UI + API calls (patients, appointments, clinical_records) + chatbot (:3000)
// + Toasts + Confirm modal

const API_BASE = "/Dentista/api/index.php?path=";

// =========================
// Helpers
// =========================
function qs(id) { return document.getElementById(id); }
function show(el){ if(el) el.hidden = false; }
function hide(el){ if(el) el.hidden = true; }

function escapeHtml(s){
  return String(s ?? "")
    .replaceAll("&","&amp;")
    .replaceAll("<","&lt;")
    .replaceAll(">","&gt;")
    .replaceAll('"',"&quot;")
    .replaceAll("'","&#039;");
}

async function apiGet(path, params = null){
  let url = API_BASE + encodeURIComponent(path);
  if (params) {
    const q = new URLSearchParams(params).toString();
    url += "&" + q; // params van fuera de path
  }
  const r = await fetch(url);
  return r.json();
}

async function apiSend(path, method, body){
  const r = await fetch(API_BASE + encodeURIComponent(path),{
    method,
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body || {})
  });
  return r.json();
}

// MySQL DATETIME -> datetime-local value
function toDatetimeLocal(mysqlDatetime){
  if(!mysqlDatetime) return "";
  return mysqlDatetime.replace(" ","T").slice(0,16);
}

// datetime-local -> MySQL DATETIME
function fromDatetimeLocal(dtLocal){
  if(!dtLocal) return "";
  return dtLocal.replace("T"," ") + ":00";
}

// =========================
// UI Popups (Toasts + Confirm)
// =========================
function toast(msg, type="info"){
  const host = document.getElementById("toastHost");
  if(!host) return;

  const el = document.createElement("div");
  el.className = "panel";
  el.style.padding = "10px 12px";
  el.style.borderRadius = "14px";
  el.style.minWidth = "260px";
  el.style.maxWidth = "360px";
  el.style.transition = "opacity .2s ease, transform .2s ease";
  el.style.borderColor =
    type==="ok" ? "rgba(34,197,94,.35)" :
    type==="err" ? "rgba(239,68,68,.35)" :
    "rgba(15,23,42,.12)";

  el.innerHTML = `
    <div style="font-weight:900;margin-bottom:2px;">
      ${type==="ok" ? "Listo" : type==="err" ? "Error" : "Info"}
    </div>
    <div class="small">${escapeHtml(msg)}</div>
  `;
  host.appendChild(el);

  setTimeout(()=>{ el.style.opacity="0"; el.style.transform="translateY(-6px)"; }, 2400);
  setTimeout(()=> el.remove(), 2900);
}

function confirmUI(title, text){
  return new Promise((resolve)=>{
    const m = document.getElementById("confirmModal");
    const t = document.getElementById("confirmTitle");
    const p = document.getElementById("confirmText");
    const btnOk = document.getElementById("confirmOk");
    const btnCancel = document.getElementById("confirmCancel");
    const btnClose = document.getElementById("confirmClose");

    if(!m || !t || !p || !btnOk || !btnCancel || !btnClose){
      resolve(confirm(text));
      return;
    }

    t.textContent = title || "Confirmar";
    p.textContent = text || "¿Estás seguro?";
    m.hidden = false;

    const cleanup = ()=>{
      m.hidden = true;
      btnOk.onclick = null;
      btnCancel.onclick = null;
      btnClose.onclick = null;
      m.onmousedown = null;
      document.onkeydown = null;
    };

    btnOk.onclick = ()=>{ cleanup(); resolve(true); };
    btnCancel.onclick = ()=>{ cleanup(); resolve(false); };
    btnClose.onclick = ()=>{ cleanup(); resolve(false); };

    m.onmousedown = (e)=>{ if(e.target===m){ cleanup(); resolve(false); } };
    document.onkeydown = (e)=>{ if(e.key==="Escape"){ cleanup(); resolve(false); } };
  });
}

// =========================
// Header date
// =========================
function headerDateInit(){
  const today = qs("todayText");
  if(!today) return;

  const d = new Date();
  today.textContent = d.toLocaleDateString("es-MX",{
    weekday:"long", year:"numeric", month:"long", day:"numeric"
  });
}

// =========================
// MODAL helpers
// =========================
function bindModalClose(modalEl, closeBtnEl, onClose){
  if(!modalEl) return;

  function close(){
    if(onClose) onClose();
    hide(modalEl);
  }

  closeBtnEl?.addEventListener("click", close);

  modalEl.addEventListener("mousedown", (e)=>{
    if(e.target === modalEl) close();
  });

  document.addEventListener("keydown", (e)=>{
    if(e.key === "Escape" && !modalEl.hidden) close();
  });

  return close;
}

// =========================
// PACIENTES (CRUD) + Historial clínico
// =========================
function patientsInit(){
  const table = qs("patientsTable");
  if(!table) return; // no estás en esta página

  const modal = qs("patientModal");
  const closeBtn = qs("patientModalClose");
  const newBtn = qs("btnNewPatient");
  const form = qs("patientForm");
  const delBtn = qs("patientDeleteBtn");
  const search = qs("patientSearch");

  const historyList = qs("historyList");
  const historyForm = qs("historyForm");
  const historyDiagnosis = qs("historyDiagnosis");
  const historyTreatment = qs("historyTreatment");
  const historyNotes = qs("historyNotes");

  const closeModal = bindModalClose(modal, closeBtn);

  async function load(q=""){
    const data = await apiGet("patients", q ? { q } : null);
    const rows = data.data || [];

    const tbody = table.querySelector("tbody");
    tbody.innerHTML = "";

    if(!rows.length){
      tbody.innerHTML = `<tr><td colspan="6" class="muted">No hay pacientes.</td></tr>`;
      return;
    }

    for(const p of rows){
      const tr = document.createElement("tr");
      tr.innerHTML = `
        <td>#${p.id}</td>
        <td>${escapeHtml(p.first_name)} ${escapeHtml(p.last_name)}</td>
        <td>${escapeHtml(p.phone || "-")}</td>
        <td>${escapeHtml(p.email || "-")}</td>
        <td>${escapeHtml((p.notes || "").slice(0, 60))}</td>
        <td><button class="btn" data-edit="${p.id}">Editar</button></td>
      `;
      tbody.appendChild(tr);
    }

    tbody.querySelectorAll("[data-edit]").forEach((btn)=>{
      btn.addEventListener("click", async ()=>{
        const id = btn.getAttribute("data-edit");
        const r = await apiGet(`patients/${id}`);
        openModal(r.data);
      });
    });
  }

  async function loadHistory(patientId){
    if(!historyList) return;
    historyList.textContent = "Cargando historial...";
    const res = await apiGet("clinical_records", { patient_id: patientId });
    const rows = res.data || [];

    if(!rows.length){
      historyList.textContent = "Sin registros clínicos.";
      return;
    }

    historyList.innerHTML = rows.map((r)=>{
      const created = r.created_at ? new Date(r.created_at).toLocaleString("es-MX") : "";
      return `
        <div class="panel" style="margin-bottom:8px; padding:10px;">
          <div class="small" style="margin-bottom:4px;">${escapeHtml(created)}</div>
          <div><strong>Diagnóstico:</strong> ${escapeHtml(r.diagnosis || "-")}</div>
          <div><strong>Tratamiento:</strong> ${escapeHtml(r.treatment || "-")}</div>
          <div><strong>Notas:</strong> ${escapeHtml(r.notes || "-")}</div>
        </div>
      `;
    }).join("");
  }

  function openModal(p=null){
    qs("patientId").value = p?.id || "";
    qs("firstName").value = p?.first_name || "";
    qs("lastName").value = p?.last_name || "";
    qs("phone").value = p?.phone || "";
    qs("email").value = p?.email || "";
    qs("address").value = p?.address || "";
    qs("notes").value = p?.notes || "";

    qs("patientModalTitle").textContent = p ? `Editar paciente #${p.id}` : "Nuevo paciente";
    delBtn.hidden = !p;
    show(modal);
    setTimeout(()=>qs("firstName")?.focus(), 50);

    if(p?.id) loadHistory(p.id);
    else if(historyList) historyList.textContent = "Guarda el paciente para cargar historial.";
  }

  newBtn?.addEventListener("click", ()=>openModal(null));

  delBtn?.addEventListener("click", async ()=>{
    const id = qs("patientId").value;
    if(!id) return;

    const ok = await confirmUI("Eliminar", "¿Eliminar paciente? También se borrarán sus citas.");
    if(!ok) return;

    const r = await apiSend(`patients/${id}`, "DELETE");
    if(!r.ok){
      toast(r.error || "No se pudo eliminar.", "err");
      return;
    }

    closeModal?.();
    toast("Paciente eliminado.", "ok");
    load(search?.value?.trim() || "");
  });

  form?.addEventListener("submit", async (e)=>{
    e.preventDefault();

    const id = qs("patientId").value;
    const payload = {
      first_name: qs("firstName").value.trim(),
      last_name: qs("lastName").value.trim(),
      phone: qs("phone").value.trim() || null,
      email: qs("email").value.trim() || null,
      address: qs("address").value.trim() || null,
      notes: qs("notes").value.trim() || null
    };

    if(!payload.first_name || !payload.last_name){
      toast("Nombre(s) y apellidos son obligatorios.", "err");
      return;
    }

    let r;
    if(id) r = await apiSend(`patients/${id}`, "PUT", payload);
    else r = await apiSend("patients", "POST", payload);

    if(!r.ok){
      toast(r.error || "No se pudo guardar.", "err");
      return;
    }

    closeModal?.();
    toast(id ? "Paciente actualizado." : "Paciente creado.", "ok");
    load(search?.value?.trim() || "");
  });

  historyForm?.addEventListener("submit", async (e)=>{
    e.preventDefault();
    const pid = qs("patientId").value;

    if(!pid){
      toast("Guarda el paciente primero.", "err");
      return;
    }

    const payload = {
      patient_id: Number(pid),
      diagnosis: historyDiagnosis?.value.trim() || null,
      treatment: historyTreatment?.value.trim() || null,
      notes: historyNotes?.value.trim() || null
    };

    if(!payload.diagnosis && !payload.treatment && !payload.notes){
      toast("Completa al menos un campo.", "err");
      return;
    }

    const r = await apiSend("clinical_records", "POST", payload);
    if(!r.ok){
      toast(r.error || "No se pudo guardar el historial.", "err");
      return;
    }

    if(historyDiagnosis) historyDiagnosis.value = "";
    if(historyTreatment) historyTreatment.value = "";
    if(historyNotes) historyNotes.value = "";

    toast("Entrada clínica agregada.", "ok");
    loadHistory(pid);
  });

  // Search debounce
  let t=null;
  search?.addEventListener("input", ()=>{
    clearTimeout(t);
    t=setTimeout(()=>load(search.value.trim()), 250);
  });

  load();
}

// =========================
// CITAS (CRUD)
// =========================
function apptsInit(){
  const table = qs("apptsTable");
  if(!table) return;

  const modal = qs("apptModal");
  const closeBtn = qs("apptModalClose");
  const newBtn = qs("btnNewAppt");
  const form = qs("apptForm");
  const delBtn = qs("apptDeleteBtn");
  const search = qs("apptSearch");
  const patientSelect = qs("apptPatient");

  const closeModal = bindModalClose(modal, closeBtn);

  async function loadPatientsSelect(selectedId=null){
    const data = await apiGet("patients");
    const rows = data.data || [];
    patientSelect.innerHTML = "";

    if(!rows.length){
      const opt=document.createElement("option");
      opt.value="";
      opt.textContent="No hay pacientes. Crea uno primero.";
      patientSelect.appendChild(opt);
      return;
    }

    for(const p of rows){
      const opt=document.createElement("option");
      opt.value=p.id;
      opt.textContent=`${p.first_name} ${p.last_name} (#${p.id})`;
      if(selectedId && Number(selectedId)===Number(p.id)) opt.selected=true;
      patientSelect.appendChild(opt);
    }
  }

  async function load(q=""){
    const data = await apiGet("appointments", q ? { q } : null);
    const rows = data.data || [];

    const tbody = table.querySelector("tbody");
    tbody.innerHTML = "";

    if(!rows.length){
      tbody.innerHTML = `<tr><td colspan="6" class="muted">No hay citas.</td></tr>`;
      return;
    }

    for(const a of rows){
      const tr=document.createElement("tr");
      tr.innerHTML = `
        <td>#${a.id}</td>
        <td>${escapeHtml(a.starts_at)}</td>
        <td>${escapeHtml(a.patient_name)}</td>
        <td>${escapeHtml(a.reason || "-")}</td>
        <td><span class="badge">${escapeHtml(a.status)}</span></td>
        <td><button class="btn" data-edit="${a.id}">Editar</button></td>
      `;
      tbody.appendChild(tr);
    }

    tbody.querySelectorAll("[data-edit]").forEach((btn)=>{
      btn.addEventListener("click", async ()=>{
        const id=btn.getAttribute("data-edit");
        const r=await apiGet(`appointments/${id}`);
        openModal(r.data);
      });
    });
  }

  function openModal(a=null){
    qs("apptId").value = a?.id || "";
    qs("apptModalTitle").textContent = a ? `Editar cita #${a.id}` : "Nueva cita";
    delBtn.hidden = !a;

    qs("reason").value = a?.reason || "";
    qs("status").value = a?.status || "programada"; // ✅ FIX
    qs("apptNotes").value = a?.notes || "";
    qs("startsAt").value = a ? toDatetimeLocal(a.starts_at) : "";

    loadPatientsSelect(a?.patient_id || null);
    show(modal);
    setTimeout(()=>qs("startsAt")?.focus(), 50);
  }

  newBtn?.addEventListener("click", ()=>openModal(null));

  delBtn?.addEventListener("click", async ()=>{
    const id=qs("apptId").value;
    if(!id) return;

    const ok = await confirmUI("Eliminar", "¿Eliminar cita?");
    if(!ok) return;

    const r = await apiSend(`appointments/${id}`, "DELETE");
    if(!r.ok){
      toast(r.error || "No se pudo eliminar.", "err");
      return;
    }

    closeModal?.();
    toast("Cita eliminada.", "ok");
    load(search?.value?.trim() || "");
  });

  form?.addEventListener("submit", async (e)=>{
    e.preventDefault();

    const id=qs("apptId").value;

    const startsLocal=qs("startsAt").value;
    if(!startsLocal){
      toast("Fecha y hora es obligatoria.", "err");
      return;
    }

    const patientId = Number(qs("apptPatient").value || 0);
    if(!patientId){
      toast("Selecciona un paciente válido.", "err");
      return;
    }

    const payload = {
      patient_id: patientId,
      starts_at: fromDatetimeLocal(startsLocal),
      reason: qs("reason").value.trim() || null,
      status: qs("status").value,
      notes: qs("apptNotes").value.trim() || null
    };

    let r;
    if(id) r = await apiSend(`appointments/${id}`, "PUT", payload);
    else r = await apiSend("appointments", "POST", payload);

    if(!r.ok){
      toast(r.error || "No se pudo guardar la cita.", "err");
      return;
    }

    closeModal?.();
    toast(id ? "Cita actualizada." : "Cita creada.", "ok");
    load(search?.value?.trim() || "");
  });

  let t=null;
  search?.addEventListener("input", ()=>{
    clearTimeout(t);
    t=setTimeout(()=>load(search.value.trim()), 250);
  });

  load();
}

// =========================
// CHATBOT (Node :3000)
// =========================
function chatbotInit(){
  const API_URL="http://127.0.0.1:3000/api/chat";

  const toggleBtn=qs("chatbot-toggle");
  const closeBtn=qs("chatbot-close");
  const container=qs("chatbot-container");
  const messagesDiv=qs("chatbot-messages");
  const input=qs("chatbot-text");
  const sendBtn=qs("chatbot-send");

  if(!toggleBtn || !container || !messagesDiv || !input || !sendBtn) return;

  function addMessage(text, who){
    const div=document.createElement("div");
    div.className="chat-msg " + (who==="user" ? "chat-user" : "chat-bot");
    div.textContent=text;
    messagesDiv.appendChild(div);
    messagesDiv.scrollTop=messagesDiv.scrollHeight;
    return div;
  }

  toggleBtn.addEventListener("click", ()=>{
    container.style.display = container.style.display==="flex" ? "none" : "flex";
    if(container.style.display==="flex"){
      if(messagesDiv.childElementCount===0){
        addMessage("Hola 👋 Soy el asistente del consultorio. ¿Te ayudo con una cita o una duda?", "bot");
      }
      input.focus();
    }
  });

  closeBtn?.addEventListener("click", ()=>{ container.style.display="none"; });

  async function sendMessage(){
    const text=input.value.trim();
    if(!text) return;

    addMessage(text,"user");
    input.value="";

    const typing=addMessage("Escribiendo...","bot");

    try{
      const res = await fetch(API_URL,{
        method:"POST",
        headers:{ "Content-Type":"application/json" },
        body: JSON.stringify({ message:text })
      });

      if(!res.ok){
        typing.textContent="Error al hablar con el servidor del chatbot.";
        return;
      }

      const data = await res.json();
      typing.textContent = data.reply || "Lo siento, no pude generar una respuesta.";
    }catch(err){
      console.error(err);
      typing.textContent="Error al conectar con el asistente. Revisa que Node en :3000 esté activo.";
    }
  }

  sendBtn.addEventListener("click", sendMessage);
  input.addEventListener("keydown",(e)=>{ if(e.key==="Enter") sendMessage(); });
}

// =========================
// Boot
// =========================
document.addEventListener("DOMContentLoaded", ()=>{
  headerDateInit();
  patientsInit();
  apptsInit();
  chatbotInit();
});