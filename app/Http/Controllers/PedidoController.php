<?php

namespace App\Http\Controllers;

use App\Helpers\Helper;
use App\Http\Services\CardapioService;
use App\Http\Services\ControleCaixaService;
use App\Http\Services\PedidoService;
use App\Models\Cardapio;
use App\Models\CategoriaCardapio;
use App\Models\Mesa;
use App\Models\Movimentacao;
use App\Models\Pedido;
use App\Models\Produto;
use App\Models\ProdutosPedido;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PedidoController extends Controller
{
    public function listaMesas()
    {
        $mesas = Mesa::query()
            ->with('pedido')
            ->select('mesas.*')
            ->groupBy('mesas.id')
            ->orderBy('codigo')->get();

        return view('pages.admin.pedidos.lista-mesas', compact('mesas'));
    }

    public function pedidoManual()
    {
        $empresa = auth()->user()->empresa->id;
        $data['empresa_id'] = auth()->user()->empresa->id;
        $pedido = PedidoService::createPedidoDireto($data);
        $pedido = PedidoService::getPedidoMesa($pedido->numero_pedido);

        $categorias = CategoriaCardapio::where('empresa_id', $empresa)->get();

        $cardapio = Cardapio::with('categoriasCardapio')
            ->where('empresa_id', $empresa);

        $produtos = $cardapio->get();

        return redirect()->to('pedidos/pedido-direto/' . $pedido->numero_pedido);
//        return view('pages.admin.pedidos.pedido-manual', compact('produtos','pedido', 'cardapio'));
    }

    public function listaPedidosBalcao()
    {
        $pedidos = Pedido::with('mesas')
            ->whereIn('tipo_pedido', ['balcao', 'retirada'])
            ->orderByDesc('id')
            ->get();

        return view('pages.admin.pedidos.lista-pedidos-manual', compact('pedidos'));
    }

    public function pedidoDireto($id)
    {
        $empresa = auth()->user()->empresa->id;
        $categorias = CategoriaCardapio::where('empresa_id', $empresa)->get();

        $cardapio = Cardapio::with('categoriasCardapio')
            ->where('empresa_id', $empresa);

        $produtos = $cardapio->get();

        $pedido = PedidoService::getPedidoMesa($id);

        return view('pages.admin.pedidos.pedido-manual', compact('categorias', 'produtos', 'pedido'));
    }

    public function abrirComanda(Request $request)
    {
        try {
            $data = $request->except('_token');

            $data['empresa_id'] = auth()->user()->empresa->id;
            $pedido = PedidoService::createPedidoDireto($data);
            $pedido = PedidoService::getPedidoMesa($pedido->numero_pedido);

            Mesa::where('id', $pedido->mesas->id)
                ->where('empresa_id', $data['empresa_id'])
                ->update(['situacao' => 'Comanda Aberta']);

            return redirect()->to('cardapio/ver-cardapio/' . $pedido->numero_pedido);
        } catch (\Exception $e) {
            Log::info('Ocorreu um erro: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Ocorreu um erro');
        }
    }


    public function addItem(Request $request)
    {
        try {
            DB::beginTransaction();
            $data = $request->except('_token');
            $data['empresa_id'] = auth()->user()->empresa->id;
            $pedido = PedidoService::getPedidoMesa($data['numero_pedido']);
            $data['pedido_id'] = $pedido->id;

            CardapioService::addItem($data);

            $pedido->update(['status_pedido' => 'Comanda aberta']);
//            $pedido->mesas?->update(['situacao' => 'Comanda Aberta']);

            $categorias = CategoriaCardapio::where('empresa_id', $data['empresa_id'])->get();

            $cardapio = Cardapio::with('categoriasCardapio')
                ->where('empresa_id', $data['empresa_id']);

            $produtos = $cardapio->get();
            DB::commit();
            return redirect()->back()->with('success', 'Produto Inserido com sucesso')
                ->with('pedido', $pedido)->with('categorias', $categorias)
                ->with('produtos', $produtos);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::info('Ocorreu um erro: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Ocorreu um erro ao inserir.');
        }
    }

    public function editItem(Request $request)
    {
        try {
            DB::beginTransaction();
            $data = $request->except('_token');
            $data['empresa_id'] = auth()->user()->empresa->id;
            $pedido = PedidoService::getPedidoMesa($data['numero_pedido']);
            $data['pedido_id'] = $pedido->id;
            CardapioService::editItem($data);

            $pedido = PedidoService::getPedidoMesa($pedido->numero_pedido);
            $categorias = CategoriaCardapio::where('empresa_id', $data['empresa_id'])->get();

            $cardapio = Cardapio::with('categoriasCardapio')
                ->where('empresa_id', $data['empresa_id']);

            $produtos = $cardapio->get();
            DB::commit();
            return redirect()->back()->with('success', 'Produto Alterado  com sucesso')
                ->with('pedido', $pedido)->with('categorias', $categorias)
                ->with('produtos', $produtos);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::info('Ocorreu um erro: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Ocorreu um erro ao inserir.');
        }
    }

    public function removeItem($id)
    {
        try {
            DB::beginTransaction();
            $produto = ProdutosPedido::query()->with('adicionais')->find($id);

            $adicionais = $produto->adicionais->sum('subtotal');
            $valorProduto = $produto->valor_subtotal;

            $pedido = Pedido::where('id', $produto->pedido_id)
                ->first();

            $vlSubtotal = $pedido->subtotal;
            $vlAdicionais = $pedido->adicionais;

            $valor = ($vlSubtotal + $vlAdicionais) - ($valorProduto + $adicionais);
            $vlTaxa = Helper::getAmountTaxa($valor);
            $total = (double)($valor) + (double)$vlTaxa;


            $pedido->update([
                'subtotal' => DB::raw('subtotal-' . $valorProduto),
                'adicionais' => DB::raw('adicionais-' . $adicionais),
                'taxa' => $vlTaxa,
                'total' => $total
            ]);

            $produto->adicionais()->delete();
            $produto->delete();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::info('Ocorreu um erro: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Ocorreu um erro ao inserir.');
        }
    }

    public function enviarPedido(Request $request)
    {
        try {
            DB::beginTransaction();
            $data = $request->except('_token', 'redirect', '_method');

            $data['empresa_id'] = auth()->user()->empresa->id;

            $pedido = Pedido::query()->with('detalhes', 'mesas')
                ->where('numero_pedido', $data['numero_pedido'])
                ->first();

            $pedido->update([
                'tipo_pedido' => $data['tipo_pedido'],
                'nome' => $data['nome'],
                'status_pedido' => 'Em Produção'
            ]);

            $pedido->detalhes()->where('enviado', 'N')->update(['enviado' => 'S']);
//            $pedido->mesas()->update(['situacao' => 'Pedido em Produção']);
//            $pedido->update(['status_pedido' => 'Em Produção']);

            DB::commit();
            if (isset($request->redirect)) {
                return redirect()->route('movimentacao.pagar-pedido', $pedido->id);
            }

            return redirect()->route('pedidos.mesas')->with('success', 'Pedido enviado para produção');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::info('Ocorreu um erro: ' . $e->getMessage());
            return redirect()->route('pedidos.mesas')->with('error', 'Ocorreu um erro ao enviar pedido.');
        }
    }

    public function cancelarComanda(Request $request)
    {
        try {
            DB::beginTransaction();
            $data = $request->except('_token');
            $data['empresa_id'] = auth()->user()->empresa->id;
            $pedido = Pedido::query()->with('detalhes', 'mesas')
                ->where('id', $data['id'])
                ->first();
            $pedido->detalhes()->where('enviado', 'N')->update(['enviado' => 'N']);
            if (isset($pedido->mesas)) {
                $pedido->mesas()->update(['situacao' => 'Livre']);
            }

            $pedido->update(['status_pedido' => 'Pedido Cancelado']);
            DB::commit();
//            return redirect()->route('pedidos.mesas')->with('success', 'Comanda Cancelada com Sucesso!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::info('Ocorreu um erro: ' . $e->getMessage());
//            return redirect()->route('pedidos.mesas')->with('error', 'Ocorreu um erro ao cancelar pedido.');
        }
    }

    public function excluirComanda(Request $request)
    {
        try {
            DB::beginTransaction();
            $data = $request->except('_token');
            $data['empresa_id'] = auth()->user()->empresa->id;

            $pedido = Pedido::query()->with('detalhes', 'mesas')
                ->where('id', $data['id'])
                ->first();

            $pedido->detalhes()->delete();
//            if (isset($pedido->mesas)) {
//                $pedido->mesas()->update(['situacao' => 'Livre']);
//            }

            $pedido->delete();
            DB::commit();
            return redirect()->route('pedidos.lista-pedido-direto')->with('success', 'Comanda Cancelada com Sucesso!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::info('Ocorreu um erro: ' . $e->getMessage());
            return redirect()->route('pedidos.lista-pedido-direto')->with(
                'error',
                'Ocorreu um erro ao cancelar pedido.'
            );
        }
    }

    public function encerrarPedido(Request $request)
    {
        try {
            DB::beginTransaction();
            $data = $request->except('_token');
            $data['empresa_id'] = auth()->user()->empresa->id;
            $pedido = Pedido::query()->with('detalhes', 'mesas')
                ->where('numero_pedido', $data['numero_pedido'])
                ->first();

            PedidoService::incrementContator($pedido->detalhes);

            $pedido->mesas()->update(['situacao' => 'Comanda Encerrada']);
            $pedido->update(['status_pedido' => 'Comanda Encerrada']);
            DB::commit();
            return redirect()->route('pedidos.mesas')->with('success', 'Comanda encerrada com sucesso');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::info('Ocorreu um erro: ' . $e->getMessage());
            return redirect()->route('pedidos.mesas')->with('error', 'Ocorreu um erro ao encerrar o  pedido.');
        }
    }


    public function pedidos()
    {
        $finalizados = PedidoService::countPedidos(['Pedido Finalizado']);
        $fila = PedidoService::countPedidos(['Em Produção']);
        $cancelados = PedidoService::countPedidos(['Pedido Cancelado']);

        $pedidos = Pedido::with('mesas')
            ->orderByDesc('id')
            ->get();

        return view('pages.admin.pedidos.index', compact('pedidos', 'finalizados', 'cancelados', 'fila'));
    }

    public function pedidosRecebidos()
    {
        $finalizados = PedidoService::countPedidos(['Pedido Finalizado']);
        $fila = PedidoService::countPedidos(['Em Produção']);
        $cancelados = PedidoService::countPedidos(['Pedido Cancelado']);

        $pedidos = Pedido::with('mesas')
            ->orderBy('id', 'desc')
            ->whereIn('status_pedido', ['Pedido Efetuado', 'Em Produção', 'Comanda Encerrada'])
//            ->orWhere('status_pedido', 'LIKE', '%Produzido')
            ->get();

        return view('pages.admin.pedidos.recebidos', compact('pedidos', 'finalizados', 'fila', 'cancelados'));
    }

    public function pedidosFinalizados()
    {
        $pedidos = Pedido::with('mesas')
            ->orderBy('id', 'desc')
            ->whereIn('status_pedido', ['Comanda Encerrada'])
            ->get();

        return view('pages.admin.pedidos.encerrados', compact('pedidos'));
    }

    public function pagamentoPedidos()
    {
        $finalizados = PedidoService::countPedidos(['Pedido Finalizado']);
        $fila = PedidoService::countPedidos(['Em Produção']);
        $cancelados = PedidoService::countPedidos(['Pedido Cancelado']);
        $pedidos = PedidoService::listPedidos(['Pedido Efetuado', 'Em Produção']);
        $recebidos = PedidoService::listPedidos(['Comanda Encerrada', 'Pedido Finalizado', 'Pedido Cancelado']);

        return view(
            'pages.admin.pedidos.pedidos-pdv',
            compact('pedidos', 'recebidos', 'finalizados', 'fila', 'cancelados')
        );
    }

    public function verPedido($id)
    {
        $pedido = Pedido::with('detalhes', 'mesas', 'endereco')
            ->find($id);

        $existeCaixa = ControleCaixaService::getCaixa();
        $movimentacoes = Movimentacao::query()->where('identificador', (int)$id)
            ->where('tipo_identificacao', 'PEDIDO')
            ->get();

        return view('pages.admin.pedidos.show', compact('pedido', 'movimentacoes', 'existeCaixa'));
    }

    public function imprimirComanda($id)
    {
        $pedido = PedidoService::getPedidoMesa($id);

        return view('prints.comanda', compact('pedido'));
    }

    public function imprimirCupom($id)
    {
        $pedido = PedidoService::getPedidoMesa($id);

        $movimentacoes = Movimentacao::query()->where('identificador', $pedido->id)
            ->where('tipo_identificacao', 'PEDIDO')
            ->get();

        return view('prints.cupom', compact('pedido', 'movimentacoes'));
    }

    public function getRelatorioPedidos()
    {
        return view('pages.admin.pedidos.relatorio-pedidos');
    }

    public function pedidosPdf(Request $request)
    {
        $inicial = $request->data_inicial;
        $final = $request->data_final;

        if (strtotime($final) < strtotime($inicial)) {
            return back()->with('warning', 'Período inválido. Tente novamente');
        }

        $pedidos = Pedido::query()
            ->whereDate('pedidos.created_at', '>=', $inicial)
            ->whereDate('pedidos.created_at', '<=', $final)
            ->where('pedidos.empresa_id', auth()->user()->empresa->id)
            ->select(
                "tipo_pedido",
                DB::raw("SUM(total) as vl_total")
            )
            ->groupBy("tipo_pedido")
            ->orderBy('tipo_pedido', 'asc')
            ->whereIn('pedidos.status_pedido', ['Pedido Finalizado'])
            ->get();

        $pdf = PDF::loadView('reports.pdf.pedidos-tipo', compact('pedidos', 'inicial', 'final'))
            ->setPaper('a4', 'portrait');

//        return $pdf->stream('invoice.pdf');
        return $pdf->download(
            "vendas-pedidos-" .
            Carbon::parse($inicial)->format('d-m-Y') . " a " . Carbon::parse($final)->format('d-m-Y') .
            ".pdf"
        );
    }
}
