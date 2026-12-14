<?php

namespace App\Controller;

use App\Entity\Produto;
use App\Repository\CategoriaRepository;
use App\Repository\ProdutoRepository;
use App\Service\Carrinho;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LojaController extends AbstractController
{
    public function __construct(
        private readonly Carrinho $carrinho
    ) {
    }

    #[Route('/loja', name: 'app_loja_index', methods: ['GET'])]
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        Request $request,
        ProdutoRepository $produtos,
        CategoriaRepository $categorias,
    ): Response {
        $id = $request->query->filter('categoria', null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
            'flags' => FILTER_NULL_ON_FAILURE,
        ]);

        $categoriaAtual = null !== $id ? $categorias->find($id) : null;

        if (null !== $id && null === $categoriaAtual) {
            throw $this->createNotFoundException('Categoria não encontrada.');
        }

        return $this->render('loja/index.html.twig', [
            'categorias' => $categorias->comTotalAtivos(),
            'categoria_atual' => $categoriaAtual,
            'produtos' => $produtos->vitrine($categoriaAtual),
            ...$this->carrinho->resumo($request),
        ]);
    }

    #[Route(
        '/loja/produto/{id}',
        name: 'app_loja_produto',
        methods: ['GET'],
        requirements: ['id' => '\d+']
    )]
    public function produto(Produto $produto, Request $request): Response
    {
        if (!$produto->isAtivo()) {
            throw $this->createNotFoundException('Produto não encontrado.');
        }

        return $this->render('loja/produto.html.twig', [
            'produto' => $produto,
            ...$this->carrinho->resumo($request),
        ]);
    }

    #[Route(
        '/loja/produto/{id}/comprar',
        name: 'app_loja_comprar',
        methods: ['POST']
    )]
    public function comprar(
        Produto $produto,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        // Apenas clientes podem finalizar compras.
        if (
            $this->isGranted('ROLE_ADMIN')
            || !$this->isGranted('ROLE_CLIENTE')
        ) {
            throw $this->createAccessDeniedException(
                'Apenas clientes podem realizar compras.'
            );
        }

        if (!$this->isCsrfTokenValid(
            'comprar_produto_'.$produto->getId(),
            (string) $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        if (!$produto->isAtivo() || !$produto->isDisponivel()) {
            $this->addFlash(
                'erro',
                sprintf(
                    'O produto "%s" está esgotado e não pode ser comprado.',
                    (string) $produto->getNome()
                )
            );

            return $this->redirectToRoute('app_loja_index');
        }

        $produto->setQuantidade($produto->getQuantidade() - 1);

        $entityManager->flush();

        $this->addFlash(
            'sucesso',
            sprintf(
                'Compra registrada para "%s".',
                (string) $produto->getNome()
            )
        );

        return $this->redirectToRoute('app_loja_index');
    }
}

