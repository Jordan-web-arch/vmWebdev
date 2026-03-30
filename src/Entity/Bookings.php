<?php

namespace App\Entity;

use App\Repository\BookingsRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookingsRepository::class)]
class Bookings
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $booking_id = null;

    #[ORM\Column(length: 255)]
    private ?string $event_type = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTime $event_date = null;

    #[ORM\Column(length: 255)]
    private ?string $event_location = null;

    #[ORM\Column(length: 255)]
    private ?string $status = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTime $created_at = null;

    /**
     * @var Collection<int, Menus>
     */
    #[ORM\ManyToMany(targetEntity: Menus::class, inversedBy: 'bookings')]
    private Collection $menu_id;

    public function __construct()
    {
        $this->menu_id = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBookingId(): ?int
    {
        return $this->booking_id;
    }

    public function setBookingId(int $booking_id): static
    {
        $this->booking_id = $booking_id;

        return $this;
    }

    public function getEventType(): ?string
    {
        return $this->event_type;
    }

    public function setEventType(string $event_type): static
    {
        $this->event_type = $event_type;

        return $this;
    }

    public function getEventDate(): ?\DateTime
    {
        return $this->event_date;
    }

    public function setEventDate(\DateTime $event_date): static
    {
        $this->event_date = $event_date;

        return $this;
    }

    public function getEventLocation(): ?string
    {
        return $this->event_location;
    }

    public function setEventLocation(string $event_location): static
    {
        $this->event_location = $event_location;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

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
     * @return Collection<int, Menus>
     */
    public function getMenuId(): Collection
    {
        return $this->menu_id;
    }

    public function addMenuId(Menus $menuId): static
    {
        if (!$this->menu_id->contains($menuId)) {
            $this->menu_id->add($menuId);
        }

        return $this;
    }

    public function removeMenuId(Menus $menuId): static
    {
        $this->menu_id->removeElement($menuId);

        return $this;
    }
}
