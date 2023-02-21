<div class="modal fade" id="modal-enviar-pedido-manual" tabindex="-1" aria-labelledby="ModalLabel" aria-hidden="true"
     style="display: none;">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ModalLabel">Enviar Pedido</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form action="{{route('pedidos.enviar-pedido')}}" method="post">
                @method('post')
                @csrf
                <input type="hidden" name="numero_pedido" value="{{$pedido->numero_pedido}}"/>
                <input type="hidden" name="redirect" value="true">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="recipient-name" class="col-form-label">Nome do Cliente:</label>
                        <input type="text" class="form-control" name="nome" required>
                    </div>

                    <div class="form-group">
                        <label for="recipient-name" class="col-form-label">Tipo de Pedido:</label>
                        <select class="form-control" name="tipo_pedido" required>
                            <option value="">Selecione</option>
                            <option value="balcao">Balcão</option>
                            <option value="retirada">Retirada</option>
                        </select>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Enviar Pedido</button>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Fechar</button>
                </div>
            </form>


        </div>
    </div>
</div>

