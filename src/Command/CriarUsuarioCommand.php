<?php

namespace App\Command;

use App\Entity\Usuario;
use App\Repository\UsuarioRepository;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:criar-usuario',
    description: 'Criar um novo usuário cliente',
)]
class CriarUsuarioCommand
{
    public function __construct(
        private UsuarioRepository $usuarioRepository,
        private UserPasswordHasherInterface $hasher,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Email')] string $email,
        #[Argument('Senha')] string $senha,
        #[Argument('nome')] string $nome,
    ): int {
        $usuario = new Usuario();
        $usuario->setEmail($email);
        $usuario->setNome($nome);

        // Todo usuário criado por este comando será cliente.
        $usuario->setRoles(['ROLE_CLIENTE']);

        $hash = $this->hasher->hashPassword($usuario, $senha);
        $usuario->setPassword($hash);

        $this->usuarioRepository->salvar($usuario);

        $io->success('Usuário cliente criado com sucesso!');

        return Command::SUCCESS;
    }
}

