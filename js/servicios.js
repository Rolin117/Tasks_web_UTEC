const NOMBRES_COLORES = ["blue", "amber", "green", "red", "purple", "cyan", "orange", "pink"];

let estadoServicios = {
  loggedIn: false,
  tareas: [],
  materias: [],
  categorias: []
};

function obtenerColorMateria(materia) {
  let hash = 0;
  const str = (materia || "general").toLowerCase().trim();
  for (let i = 0; i < str.length; i++) {
    hash = str.charCodeAt(i) + ((hash << 5) - hash);
  }
  const index = Math.abs(hash) % NOMBRES_COLORES.length;
  return NOMBRES_COLORES[index];
}

function mostrarAlerta(mensaje, esError) {
  const alerta = document.getElementById("servicios-alerta");
  if (!alerta) return;

  if (!mensaje) {
    alerta.style.display = "none";
    alerta.textContent = "";
    alerta.classList.remove("error");
    return;
  }

  alerta.textContent = mensaje;
  alerta.classList.toggle("error", Boolean(esError));
  alerta.style.display = "block";
}

function mostrarAvisoLogin() {
  const alerta = document.getElementById("servicios-alerta");
  if (!alerta) return;
  alerta.classList.remove("error");
  alerta.innerHTML = 'Inicia sesión para sincronizar tus tareas y materias con el panel. <a href="login.php">Ir a iniciar sesión</a>';
  alerta.style.display = "block";
}

function normalizarTexto(texto) {
  return (texto || "")
    .toLowerCase()
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "");
}

function renderizarSelectYListaMaterias() {
  const selectTipo = document.getElementById("tipo-tarea");
  if (selectTipo && estadoServicios.categorias.length > 0) {
    const valorPrevio = selectTipo.value;
    selectTipo.innerHTML = "";
    estadoServicios.categorias.forEach(cat => {
      const opt = document.createElement("option");
      opt.value = cat.nombre;
      opt.textContent = cat.nombre;
      selectTipo.appendChild(opt);
    });
    if (valorPrevio) {
      const existe = Array.from(selectTipo.options).some(o => o.value === valorPrevio);
      if (existe) selectTipo.value = valorPrevio;
    }
  }

  const datalist = document.getElementById("lista-materias-datalist");
  if (datalist) {
    datalist.innerHTML = "";
    estadoServicios.materias.forEach(mat => {
      const opt = document.createElement("option");
      opt.value = mat.nombre;
      datalist.appendChild(opt);
    });
  }
}

function renderizarTareas() {
  const lista = document.getElementById("lista-tareas");
  if (!lista) return;

  const inputBuscar = document.getElementById("buscar-tarea");
  const filtro = normalizarTexto(inputBuscar ? inputBuscar.value.trim() : "");

  lista.innerHTML = "";

  const tareasFiltradas = estadoServicios.tareas.filter(t => {
    if (!filtro) return true;
    const titulo = normalizarTexto(t.titulo);
    const materia = normalizarTexto(t.materia_nombre || "General");
    const categoria = normalizarTexto(t.categoria_nombre || "Tarea");
    return titulo.includes(filtro) || materia.includes(filtro) || categoria.includes(filtro);
  });

  if (tareasFiltradas.length === 0) {
    const vacio = document.createElement("li");
    vacio.style.color = "#64748b";
    vacio.style.fontSize = "0.92rem";
    vacio.style.padding = "8px 0";
    vacio.textContent = estadoServicios.tareas.length === 0
      ? "No tienes tareas registradas. Agrega una aquí o desde el Panel."
      : "No hay tareas que coincidan con tu búsqueda.";
    lista.appendChild(vacio);
    return;
  }

  tareasFiltradas.forEach(tarea => {
    const isDone = Number(tarea.completada) === 1;
    const tipo = tarea.categoria_nombre || "Tarea";
    const materia = tarea.materia_nombre || "General";

    const li = document.createElement("li");
    li.className = "task-item" + (isDone ? " completada" : "");

    const checkbox = document.createElement("input");
    checkbox.type = "checkbox";
    checkbox.id = "tarea-" + tarea.id_tarea;
    checkbox.checked = isDone;
    checkbox.addEventListener("change", function () {
      cambiarEstadoTarea(tarea.id_tarea, checkbox.checked ? 1 : 0);
    });

    const label = document.createElement("label");
    label.setAttribute("for", "tarea-" + tarea.id_tarea);
    label.textContent = tarea.titulo;

    const spanTipo = document.createElement("span");
    const tipoSlug = normalizarTexto(tipo).replace(/[^a-z0-9]+/g, "-");
    spanTipo.className = "badge-tipo tipo-" + tipoSlug;
    spanTipo.textContent = tipo;

    const spanMateria = document.createElement("span");
    const colorNom = obtenerColorMateria(materia);
    spanMateria.className = "tag tag-" + colorNom;
    spanMateria.textContent = materia;

    const spanFecha = document.createElement("span");
    spanFecha.className = "fecha";
    spanFecha.textContent = "Fecha: " + tarea.fecha_asignada;

    const btnEliminar = document.createElement("button");
    btnEliminar.type = "button";
    btnEliminar.textContent = "✕";
    btnEliminar.className = "btn-eliminar";
    btnEliminar.title = "Eliminar tarea";
    btnEliminar.addEventListener("click", function () {
      eliminarTarea(tarea.id_tarea);
    });

    li.appendChild(checkbox);
    li.appendChild(label);
    li.appendChild(spanTipo);
    li.appendChild(spanMateria);
    li.appendChild(spanFecha);
    li.appendChild(btnEliminar);

    lista.appendChild(li);
  });
}

