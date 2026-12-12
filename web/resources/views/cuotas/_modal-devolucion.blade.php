<div class="modal fade" id="modal-devolucion" tabindex="-1" aria-labelledby="titulo-modal-devolucion" aria-hidden="true" data-modal-accion>
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="#">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="titulo-modal-devolucion" data-modal-titulo>Registrar devolución</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="devolucion-fecha">Fecha de la devolución</label>
                    <input type="date" class="form-control" id="devolucion-fecha" name="fecha" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                </div>
                <label class="form-label" for="devolucion-motivo">Motivo</label>
                <select class="form-select" id="devolucion-motivo" name="motivo" required>
                    @foreach (\App\Models\ReciboCuota::MOTIVOS_DEVOLUCION as $codigo => $motivo)
                        <option value="{{ $codigo }}">{{ $motivo }}{{ $codigo !== 'OTRO' ? ' ('.$codigo.')' : '' }}</option>
                    @endforeach
                </select>
                <div class="form-text">El código viene en el aviso de devolución del banco.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-danger"><i class="bi bi-arrow-return-left me-1"></i> Registrar devolución</button>
            </div>
        </form>
    </div>
</div>
