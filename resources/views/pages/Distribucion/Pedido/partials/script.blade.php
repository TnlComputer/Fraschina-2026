<script>
(function () {
  const alta = @json($modo === 'alta');
  const selCliente = document.getElementById('cliente_id');
  const detalle = document.querySelector('#detalleTable tbody');
  const $ = id => document.getElementById(id);
  let productos = [];
  let tareas = [];
  let consulta = 0;

  const clienteId = () => alta ? selCliente.value : @json((string) $cliente);
  const esc = t => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  // Misma regla que productoCDA::porcentajeIva() y calcularTotalLinea() en el servidor
  const ivaDe = iva => parseFloat(String(iva ?? '').replace(',', '.')) === 10.5 ? 10.5 : 21;
  const pesos = n => '$ ' + (Number(n) || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const totalLinea = (precio, cantidad, iva) => Math.round((parseFloat(precio) || 0) * (parseFloat(cantidad) || 0) * (1 + iva / 100) * 100) / 100;
  const esProducto = () => $('tipo').value === 'P';

  function aviso(texto, clase) {
    $('item_aviso').className = 'small mb-2 ' + (clase || 'text-muted');
    $('item_aviso').textContent = texto || '';
  }

  // Productos de la lista del cliente y tareas
  async function cargarLista() {
    const id = clienteId();
    const esta = ++consulta;   // si se cambia de cliente antes de que responda, se descarta
    productos = []; tareas = [];
    llenarSelect();
    if (!id) { aviso('Seleccione un cliente.'); return; }
    aviso('Cargando…');
    try {
      const r = await fetch(`/distribucion/${id}/productos-tareas`, { headers: { Accept: 'application/json' } });
      if (!r.ok) throw new Error(r.status);
      const datos = await r.json();
      if (esta !== consulta) return;
      productos = datos.productos;
      tareas = datos.tareas;
      llenarSelect();
      aviso(productos.length ? '' : 'El cliente todavía no tiene productos en su lista: cárguelos con «Producto nuevo».');
    } catch (e) {
      if (esta === consulta) aviso('No se pudo cargar la lista de productos. Vuelva a intentar.', 'text-danger');
    }
  }

  function llenarSelect() {
    const p = esProducto();
    $('item_id').innerHTML = '<option value="">Seleccione</option>' + (p
      ? productos.map((x, i) => `<option value="${i}">${esc(x.nombre)}</option>`)
      : tareas.map((x, i) => `<option value="${i}">${esc(x.tarea)}</option>`)).join('');
    document.querySelectorAll('[data-solo-producto]').forEach(c => c.classList.toggle('d-none', !p));
    document.querySelectorAll('[data-solo-tarea]').forEach(c => c.classList.toggle('d-none', p));
    $('item_precio').value = '';
  }

  // Al elegir el producto se completa el precio de la lista del cliente (se puede cambiar)
  function elegido() {
    if (!esProducto()) return;
    const p = productos[$('item_id').value];
    $('item_precio').value = p ? (p.precio ?? '') : '';
    if (p) $('item_cantidad').focus();
  }

  function agregarItem() {
    const sel = $('item_id');
    if (sel.value === '') { sel.focus(); alert(esProducto() ? 'Seleccione un producto.' : 'Seleccione una tarea.'); return; }
    esProducto() ? agregarProducto(productos[sel.value]) : agregarTarea(tareas[sel.value]);
  }

  function agregarProducto(p) {
    const precio = $('item_precio').value, cantidad = Number($('item_cantidad').value);
    if (precio === '' || Number(precio) < 0) { $('item_precio').focus(); alert('Ingrese el precio.'); return; }
    if (!Number.isInteger(cantidad) || cantidad < 1) { $('item_cantidad').focus(); alert('Ingrese la cantidad (número entero).'); return; }
    const n = alta
      ? { id: 'productos', precio: 'precios', cantidad: 'cantidades', flag: 'flag', sc: 'sin_cargo', retirar: 'retirar' }
      : { id: 'new_productos', precio: 'new_precios', cantidad: 'new_cantidades', flag: 'new_flag', sc: 'new_sin_cargo', retirar: 'new_retirar' };
    // Flag, sin cargo y retirar se tildan en la línea del detalle
    const marca = nombre => `<td class="text-center"><input type="hidden" name="${nombre}[]" value="0"><input type="checkbox" data-marca></td>`;
    const tr = document.createElement('tr');
    tr.className = 'producto-row';
    tr.dataset.iva = ivaDe(p.ivacda);
    tr.innerHTML = `
      <td>Producto</td>
      <td>${esc(p.nombre)}
        <input type="hidden" name="${n.id}[]" value="${p.producto_id}">
        ${alta ? '<input type="hidden" name="tipos[]" value="P"><input type="hidden" name="detalles[]" value="">' : ''}
      </td>
      <td><input type="number" step="0.01" min="0" name="${n.precio}[]" value="${esc(precio)}" class="form-control" required></td>
      <td><input type="number" min="0" name="${n.cantidad}[]" value="${cantidad}" class="form-control" required></td>
      ${marca(n.flag)}${marca(n.sc)}${marca(n.retirar)}
      <td class="linea-total"></td>
      <td><button type="button" class="btn btn-danger remove-row">X</button></td>`;
    detalle.appendChild(tr);
    $('item_id').value = $('item_precio').value = $('item_cantidad').value = '';
    $('item_id').focus();
    actualizarTotales();
  }

  function agregarTarea(t) {
    const tr = document.createElement('tr');
    tr.className = 'tarea-row';
    tr.innerHTML = `
      <td>Tarea</td>
      <td>${esc(t.tarea)}
        <input type="text" name="${alta ? 'detalles' : 'new_tarea_detalles'}[]" value="${esc($('item_detalle').value)}" class="form-control form-control-sm" placeholder="Detalle">
        ${alta
          ? `<input type="hidden" name="productos[]" value="${t.id}"><input type="hidden" name="tipos[]" value="T">
             <input type="hidden" name="precios[]" value=""><input type="hidden" name="cantidades[]" value="">
             <input type="hidden" name="flag[]" value="0"><input type="hidden" name="sin_cargo[]" value="0"><input type="hidden" name="retirar[]" value="0">`
          : `<input type="hidden" name="new_tareas[]" value="${t.id}">`}
      </td>
      <td></td><td></td><td></td><td></td><td></td><td></td>
      <td><button type="button" class="btn btn-danger remove-row">X</button></td>`;
    detalle.appendChild(tr);
    $('item_id').value = $('item_detalle').value = '';
  }

  // En el catálogo del modal, los productos que el cliente ya tiene van en rojo y no se pueden elegir
  function marcarCatalogo() {
    const sel = $('catalogo_id');
    if (!sel) return;
    const ya = new Set(productos.map(p => String(p.producto_id)));
    const leyenda = ' (ya está en su lista)';
    sel.querySelectorAll('option[value]:not([value=""])').forEach(op => {
      op.dataset.nombre ??= op.textContent;
      const tiene = ya.has(op.value);
      op.disabled = tiene;
      op.textContent = op.dataset.nombre + (tiene ? leyenda : '');
      op.classList.toggle('text-danger', tiene);
    });
    const ts = sel.tomselect;
    if (!ts) return;
    if (!ts.marcaRoja) {
      ts.marcaRoja = true;
      ts.settings.render.option = (d, escape) => `<div class="${d.disabled ? 'text-danger' : ''}">${escape(d.text)}</div>`;
    }
    Object.keys(ts.options).forEach(v => {
      if (v === '') return;
      const op = sel.querySelector(`option[value="${CSS.escape(v)}"]`);
      ts.updateOption(v, { ...ts.options[v], value: v, text: op ? op.textContent : ts.options[v].text, disabled: ya.has(v) });
    });
    if (ya.has(String(ts.getValue()))) ts.clear();
    ts.clearCache();
  }

  function mostrarCrear() {
    const crear = $('catalogo_crear').checked;
    $('catalogo_existente').classList.toggle('d-none', crear);
    document.querySelectorAll('[data-catalogo-nuevo]').forEach(c => c.classList.toggle('d-none', !crear));
  }

  // Alta del producto en la lista del cliente; queda elegido en la fila con su precio
  async function agregarAlCliente() {
    const error = $('catalogo_error'), sel = $('catalogo_id'), boton = $('catalogo_agregar');
    if (boton.disabled) return;
    error.textContent = '';
    if (!clienteId()) { error.textContent = 'Primero seleccione el cliente.'; return; }
    const crear = $('catalogo_crear').checked;
    if (crear && (!$('catalogo_nombre').value.trim() || !$('catalogo_iva').value)) { error.textContent = 'Ingrese el nombre y el IVA del producto nuevo.'; return; }
    if ((!crear && !sel.value) || $('catalogo_precio').value === '') { error.textContent = 'Seleccione el producto e ingrese el precio.'; return; }
    boton.disabled = true;
    try {
      const r = await fetch(@json(route('distribucion_producto.store', [], false)), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
        body: JSON.stringify({
          distribucion_id: clienteId(),
          ...(crear ? { producto_nuevo: $('catalogo_nombre').value.trim(), ivacda: $('catalogo_iva').value } : { producto_id: sel.value }),
          precio: $('catalogo_precio').value, fecha: $('catalogo_fecha').value,
        }),
      });
      const d = await r.json().catch(() => ({}));
      if (!r.ok) {
        error.textContent = d.errors ? Object.values(d.errors).flat().join(' ') : (d.message || 'No se pudo agregar el producto.');
        return;
      }
      if (sel.tomselect) sel.tomselect.clear(); else sel.value = '';
      $('catalogo_precio').value = $('catalogo_nombre').value = $('catalogo_iva').value = '';
      $('catalogo_crear').checked = false;
      mostrarCrear();
      $('tipo').value = 'P';
      await cargarLista();
      const i = productos.findIndex(p => String(p.producto_id) === String(d.producto_id));
      const elegir = () => { if (i >= 0) { $('item_id').value = i; elegido(); } };
      // Al cerrarse, el modal devuelve el foco al botón: el producto se elige después
      if (window.jQuery) jQuery('#modalProductoNuevo').one('hidden.bs.modal', () => setTimeout(elegir, 0)).modal('hide');
      else elegir();
    } catch (e) {
      error.textContent = 'No se pudo agregar el producto: revise la conexión.';
    } finally {
      boton.disabled = false;
    }
  }

  function actualizarTotales() {
    let total = 0;
    detalle.querySelectorAll('.producto-row').forEach(function (tr) {
      const precio = tr.querySelector('input[name$="precios[]"]').value;
      const cantidad = tr.querySelector('input[name$="cantidades[]"]').value;
      const t = totalLinea(precio, cantidad, parseFloat(tr.dataset.iva) || 21);
      tr.querySelector('.linea-total').textContent = pesos(t);
      total += t;
    });
    $('total-pedido').textContent = pesos(total);
  }

  $('tipo').addEventListener('change', llenarSelect);
  $('item_id').addEventListener('change', elegido);
  $('item_agregar').addEventListener('click', agregarItem);
  $('catalogo_agregar')?.addEventListener('click', agregarAlCliente);
  $('catalogo_crear')?.addEventListener('change', mostrarCrear);
  ['catalogo_nombre', 'catalogo_precio', 'catalogo_fecha'].forEach(id => $(id)?.addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); agregarAlCliente(); }
  }));
  if (window.jQuery) {
    jQuery('#modalProductoNuevo').on('show.bs.modal', marcarCatalogo);
    jQuery('#modalProductoNuevo').on('shown.bs.modal', function () {
      $('catalogo_error').textContent = clienteId() ? '' : 'Primero seleccione el cliente.';
      const sel = $('catalogo_id');
      $('catalogo_crear').checked ? $('catalogo_nombre').focus() : (sel.tomselect ? sel.tomselect.focus() : sel.focus());
    });
  }
  // Enter en los campos de la fila agrega el ítem (no envía el pedido)
  $('agregarItem').addEventListener('keydown', e => {
    if (e.key === 'Enter' && e.target.matches('input')) { e.preventDefault(); agregarItem(); }
  });
  detalle.addEventListener('click', e => {
    if (e.target.closest('.remove-row')) { e.target.closest('tr').remove(); actualizarTotales(); }
  });
  detalle.addEventListener('input', actualizarTotales);
  detalle.addEventListener('change', e => {
    if (e.target.matches('[data-marca]')) e.target.previousElementSibling.value = e.target.checked ? 1 : 0;
  });

  if (alta) {
    selCliente.addEventListener('change', function () {
      detalle.innerHTML = '';   // los productos y precios son de cada cliente
      actualizarTotales();
      cargarLista();
    });
    $('pedido-form').addEventListener('submit', function (e) {
      if (!detalle.rows.length) { e.preventDefault(); alert('Agregue al menos un producto o una tarea.'); }
    });
  }
  actualizarTotales();
  cargarLista();
})();
</script>