function actualizarMetricasYGrafico() {
  const todas = estadoServicios.tareas;
  const total = todas.length;
  const totalCompletadas = todas.filter(t => Number(t.completada) === 1).length;
  const totalPendientes = total - totalCompletadas;

  const elTotal = document.getElementById("total-tareas");
  const elComp = document.getElementById("tareas-completadas");
  const elPend = document.getElementById("tareas-pendientes");

  if (elTotal) elTotal.textContent = total;
  if (elComp) elComp.textContent = totalCompletadas;
  if (elPend) elPend.textContent = totalPendientes;

  const conteoMaterias = {};
  estadoServicios.materias.forEach(mat => {
    conteoMaterias[mat.nombre] = { total: 0, pendientes: 0 };
  });

  todas.forEach(t => {
    const isDone = Number(t.completada) === 1;
    const materia = t.materia_nombre || "General";

    if (!conteoMaterias[materia]) {
      conteoMaterias[materia] = { total: 0, pendientes: 0 };
    }
    conteoMaterias[materia].total++;
    if (!isDone) {
      conteoMaterias[materia].pendientes++;
    }
  });

  const contenedorMaterias = document.getElementById("lista-materias-conteo");
  if (contenedorMaterias) {
    contenedorMaterias.innerHTML = "";
    const entradas = Object.entries(conteoMaterias);

    if (entradas.length === 0) {
      const li = document.createElement("li");
      li.style.color = "#64748b";
      li.textContent = "Sin materias registradas.";
      contenedorMaterias.appendChild(li);
    } else {
      entradas.forEach(([materia, datos]) => {
        const li = document.createElement("li");
        const colorNom = obtenerColorMateria(materia);

        const spanNombre = document.createElement("span");
        spanNombre.className = "subject-name";

        const dot = document.createElement("span");
        dot.className = "dot dot-" + colorNom;
        spanNombre.appendChild(dot);
        spanNombre.appendChild(document.createTextNode(materia));

        const spanCount = document.createElement("span");
        spanCount.className = "subject-count";
        spanCount.textContent = datos.pendientes + " pend.";

        li.appendChild(spanNombre);
        li.appendChild(spanCount);
        contenedorMaterias.appendChild(li);
      });
    }
  }

  const statsPorDia = {
    1: { total: 0, completadas: 0 },
    2: { total: 0, completadas: 0 },
    3: { total: 0, completadas: 0 },
    4: { total: 0, completadas: 0 },
    5: { total: 0, completadas: 0 },
    6: { total: 0, completadas: 0 },
    7: { total: 0, completadas: 0 }
  };

  todas.forEach(t => {
    const match = (t.fecha_asignada || "").match(/\d{4}-\d{2}-\d{2}/);
    if (!match) return;

    const fechaObj = new Date(match[0] + "T00:00:00");
    let diaSemana = fechaObj.getDay();
    diaSemana = diaSemana === 0 ? 7 : diaSemana;

    const isDone = Number(t.completada) === 1;
    if (statsPorDia[diaSemana]) {
      statsPorDia[diaSemana].total++;
      if (isDone) {
        statsPorDia[diaSemana].completadas++;
      }
    }
  });

  document.querySelectorAll(".bar-chart .bar").forEach(b => {
    const numDia = parseInt(b.getAttribute("data-dia"), 10);
    const data = statsPorDia[numDia];
    if (data && data.total > 0) {
      const pct = Math.round((data.completadas / data.total) * 100);
      b.style.height = pct + "%";
    } else {
      b.style.height = "0%";
    }
  });
}

