<?php

namespace App\Controller;

use App\Repository\ProdutoRepository;
use App\Service\Carrinho;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/carrinho')]
class CarrinhoController extends AbstractController
{
    public function __construct(
        private readonly Carrinho $carrinho
    ) {
    }

    private function verificarAcessoCliente(): void
    {
        if (
            $this->isGranted('ROLE_ADMIN')
            || !$this->isGranted('ROLE_CLIENTE')
        ) {
            throw $this->createAccessDeniedException(
                'Apenas clientes podem acessar o carrinho.'
            );
        }
    }

    #[Route('/adicionar/{id}', name: 'app_carrinho_adicionar', methods: ['POST'])]
    public function adicionar(
        int $id,
        Request $request,
        ProdutoRepository $produtoRepository
    ): Response {
        $this->verificarAcessoCliente();

        $produto = $produtoRepository->find($id);

        if (!$produto || !$produto->isAtivo()) {
            throw $this->createNotFoundException('Produto não encontrado.');
        }

        $quantidade = max(1, $request->request->getInt('quantidade', 1));

        if ($quantidade > $produto->getQuantidade()) {
            return $this->respostaErro(
                $request,
                'Quantidade maior que o estoque disponível.',
                $id
            );
        }

        $carrinho = $request->getSession()->get('carrinho', []);
        $quantidadeAtual = $carrinho[$id] ?? 0;

        if ($quantidadeAtual + $quantidade > $produto->getQuantidade()) {
            return $this->respostaErro(
                $request,
                'Não há estoque suficiente.',
                $id
            );
        }

        $this->carrinho->adicionar($request, $produto, $quantidade);

        $mensagem = 'Produto adicionado ao carrinho!';

        if ($this->querJson($request)) {
            return $this->respostaCarrinho($request, $mensagem);
        }

        $this->addFlash('success', $mensagem);

        return $this->redirectToRoute('app_carrinho_index');
    }

    #[Route('', name: 'app_carrinho_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $this->verificarAcessoCliente();

        return $this->render(
            'carrinho/index.html.twig',
            $this->carrinho->resumo($request)
        );
    }

    #[Route('/resumo', name: 'app_carrinho_resumo', methods: ['GET'])]
    public function resumo(Request $request): JsonResponse
    {
        $this->verificarAcessoCliente();

        return $this->respostaCarrinho($request);
    }

    #[Route('/atualizar/{id}', name: 'app_carrinho_atualizar', methods: ['POST'])]
    public function atualizar(
        int $id,
        Request $request,
        ProdutoRepository $produtoRepository
    ): Response {
        $this->verificarAcessoCliente();

        $produto = $produtoRepository->find($id);

        if (!$produto || !$produto->isAtivo()) {
            throw $this->createNotFoundException('Produto não encontrado.');
        }

        $carrinho = $request->getSession()->get('carrinho', []);

        if (!array_key_exists($id, $carrinho)) {
            throw $this->createNotFoundException('Produto não está no carrinho.');
        }

        $quantidade = $request->request->getInt('quantidade', 1);

        if ($quantidade > $produto->getQuantidade()) {
            $mensagem = 'Não há estoque suficiente para essa quantidade.';

            if ($this->querJson($request)) {
                return $this->json([
                    'ok' => false,
                    'mensagem' => $mensagem,
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $this->addFlash('error', $mensagem);

            return $this->redirectToRoute('app_carrinho_index');
        }

        $this->carrinho->definir($request, $produto, $quantidade);

        $mensagem = $quantidade <= 0
            ? 'Produto removido do carrinho.'
            : 'Quantidade atualizada.';

        if ($this->querJson($request)) {
            return $this->respostaCarrinho($request, $mensagem);
        }

        $this->addFlash('success', $mensagem);

        return $this->redirectToRoute('app_carrinho_index');
    }

    #[Route('/remover/{id}', name: 'app_carrinho_remover', methods: ['POST'])]
    public function remover(int $id, Request $request): Response
    {
        $this->verificarAcessoCliente();

        $this->carrinho->remover($request, $id);

        if ($this->querJson($request)) {
            return $this->respostaCarrinho(
                $request,
                'Produto removido do carrinho.'
            );
        }

        return $this->redirectToRoute('app_carrinho_index');
    }

    private function respostaErro(
        Request $request,
        string $mensagem,
        int $id
    ): Response {
        if ($this->querJson($request)) {
            return $this->json([
                'ok' => false,
                'mensagem' => $mensagem,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->addFlash('error', $mensagem);

        return $this->redirectToRoute(
            'app_loja_produto',
            ['id' => $id]
        );
    }

    private function respostaCarrinho(
        Request $request,
        ?string $mensagem = null
    ): JsonResponse {
        $resumo = $this->carrinho->resumo($request);

        return $this->json([
            'ok' => true,
            'mensagem' => $mensagem,
            'quantidade' => $resumo['quantidade'],
            'total' => $resumo['total'],
            'totalFormatado' => 'R$ '.number_format(
                $resumo['total'],
                2,
                ',',
                '.'
            ),
            'html' => $this->renderView(
                'loja/_carrinho_lateral_itens.html.twig',
                $resumo
            ),
            'htmlPagina' => $this->renderView(
                'carrinho/_conteudo.html.twig',
                $resumo
            ),
        ]);
    }

    private function querJson(Request $request): bool
    {
        return $request->isXmlHttpRequest()
            || 'json' === $request->getPreferredFormat();
    }
}
