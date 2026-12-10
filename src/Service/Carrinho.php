<?php

namespace App\Service;

use App\Entity\Produto;
use App\Repository\ProdutoRepository;
use Symfony\Component\HttpFoundation\Request;

final class Carrinho
{
    public function __construct(private readonly ProdutoRepository $produtos)
    {
    }

    /**
     * @return array{
     *     itens: list<array{produto: Produto, quantidade: int, subtotal: float}>,
     *     total: float,
     *     quantidade: int
     * }
     */
    public function resumo(Request $request): array
    {
        $carrinho = $request->getSession()->get('carrinho', []);
        $itens = [];
        $total = 0.0;
        $quantidade = 0;

        foreach ($carrinho as $id => $quantidadeItem) {
            $produto = $this->produtos->find((int) $id);

            if (!$produto) {
                continue;
            }

            $quantidadeItem = (int) $quantidadeItem;
            $subtotal = (float) $produto->getPreco() * $quantidadeItem;

            $total += $subtotal;
            $quantidade += $quantidadeItem;

            $itens[] = [
                'produto' => $produto,
                'quantidade' => $quantidadeItem,
                'subtotal' => $subtotal,
            ];
        }

        return [
            'itens' => $itens,
            'total' => $total,
            'quantidade' => $quantidade,
        ];
    }

    public function adicionar(Request $request, Produto $produto, int $quantidade): void
    {
        $carrinho = $request->getSession()->get('carrinho', []);
        $id = (int) $produto->getId();

        $carrinho[$id] = ($carrinho[$id] ?? 0) + $quantidade;

        $request->getSession()->set('carrinho', $carrinho);
    }

    public function remover(Request $request, int $id): void
    {
        $carrinho = $request->getSession()->get('carrinho', []);
        unset($carrinho[$id]);

        $request->getSession()->set('carrinho', $carrinho);
    }

    public function definir(Request $request, Produto $produto, int $quantidade): void
    {
        $carrinho = $request->getSession()->get('carrinho', []);
        $id = (int) $produto->getId();

        if ($quantidade <= 0) {
            unset($carrinho[$id]);
        } else {
            $carrinho[$id] = $quantidade;
        }

        $request->getSession()->set('carrinho', $carrinho);
    }
}
