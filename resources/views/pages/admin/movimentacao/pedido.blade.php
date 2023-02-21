@extends('layouts.admin')
@section('content')
    <div class="content-wrapper">
        <div class="row">
            @include('layouts.partials.alerts')
            <div class="col-md-8">
                <div class="card px-2">
                    <div class="card-body">
                        <div class="container-fluid">
                            <h3 class="text-right my-5">Pedido #{{$pedido->numero_pedido}}</h3>

                            <h3 class="text-right my-5">
                                {{!is_null($pedido->mesas) ? 'Mesa: '.$pedido->mesas->codigo: ''}}
                                {{!is_null($pedido->nome) ? 'Cliente: '.$pedido->nome: ''}}</h3>
                            <hr>
                        </div>
                        <div class="container-fluid d-flex justify-content-between">
                            <div class="col-lg-6 ps-0">
                                <p class="mt-6 mb-2"><b>Situação Pedido:</b> {{$pedido->status_pedido}}</p>
                                <p class="mt-6 mb-2"><b>Tipo
                                        Pedido:</b> {{\App\Helpers\Helper::getTypeOrder($pedido->tipo_pedido)}}</p>
                            </div>
                            <div class="col-lg-6 pr-0">
                                {{--                                                                <p class="mt-5 mb-2 text-right"><b>Invoice to</b></p>--}}
                                <p class="text-right">Data
                                    Pedido: {{\Carbon\Carbon::parse($pedido->created_at)->format('d/m/Y H:i:s')}}</p>
                                <p class="text-right">Data Ult.
                                    Alteração: {{\Carbon\Carbon::parse($pedido->updated_at)->format('d/m/Y H:i:s')}}</p>
                            </div>
                        </div>
                        <div class="container-fluid d-flex justify-content-between">
                            {{--                                                    <div class="col-lg-3 ps-0">--}}
                            {{--                                                        <p class="mb-0 mt-5">Data: {{\Carbon\Carbon::parse($pedido->created_at)->format('d/m/Y H:i:s')}}</p>--}}
                            {{--                                                        <p>Due Date : 25th Jan 2017</p>--}}
                            {{--                                                    </div>--}}
                        </div>
                        <div class="container-fluid mt-5 d-flex justify-content-center w-100">
                            <div class="table-responsive w-100">
                                <table class="table table-sm">
                                    <thead>
                                    <tr class="bg-dark text-white">
                                        <th>Descrição</th>
                                        <th>Qnt.</th>
                                        <th>Vl. Unitário</th>
                                        <th>Total</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($pedido->detalhes as $det)
                                        <tr class="text-right">
                                            <td class="text-left">{{$det->cardapio->nome}}<br>
                                                @foreach($det->adicionais as $adc)
                                                    <span class="mb-0 text-muted text-small">- {{$adc->adicionalPedido->nome}} - @money($adc->subtotal)</span>
                                                    <br>
                                                @endforeach
                                                <span class="mb-0 text-muted text-small">@if(!empty($det->observacoes))
                                                        Obs.{{$det->observacoes}}@endif</span>

                                            </td>
                                            <td>{{$det->quantidade}}</td>
                                            <td>@money($det->valor_unitario)</td>
                                            <td>@money($det->valor_subtotal)</td>
                                        </tr>

                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="container-fluid mt-5 w-100">
                            <p class="text-right mb-2">Subtotal: @money($pedido->subtotal+$pedido->adicionais)</p>
                            <p class="text-right">Taxa ({{(int)app('restaurante')['parametros']['gorjeta']}}%) :
                                @money($pedido->taxa)</p>
                            <h4 class="text-right mb-5">Total : @money($pedido->total)</h4>
                            <hr>

                            <p class="text-right mb-2">Número de Pessoas:{{$pedido->numero_pessoas}}</p>
                            <p class="text-right">Valor por Pessoa: @money($pedido->total/$pedido->numero_pessoas)</p>
                            <hr>
                        </div>
                        <div class="container-fluid w-100">
                            <a href="{{\Illuminate\Support\Facades\URL::previous()}}"
                               class="btn btn-success float-right mt-4"><i
                                    class="ti-arrow-circle-left me-1"></i>Voltar</a>
                            <a href="{{route('pedidos.cupom', ['id'=>$pedido->numero_pedido])}}" target="_blank"
                               class="btn btn-primary float-right mt-4 ms-2"><i class="ti-printer me-1"></i>Imprimir
                                Cupom</a>


                            {{--                            <a href="#" class="btn btn-warning float-right mt-4"><i class="ti-money me-1"></i>Ir para Pagamento</a>--}}

                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card px-2">
                    <div class="card-body">
                        <div class="container-fluid">
                            <h3 class="text-right my-5">Histórico de Pagamento</h3>
                            <hr>
                        </div>
                        <div class="card-body">
                            <ul class="bullet-line-list">
                                <?php $saldo_pago = 0.00 ?>
                                @foreach($movimentacoes as $mov)
                                    <li>
                                        <h6>@money($mov->valor_pago)
                                            <label
                                                class="badge badge-success float-right pl-3">{{$mov->forma_pagamento}}</label>

                                        </h6>
                                        <p class="text-muted mb-4">
                                            <i class="ti-time"></i>
                                            {{$mov->created_at->longRelativeDiffForHumans(now())}}
                                        </p>
                                    </li>
                                    <?php $saldo_pago += $mov->valor_pago ?>
                                @endforeach
                            </ul>
                        </div>

                        <div class="container-fluid mt-3 w-100">
                            <p class="text-right mb-2">Subtotal: @money($pedido->subtotal+$pedido->adicionais)</p>
                            <p class="text-right">Taxa ({{(int)app('restaurante')['parametros']['gorjeta']}}%) :
                                @money($pedido->taxa)</p>
                            <h4 class="text-right mb-5">Total : @money($pedido->total)</h4>
                            <hr>
                            @if($pedido->status_pedido == 'Pedido Finalizado')
                                <h4 class="text-right text-success font-weight-bold">Total Pago:
                                    @money($saldo_pago)</h4>
                                <h4 class="text-right text-success font-weight-bold">Troco:
                                    @money($saldo_pago-$pedido->total)</h4>
                            @else
                                <h4 class="text-right text-danger font-weight-bold mb-5">Saldo:
                                    @money($pedido->total-$saldo_pago)</h4>
                            @endif
                        </div>
                        <div class="container-fluid w-100">
                            <a href="{{route('pedidos.comanda', ['id'=>$pedido->numero_pedido])}}" target="_blank"
                               class="btn btn-primary float-right mt-4 ms-2"><i class="ti-printer me-1"></i>Imprimir
                                Comanda</a>


                            <button type="button" class="btn btn-success float-right mt-4"
                                    data-bs-toggle="modal"
                                    {{((!$existeCaixa) || ($pedido->status_pedido == 'Pedido Cancelado' || $pedido->status_pedido == 'Pedido Finalizado')) ? 'disabled': ''}}
                                    data-bs-target="#modal-pagamento"><i class="ti-money me-1"></i>Realizar
                                Pagamento
                            </button>
                            @include('pages.admin.movimentacao.modal-pagamento')

                            <div class="mt-1" @if($existeCaixa) style="display: none" @endif>
                                <div class="alert alert-danger" role="alert">
                                    Não é possível realizar movimentações com o caixa fechado.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script src="{{asset('/js/JSPrintManager.js')}}"></script>
    <script src="{{asset('/js/html2canvas.min.js')}}"></script>
    <script>
        $(document).ready(function (e) {
            // e.preventDefault()
            const url_cupom = "{{route('pedidos.cupom', ['id'=>$pedido->numero_pedido])}}"
            const url_comanda = "{{route('pedidos.comanda', ['id'=>$pedido->numero_pedido])}}"
            const status = "{{$pedido->status_pedido}}";
            if (status === "Pedido Finalizado") {
                Swal.fire({
                    icon: "question",
                    title: "Você tem certeza?",
                    text: `Que deseja imprimir a comanda e o cupom não fiscal?`,
                    showDenyButton: true,
                    showCancelButton: false,
                    confirmButtonText: 'Sim',
                    denyButtonText: `Não`,
                    showLoaderOnConfirm: true,
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Não entendi nada do que rolou aqui
                        JSPM.JSPrintManager.auto_reconnect = true;
                        JSPM.JSPrintManager.start();
                        JSPM.JSPrintManager.WS.onStatusChanged = function () {
                            if (jspmWSStatus()) {
                                //get client installed printers
                                JSPM.JSPrintManager.getPrinters().then(function (myPrinters) {
                                    var options = '';
                                    for (var i = 0; i < myPrinters.length; i++) {
                                        options += '<option>' + myPrinters[i] + '</option>';
                                    }
                                    $('#installedPrinterName').html(options);
                                });
                            }
                        };

                        //Check JSPM WebSocket status
                        function jspmWSStatus() {
                            if (JSPM.JSPrintManager.websocket_status == JSPM.WSStatus.Open)
                                return true;
                            else if (JSPM.JSPrintManager.websocket_status == JSPM.WSStatus.Closed) {
                                alert('JSPrintManager (JSPM) is not installed or not running! Download JSPM Client App from https://neodynamic.com/downloads/jspm');
                                return false;
                            } else if (JSPM.JSPrintManager.websocket_status == JSPM.WSStatus.Blocked) {
                                alert('JSPM has blocked this website!');
                                return false;
                            }
                        }

                        //Do printing...
                        function print(o) {
                            if (jspmWSStatus()) {
                                //generate an image of HTML content through html2canvas utility
                                html2canvas(document.getElementById('card'), {scale: 5}).then(function (canvas) {

                                    //Create a ClientPrintJob
                                    var cpj = new JSPM.ClientPrintJob();
                                    //Set Printer type (Refer to the help, there many of them!)
                                    if ($('#useDefaultPrinter').prop('checked')) {
                                        cpj.clientPrinter = new JSPM.DefaultPrinter();
                                    } else {
                                        cpj.clientPrinter = new JSPM.InstalledPrinter($('#installedPrinterName').val());
                                    }
                                    //Set content to print...
                                    var b64Prefix = "data:image/png;base64,";
                                    var imgBase64DataUri = canvas.toDataURL("image/png");
                                    var imgBase64Content = imgBase64DataUri.substring(b64Prefix.length, imgBase64DataUri.length);

                                    var myImageFile = new JSPM.PrintFile(imgBase64Content, JSPM.FileSourceType.Base64, 'myFileToPrint.png', 1);
                                    //add file to print job
                                    cpj.files.push(myImageFile);

                                    //Send print job to printer!
                                    cpj.sendToClient();


                                });
                            }
                        }

                        //------------------------ /PRINT ------------------------------


                        let iframe = document.createElement('iframe');
                        iframe.src = url_cupom;
                        iframe.onload = function (e) {
                            // note: this assumes html2canvas v5+
                            html2canvas(iframe.contentDocument.documentElement, {scale: 5}).then(function (canvas) {


                                document.body.removeChild(iframe);

                                // ---------------------- printing canvas ----------------------------
                                var cpj = new JSPM.ClientPrintJob();

                                cpj.clientPrinter = new JSPM.DefaultPrinter();

                                var b64Prefix = "data:image/png;base64,";
                                var imgBase64DataUri = canvas.toDataURL("image/png");
                                var imgBase64Content = imgBase64DataUri.substring(b64Prefix.length, imgBase64DataUri.length);

                                var myImageFile = new JSPM.PrintFile(imgBase64Content, JSPM.FileSourceType.Base64, 'cupom.png', 1);
                                //add file to print job
                                cpj.files.push(myImageFile);

                                //Send print job to printer!
                                cpj.sendToClient();

                                // ---------------------- /printing canvas ----------------------------

                            });
                        }
                        // just to hide the iframe
                        iframe.style.cssText = 'position: absolute; opacity:0; z-index: -9999';
                        document.body.appendChild(iframe);



                        let iframe2 = document.createElement('iframe');
                        iframe2.src = url_comanda;
                        iframe2.onload = function (e) {
                            // note: this assumes html2canvas v5+
                            html2canvas(iframe2.contentDocument.documentElement, {scale: 5}).then(function (canvas) {


                                document.body.removeChild(iframe2);

                                // ---------------------- printing canvas ----------------------------
                                var cpj = new JSPM.ClientPrintJob();

                                cpj.clientPrinter = new JSPM.DefaultPrinter();

                                var b64Prefix = "data:image/png;base64,";
                                var imgBase64DataUri = canvas.toDataURL("image/png");
                                var imgBase64Content = imgBase64DataUri.substring(b64Prefix.length, imgBase64DataUri.length);

                                var myImageFile = new JSPM.PrintFile(imgBase64Content, JSPM.FileSourceType.Base64, 'comanda.png', 1);
                                //add file to print job
                                cpj.files.push(myImageFile);

                                //Send print job to printer!
                                cpj.sendToClient();

                                // ---------------------- /printing canvas ----------------------------

                            });
                        }
                        // just to hide the iframe
                        iframe2.style.cssText = 'position: absolute; opacity:0; z-index: -9999';
                        document.body.appendChild(iframe2);

                        // Swal.fire(
                        //     "Sucesso!",
                        //     'O registro foi excluído com sucesso!',
                        //     'success'
                        // )
                    }
                    // Swal.fire(
                    //     "Oops!",
                    //     'Ocorreu um erro!',
                    //     'error'
                    // )
                })
            }

        })
    </script>
@endpush
