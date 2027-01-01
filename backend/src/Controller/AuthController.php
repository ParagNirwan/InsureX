<?php
namespace App\Controller;

use App\Dto\RegisterRequest;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\User;
use App\Repository\ContractRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

class AuthController extends AbstractController
{
    #[Route('/api/me', name: 'checkMe', methods: ['GET'])]
    public function checkMe(#[CurrentUser] ?User $user)
    {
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

    #[Route('/api/register', name: 'register', methods: ['POST'])]
    public function register(
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $hasher,
        ContractRepository $contractRepository,
        #[MapRequestPayload] RegisterRequest $registerRequest,
    ): JsonResponse {
        $contract = $contractRepository->findOneBy([
            'ContractNumber' => $registerRequest->contractNumber,
        ]);

        if (
            $contract === null ||
            $contract->getCustomer()->getEmail() !== $registerRequest->email
        ) {
            return $this->json(
                [
                    'message' =>
                        'Contract ' .
                        $registerRequest->contractNumber .
                        ' not Found. Or Email Don\'t match.',
                ],
                404,
            );
        } else {
            $checkUser = $userRepository->findOneBy([
                'email' => $registerRequest->email,
            ]);
            if ($checkUser !== null) {
                return $this->json(
                    [
                        'message' => 'User already registered',
                    ],
                    409,
                );
            }
        }

        $user = new User()
            ->setEmail($registerRequest->email)
            ->setRoles(['ROLE_CUSTOMER'])
            ->setCustomer($contract->getCustomer());
        $user->setPassword(
            $hasher->hashPassword($user, $registerRequest->password),
        );

        $entityManager->persist($user);
        $entityManager->flush();

        return $this->json(['message' => 'New user created!'], 201);
    }
}
