<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[UniqueEntity('code')]
class Section
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    #[ORM\Column(type: 'string', length: 80, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 80)]
    private string $code = '';

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $value): self
    {
        $this->code = $value;

        return $this;
    }

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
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

    #[ORM\Column(type: 'text')]
    private string $intro = '';

    public function getIntro(): string
    {
        return $this->intro;
    }

    public function setIntro(string $value): self
    {
        $this->intro = $value;

        return $this;
    }

    #[ORM\Column(type: 'text')]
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

    #[ORM\Column(length: 7, nullable: true)]
    #[Assert\Regex(pattern: '/^#[0-9a-fA-F]{6}$/', message: 'Choisissez une couleur au format #RRGGBB.')]
    private ?string $textColor = null;

    #[ORM\Column(length: 7, nullable: true)]
    #[Assert\Regex(pattern: '/^#[0-9a-fA-F]{6}$/', message: 'Choisissez une couleur au format #RRGGBB.')]
    private ?string $backgroundColor = null;

    public function getTextColor(): ?string
    {
        return $this->textColor;
    }

    public function setTextColor(?string $color): self
    {
        $this->textColor = $color;

        return $this;
    }

    public function getBackgroundColor(): ?string
    {
        return $this->backgroundColor;
    }

    public function isBackgroundLight(): bool
    {
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $this->backgroundColor ?? '')) {
            return false;
        }
        $red = hexdec(substr($this->backgroundColor, 1, 2));
        $green = hexdec(substr($this->backgroundColor, 3, 2));
        $blue = hexdec(substr($this->backgroundColor, 5, 2));

        return (299 * $red + 587 * $green + 114 * $blue) / 1000 > 150;
    }

    public function setBackgroundColor(?string $color): self
    {
        $this->backgroundColor = $color;

        return $this;
    }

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

    #[ORM\Column(length: 255, options: ['default' => ''])]
    #[Assert\Length(max: 255)]
    private string $eyebrow = '';

    public function getEyebrow(): string
    {
        return $this->eyebrow;
    }

    public function setEyebrow(string $value): self
    {
        $this->eyebrow = $value;

        return $this;
    }

    #[ORM\Column(length: 255, options: ['default' => ''])]
    #[Assert\Length(max: 255)]
    private string $buttonLabel = '';

    public function getButtonLabel(): string
    {
        return $this->buttonLabel;
    }

    public function setButtonLabel(string $value): self
    {
        $this->buttonLabel = $value;

        return $this;
    }

    #[ORM\Column(length: 255, options: ['default' => ''])]
    #[Assert\Length(max: 255)]
    private string $secondaryButtonLabel = '';

    public function getSecondaryButtonLabel(): string
    {
        return $this->secondaryButtonLabel;
    }

    public function setSecondaryButtonLabel(string $value): self
    {
        $this->secondaryButtonLabel = $value;

        return $this;
    }

    #[Assert\IsTrue(message: 'Décrivez la photo pour les personnes qui ne peuvent pas la voir.')]
    public function isImageDescribed(): bool
    {
        return !$this->image || '' !== trim($this->imageAlt);
    }
}
