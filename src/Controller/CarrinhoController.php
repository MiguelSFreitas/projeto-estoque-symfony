<?php

namespace App\Controller;

use App\Repository\ProdutoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/carrinho')]
class CarrinhoController extends AbstractController
{
    #[Route('/adicionar/{id}', name: 'app_carrinho_adicionar', methods: ['POST'])]
    public function adicionar(
        int $id,
        Request $request,
        ProdutoRepository $produtoRepository
    ): Response {
        $produto = $produtoRepository->find($id);

        if (!$produto || !$produto->isAtivo()) {
            throw $this->createNotFoundException('Produto não encontrado.');
        }

        $quantidade = max(1, $request->request->getInt('quantidade', 1));

        if ($quantidade > $produto->getQuantidade()) {
            $this->addFlash('error', 'Quantidade maior que o estoque disponível.');
            return $this->redirectToRoute('app_produto_show', ['id' => $id]);
        }

        $carrinho = $request->getSession()->get('carrinho', []);

        $quantidadeAtual = $carrinho[$id] ?? 0;

        if ($quantidadeAtual + $quantidade > $produto->getQuantidade()) {
            $this->addFlash('error', 'Não há estoque suficiente.');
            return $this->redirectToRoute('app_produto_show', ['id' => $id]);
        }

        $carrinho[$id] = $quantidadeAtual + $quantidade;

        $request->getSession()->set('carrinho', $carrinho);

        $this->addFlash('success', 'Produto adicionado ao carrinho!');

        return $this->redirectToRoute('app_carrinho_index');
    }

    #[Route('', name: 'app_carrinho_index', methods: ['GET'])]
    public function index(
        Request $request,
        ProdutoRepository $produtoRepository
    ): Response {
        $carrinho = $request->getSession()->get('carrinho', []);
        $itens = [];
        $total = 0;

        foreach ($carrinho as $id => $quantidade) {
            $produto = $produtoRepository->find($id);

            if (!$produto) {
                continue;
            }

            $subtotal = (float) $produto->getPreco() * $quantidade;
            $total += $subtotal;

            $itens[] = [
                'produto' => $produto,
                'quantidade' => $quantidade,
                'subtotal' => $subtotal,
            ];
        }

        return $this->render('carrinho/index.html.twig', [
            'itens' => $itens,
            'total' => $total,
        ]);
    }

    #[Route('/remover/{id}', name: 'app_carrinho_remover', methods: ['POST'])]
    public function remover(int $id, Request $request): Response
    {
        $carrinho = $request->getSession()->get('carrinho', []);
        unset($carrinho[$id]);

        $request->getSession()->set('carrinho', $carrinho);

        return $this->redirectToRoute('app_carrinho_index');
    }
}
