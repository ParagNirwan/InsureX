<?php

namespace App\Command;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Attribute\Option;
use App\Entity\User;
use App\Repository\CustomerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-user',
    description: 'Add a short description for your command',
)]
class CreateUserCommand
{
    public function __construct(
        private UserPasswordHasherInterface $hasher,
        private EntityManagerInterface $entityManager,
        private CustomerRepository $customerRepository,
    ) {}
    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Email')] string $email,
        #[Argument('Password')] string $password,
        #[Argument('Role')] string $role,
        #[Option] ?int $customerId = null,
    ): int {
        $symfonyRole = match ($role) {
            'customer' => 'ROLE_CUSTOMER',
            'admin' => 'ROLE_ADMIN',
            default => null,
        };
        if ($symfonyRole === null) {
            $io->error('Role must be "customer" or "admin".');

            return Command::FAILURE;
        }

        $user = new User();
        $user->setEmail($email);
        $user->setRoles([$symfonyRole]);
        $user->setPassword($this->hasher->hashPassword($user, $password));

        if ($customerId !== null) {
            $customer = $this->customerRepository->find($customerId);
            if ($customer === null) {
                $io->error('No customer with id ' . $customerId);
                return Command::FAILURE;
            }
            $user->setCustomer($customer);
        }
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $io->success('Created ' . $symfonyRole . ' user ' . $email);

        return Command::SUCCESS;
    }
}
