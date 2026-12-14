<?php

namespace App\Tests;

use App\Entity\Categoria;
use App\Entity\Produto;
use App\Entity\Usuario;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ProdutoControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $this->em->getConnection()->executeStatement('DELETE FROM imagem_url');
        $this->em->getConnection()->executeStatement('DELETE FROM produto');
        $this->em->getConnection()->executeStatement('DELETE FROM categoria');
        $this->em->getConnection()->executeStatement('DELETE FROM usuario');

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $usuario = (new Usuario())->setEmail('produto@example.com')->setNome('Teste');
        $usuario->setPassword($hasher->hashPassword($usuario, 'password'));

        $this->em->persist($usuario);
        $this->em->flush();

        $this->client->loginUser($usuario);
    }

    public function testCadastroSalvaUrlNaTabelaImagemUrl(): void
    {
        $categoria = $this->criarCategoria('Celulares');

        $crawler = $this->client->request('GET', '/produto/novo');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Cadastrar')->form([
            'produto[nome]' => 'iPhone 16',
            'produto[codigo]' => 'IPH16',
            'produto[categoria]' => (string) $categoria->getId(),
            'produto[preco]' => '100.00',
            'produto[quantidade]' => '5',
            'produto[estoqueMinimo]' => '1',
            'produto[ativo]' => '1',
            'produto[imagemUrl]' => 'https://example.com/iphone.jpg',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/produto');
        $this->em->clear();

        $produto = $this->em->getRepository(Produto::class)->findOneBy(['codigo' => 'IPH16']);
        self::assertNotNull($produto);
        self::assertNotNull($produto->getImagem());
        self::assertSame('https://example.com/iphone.jpg', $produto->getImagem()->getUrl());

        $urlNoBanco = $this->em->getConnection()->fetchOne(
            'SELECT url FROM imagem_url WHERE produto_id = ?',
            [$produto->getId()],
        );
        self::assertSame('https://example.com/iphone.jpg', $urlNoBanco);
    }

    public function testEdicaoApagandoUrlRemoveRegistroDaTabela(): void
    {
        $categoria = $this->criarCategoria('Celulares');
        $produto = (new Produto())
            ->setNome('iPhone 16')
            ->setCodigo('IPH16')
            ->setPreco('100.00')
            ->setCategoria($categoria)
            ->setImagemUrl('https://example.com/iphone.jpg');

        $this->em->persist($produto);
        $this->em->flush();

        self::assertSame(1, (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM imagem_url'));

        $crawler = $this->client->request('GET', '/produto/'.$produto->getId().'/editar');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Atualizar')->form(['produto[imagemUrl]' => '']);
        $this->client->submit($form);

        self::assertResponseRedirects('/produto');
        $this->em->clear();

        self::assertSame(0, (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM imagem_url'));
        self::assertNull($this->em->getRepository(Produto::class)->find($produto->getId())?->getImagem());
    }

    public function testUrlInvalidaNaoCadastraProduto(): void
    {
        $categoria = $this->criarCategoria('Celulares');

        $crawler = $this->client->request('GET', '/produto/novo');
        $form = $crawler->selectButton('Cadastrar')->form([
            'produto[nome]' => 'iPhone 16',
            'produto[codigo]' => 'IPH16',
            'produto[categoria]' => (string) $categoria->getId(),
            'produto[preco]' => '100.00',
            'produto[quantidade]' => '5',
            'produto[estoqueMinimo]' => '1',
            'produto[imagemUrl]' => 'nao-e-uma-url',
        ]);
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form', 'Informe uma URL válida');
        self::assertNull($this->em->getRepository(Produto::class)->findOneBy(['codigo' => 'IPH16']));
    }

    private function criarCategoria(string $nome): Categoria
    {
        $categoria = (new Categoria())->setNome($nome);
        $this->em->persist($categoria);
        $this->em->flush();

        return $categoria;
    }
}
