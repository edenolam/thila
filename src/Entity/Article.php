<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[UniqueEntity('slug')]
class Article
{
    public const CATEGORIES = ['Entrepreneuriat atypique', 'Accessibilité cognitive', 'Fonctionnement cognitif'];
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    #[ORM\Column(type: 'string', length: 180)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 180)]
    private string $title = '';

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $value): self
    {
        $this->title = $value;

        return $this;
    }

    #[ORM\Column(type: 'string', length: 180, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/')]
    #[Assert\Length(max: 180)]
    private string $slug = '';

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $value): self
    {
        $this->slug = $value;

        return $this;
    }

    #[ORM\Column(type: 'string', length: 80)]
    #[Assert\Choice(choices: self::CATEGORIES)]
    private string $category = 'Entrepreneuriat atypique';

    public function getCategory(): string
    {
        return $this->category;
    }

    public function setCategory(string $value): self
    {
        $this->category = $value;

        return $this;
    }

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    #[Assert\Length(max: 500)]
    private string $excerpt = '';

    public function getExcerpt(): string
    {
        return $this->excerpt;
    }

    public function setExcerpt(string $value): self
    {
        $this->excerpt = $value;

        return $this;
    }

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private string $content = '';

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $value): self
    {
        $this->content = $value;

        return $this;
    }

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $image = null;

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $value): self
    {
        $this->image = $value;

        return $this;
    }

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\Length(max: 255)]
    private string $imageAlt = '';

    public function getImageAlt(): string
    {
        return $this->imageAlt;
    }

    public function setImageAlt(string $value): self
    {
        $this->imageAlt = $value;

        return $this;
    }

    #[ORM\Column(type: 'boolean')]
    private bool $published = false;

    public function isPublished(): bool
    {
        return $this->published;
    }

    public function setPublished(bool $value): self
    {
        $this->published = $value;

        return $this;
    }

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $publishedAt = null;

    public function getPublishedAt(): ?\DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function setPublishedAt(?\DateTimeImmutable $value): self
    {
        $this->publishedAt = $value;

        return $this;
    }
    #[ORM\Column(options: ['default' => false])]
    private bool $example = false;

    public function isExample(): bool
    {
        return $this->example;
    }

    public function setExample(bool $value): self
    {
        $this->example = $value;

        return $this;
    }

    #[Assert\IsTrue(message: 'Décrivez l’image pour les personnes qui ne peuvent pas la voir.')]
    public function isImageDescribed(): bool
    {
        return !$this->image || '' !== trim($this->imageAlt);
    }
}
