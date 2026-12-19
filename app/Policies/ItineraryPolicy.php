<?php

namespace App\Policies;

use App\Models\Itinerary;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * UC-09 Special Requirement: hanya pemilik itinerary yang dapat melihat dan
 * mengelola datanya (ST-24, SC-07). Admin tidak memiliki akses ke data personal.
 */
class ItineraryPolicy
{
    public function view(User $user, Itinerary $itinerary): Response
    {
        return $user->isWisatawan() && $itinerary->user_id === $user->id
            ? Response::allow()
            : Response::deny(__('Akses ditolak. Itinerary ini bukan milikmu.'));
    }

    public function update(User $user, Itinerary $itinerary): Response
    {
        return $this->view($user, $itinerary);
    }

    public function delete(User $user, Itinerary $itinerary): Response
    {
        return $this->view($user, $itinerary);
    }
}
