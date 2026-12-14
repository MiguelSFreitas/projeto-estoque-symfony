<?php

namespace App\Entity;

use App\Repository\ClienteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ClienteRepository::class)]
class Cliente
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $nome = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    #[ORM\Column(length: 20)]
    private ?string $telefone = null;

    #[ORM\Column(length: 14)]
    private ?string $cpf = null;

    #[ORM\Column]
    private ?\DateTime $criadoEm = null;

    /**
     * @var Collection<int, Endereco>
     */
    #[ORM\OneToMany(targetEntity: Endereco::class, mappedBy: 'cliente')]
    private Collection $enderecos;

    public function __construct()
    {
        $this->enderecos = new ArrayCollection();
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNome(): ?string
    {
        return $this->nome;
    }

    public function setNome(string $nome): static
    {
        $this->nome = $nome;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getTelefone(): ?string
    {
        return $this->telefone;
    }

    public function setTelefone(string $telefone): static
    {
        $this->telefone = $telefone;

        return $this;
    }

    public function getCpf(): ?string
    {
        return $this->cpf;
    }

    public function setCpf(string $cpf): static
    {
        $this->cpf = $cpf;

        return $this;
    }

    public function getCriadoEm(): ?\DateTime
    {
        return $this->criadoEm;
    }

    public function setCriadoEm(\DateTime $criadoEm): static
    {
        $this->criadoEm = $criadoEm;

        return $this;
    }

    /**
     * @return Collection<int, Endereco>
     */
    public function getEnderecos(): Collection
    {
        return $this->enderecos;
    }

    public function addEndereco(Endereco $endereco): static
    {
        if (!$this->enderecos->contains($endereco)) {
            $this->enderecos->add($endereco);
            $endereco->setCliente($this);
        }

        return $this;
    }

    public function removeEndereco(Endereco $endereco): static
    {
        if ($this->enderecos->removeElement($endereco)) {
            // set the owning side to null (unless already changed)
            if ($endereco->getCliente() === $this) {
                $endereco->setCliente(null);
            }
        }

        return $this;
    }

}
