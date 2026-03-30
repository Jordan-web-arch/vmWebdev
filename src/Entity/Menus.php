<?php

namespace App\Entity;

use App\Repository\MenusRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MenusRepository::class)]
class Menus
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $menu_id = null;

    #[ORM\Column(length: 255)]
    private ?string $menu_name = null;

    #[ORM\Column(length: 255)]
    private ?string $menu_type = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $items = null;

    #[ORM\Column(length: 255)]
    private ?string $dietary_options = null;

    #[ORM\Column]
    private ?float $price_per_person = null;

    #[ORM\Column]
    private ?\DateTime $created_at = null;

    /**
     * @var Collection<int, Bookings>
     */
    #[ORM\ManyToMany(targetEntity: Bookings::class, mappedBy: 'menu_id')]
    private Collection $bookings;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $createdBy = null;
    public function getCreatedBy(): ?User
    {
    return $this->createdBy;
    }

    public function setCreatedBy(?User $user): static
    {
    $this->createdBy = $user;
    return $this;
    }

    public function __construct()
    {
        $this->bookings = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMenuId(): ?int
    {
        return $this->menu_id;
    }

    public function setMenuId(int $menu_id): static
    {
        $this->menu_id = $menu_id;

        return $this;
    }

    public function getMenuName(): ?string
    {
        return $this->menu_name;
    }

    public function setMenuName(string $menu_name): static
    {
        $this->menu_name = $menu_name;

        return $this;
    }

    public function getMenuType(): ?string
    {
        return $this->menu_type;
    }

    public function setMenuType(string $menu_type): static
    {
        $this->menu_type = $menu_type;

        return $this;
    }

    public function getItems(): ?string
    {
        return $this->items;
    }

    public function setItems(string $items): static
    {
        $this->items = $items;

        return $this;
    }

    public function getDietaryOptions(): ?string
    {
        return $this->dietary_options;
    }

    public function setDietaryOptions(string $dietary_options): static
    {
        $this->dietary_options = $dietary_options;

        return $this;
    }

    public function getPricePerPerson(): ?float
    {
        return $this->price_per_person;
    }

    public function setPricePerPerson(float $price_per_person): static
    {
        $this->price_per_person = $price_per_person;

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTime $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    /**
     * @return Collection<int, Bookings>
     */
    public function getBookings(): Collection
    {
        return $this->bookings;
    }

    public function addBooking(Bookings $booking): static
    {
        if (!$this->bookings->contains($booking)) {
            $this->bookings->add($booking);
            $booking->addMenuId($this);
        }

        return $this;
    }

    public function removeBooking(Bookings $booking): static
    {
        if ($this->bookings->removeElement($booking)) {
            $booking->removeMenuId($this);
        }

        return $this;
    }
}
