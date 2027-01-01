<?php
namespace App\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\User;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

class MeController extends AbstractController
{
    #[Route('/api/me', name: 'checkMe', methods: ['GET'])]
    public function checkMe(
        UserRepository $userRepository,
        #[CurrentUser] ?User $user,
    ) {
        if ($user !== null) {
            return $this->json([
                'email' => $user->getEmail(),
                'roles' => $user->getRoles(),
                'customerId' => $user->getCustomer()?->getId(),
            ]);
        } else {
            return $this->json(['message' => 'User not Found'], 401);
        }
    }
}
