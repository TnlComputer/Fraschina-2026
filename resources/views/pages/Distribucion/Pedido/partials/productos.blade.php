{{-- Agregar producto o tarea: el producto sale de la lista del cliente y trae su precio --}}
<h4 class="mt-3">Agregar Producto o Tarea</h4>
<div class="form-row align-items-end mb-3" id="agregarItem">
  <div class="col-md-2 mb-2">
    <label for="tipo" class="mb-0">Tipo:</label>
    <select id="tipo" class="form-control">
      <option value="P">Producto</option>
      <option value="T">Tarea</option>
    </select>
  </div>
  <div class="col-md-4 mb-2">
    <label for="item_id" class="mb-0">Producto/Tarea:</label>
    <div class="input-group">
      <select id="item_id" class="form-control">
        <option value="">Seleccione</option>
      </select>
      @can('permiso_11')
      <div class="input-group-append" data-solo-producto>
        <button type="button" class="btn btn-outline-primary" data-toggle="modal" data-target="#modalProductoNuevo"
          title="Producto nuevo para este cliente" aria-label="Producto nuevo para este cliente">
          <i class="fas fa-cart-plus"></i>
        </button>
      </div>
      @endcan
    </div>
  </div>
  <div class="col-6 col-md-2 mb-2" data-solo-producto>
    <label for="item_precio" class="mb-0">Precio:</label>
    <input type="number" step="0.01" min="0" id="item_precio" class="form-control" placeholder="Precio">
  </div>
  <div class="col-6 col-md-2 mb-2" data-solo-producto>
    <label for="item_cantidad" class="mb-0">Cantidad:</label>
    <input type="number" min="1" step="1" id="item_cantidad" class="form-control" placeholder="Cantidad">
  </div>
  <div class="col-md-4 mb-2 d-none" data-solo-tarea>
    <label for="item_detalle" class="mb-0">Detalle:</label>
    <input type="text" id="item_detalle" class="form-control">
  </div>
  <div class="col-md-2 mb-2">
    <button type="button" id="item_agregar" class="btn btn-success btn-block">Agregar</button>
  </div>
</div>
<div id="item_aviso" class="text-muted small mb-2" role="status"></div>

@can('permiso_11')
{{-- Alta de un producto en la lista del cliente, sin salir del pedido --}}
<div class="modal fade" id="modalProductoNuevo" tabindex="-1" role="dialog" aria-labelledby="modalProductoNuevoTitulo" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalProductoNuevoTitulo">Producto nuevo para el cliente</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="custom-control custom-checkbox mb-2">
          <input type="checkbox" class="custom-control-input" id="catalogo_crear">
          <label class="custom-control-label font-weight-normal" for="catalogo_crear">No está en el catálogo: crear producto nuevo</label>
        </div>
        <div class="form-row">
          <div class="col-12 mb-2" id="catalogo_existente">
            <label for="catalogo_id" class="mb-0">Producto</label>
            <select id="catalogo_id" class="form-control" data-buscador>
              <option value="">Seleccione un producto</option>
              @foreach ($catalogo as $p)
              <option value="{{ $p->id }}">{{ $p->nombre() }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-8 mb-2 d-none" data-catalogo-nuevo>
            <label for="catalogo_nombre" class="mb-0">Producto nuevo</label>
            <input type="text" maxlength="150" id="catalogo_nombre" class="form-control">
          </div>
          <div class="col-4 mb-2 d-none" data-catalogo-nuevo>
            <label for="catalogo_iva" class="mb-0">IVA</label>
            <select id="catalogo_iva" class="form-control">
              <option value="">Seleccione</option>
              <option value="10.5">10,5 %</option>
              <option value="21">21 %</option>
            </select>
          </div>
          <div class="col-6 mb-2">
            <label for="catalogo_precio" class="mb-0">Precio</label>
            <input type="number" step="0.01" min="0" id="catalogo_precio" class="form-control">
          </div>
          <div class="col-6 mb-2">
            <label for="catalogo_fecha" class="mb-0">Fecha cotización</label>
            <input type="date" id="catalogo_fecha" class="form-control" value="{{ now()->toDateString() }}">
          </div>
        </div>
        <div id="catalogo_error" class="text-danger small" role="alert"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
        <button type="button" id="catalogo_agregar" class="btn btn-primary">Agregar a la lista</button>
      </div>
    </div>
  </div>
</div>
@endcan
