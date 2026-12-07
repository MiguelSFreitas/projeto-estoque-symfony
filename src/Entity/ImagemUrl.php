<?php

namespace App\Entity;

use App\Repository\ImagemUrlRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ImagemUrlRepository::class)]
#[ORM\Table(name: 'imagem_url')]
class ImagemUrl
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Informe a URL da imagem.')]
    #[Assert\Url(message: 'Informe uma URL válida (ex.: https://...).')]
    #[Assert\Length(max: 255)]
    private ?string $url = null;

    #[ORM\OneToOne(inversedBy: 'imagem', targetEntity: Produto::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Produto $produto = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(string $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function getProduto(): ?Produto
    {
        return $this->produto;
    }

    public function setProduto(Produto $produto): static
    {
        $this->produto = $produto;

        return $this;
    }
}