function aplicarEstadoServidor(data) {
  estadoServicios.loggedIn = true;
  estadoServicios.tareas = Array.isArray(data.tareas) ? data.tareas : [];
  estadoServicios.materias = Array.isArray(data.materias) ? data.materias : [];
  estadoServicios.categorias = Array.isArray(data.categorias) ? data.categorias : [];

  const saludo = document.getElementById("saludo-usuario");
  if (saludo && data.usuario && data.usuario.nombre) {
    const hora = new Date().getHours();
    const prefijo = hora < 12 ? "Buenos días" : (hora < 19 ? "Buenas tardes" : "Buenas noches");
    saludo.textContent = prefijo + ", " + data.usuario.nombre;
  }

  mostrarAlerta("", false);
  renderizarSelectYListaMaterias();
  renderizarTareas();
  actualizarMetricasYGrafico();
}

async function cargarDatosServicios() {
  try {
    const res = await fetch("api/tareas_api.php", { credentials: "same-origin" });
    if (res.status === 401) {
      estadoServicios.loggedIn = false;
      mostrarAvisoLogin();
      renderizarTareas();
      actualizarMetricasYGrafico();
      return;
    }

    const data = await res.json();
    if (!res.ok || !data.ok) {
      mostrarAlerta(data.error || "No se pudieron cargar tus datos.", true);
      return;
    }

    aplicarEstadoServidor(data);
  } catch (err) {
    mostrarAlerta("Error de conexión al cargar tus tareas.", true);
  }
}

async function enviarAccion(payload) {
  const res = await fetch("api/tareas_api.php", {
    method: "POST",
    credentials: "same-origin",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(payload)
  });

  const data = await res.json();
  if (!res.ok || !data.ok) {
    throw new Error(data.error || "No se pudo completar la acción.");
  }
  aplicarEstadoServidor(data);
}

async function agregarTarea() {
  if (!estadoServicios.loggedIn) {
    mostrarAvisoLogin();
    return;
  }

  const selectTipo = document.getElementById("tipo-tarea");
  const inputTexto = document.getElementById("nueva-tarea");
  const inputMateria = document.getElementById("materia-tarea");
  const inputFecha = document.getElementById("fecha-tarea");

  const tipo = selectTipo ? selectTipo.value : "Tarea";
  const titulo = inputTexto ? inputTexto.value.trim() : "";
  const materia = inputMateria ? inputMateria.value.trim() : "";
  const fecha = inputFecha ? inputFecha.value : "";

  if (titulo === "" || fecha === "") {
    mostrarAlerta("Ingresa el título y la fecha de entrega de la tarea.", true);
    return;
  }

  try {
    await enviarAccion({
      accion: "crear",
      tipo: tipo,
      titulo: titulo,
      materia: materia,
      fecha_asignada: fecha
    });

    if (inputTexto) inputTexto.value = "";
    if (inputMateria) inputMateria.value = "";
    if (inputFecha) inputFecha.value = "";
  } catch (err) {
    mostrarAlerta(err.message, true);
  }
}

async function cambiarEstadoTarea(idTarea, completada) {
  try {
    await enviarAccion({
      accion: "toggle",
      id_tarea: idTarea,
      completada: completada
    });
  } catch (err) {
    mostrarAlerta(err.message, true);
    cargarDatosServicios();
  }
}

async function eliminarTarea(idTarea) {
  try {
    await enviarAccion({
      accion: "eliminar",
      id_tarea: idTarea
    });
  } catch (err) {
    mostrarAlerta(err.message, true);
  }
}

document.addEventListener("DOMContentLoaded", function () {
  const inputBuscar = document.getElementById("buscar-tarea");
  if (inputBuscar) {
    inputBuscar.addEventListener("input", renderizarTareas);
  }

  cargarDatosServicios();
});
