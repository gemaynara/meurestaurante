@extends('layouts.admin')
@section('content')
    <div class="content-wrapper">
        <div class="row">
            <div class="col-lg-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Lista de Pedidos</h4>
                        @include('layouts.partials.alerts')
                        <p class="card-description float-right">
                            <a href="{{route('pedidos.pedido-manual')}}" type="button"
                               class="btn btn-dark btn-rounded btn-fw">Novo Pedido</a>
                        </p>
                        <div class="table-responsive table-striped">
                            <table class="table table-bordered dt-desc">
                                <thead>
                                <tr>
                                    <th>#ID</th>
                                    <th>Número Pedido</th>
                                    <th>Tipo</th>
                                    <th>Data</th>
                                    <th>Situação</th>
                                    <th>Ações</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($pedidos as $p)
                                    <tr>
                                        <td>{{$p->id}}</td>
                                        <td>{{$p->numero_pedido}}</td>
                                        <td><label class="badge badge-success">{{\App\Helpers\Helper::getTypeOrder($p->tipo_pedido)}}</label></td>
                                        <td>{{\Carbon\Carbon::parse($p->created_at)->format('d/m/Y')}}</td>
                                        <td><label class="badge badge-info">{{$p->status_pedido}}</label></td>
                                        <td>
                                            <a type="button" href="{{route('movimentacao.pagar-pedido', $p->id)}}"
                                               class="btn btn-outline-secondary btn-rounded btn-icon btn-sm">
                                                <i class="ti-eye text-primary"></i>
                                            </a>
                                        </td>
                                    </tr>

                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection
