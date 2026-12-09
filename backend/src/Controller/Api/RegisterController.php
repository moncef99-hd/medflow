<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegisterController extends AbstractController
{
    #[Route('/api/register', name: 'api_register', methods: ['POST'])]
    public function register(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): JsonResponse {
        // Decode the JSON request body.
        try {
            $data = json_decode(
                $request->getContent(),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException) {
            return $this->json([
                'success' => false,
                'message' => 'Invalid JSON request body.',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        if (!is_array($data) || array_is_list($data)) {
            return $this->json([
                'success' => false,
                'message' => 'A JSON object is required.',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Validate full name.
        if (
            !isset($data['fullName'])
            || !is_string($data['fullName'])
        ) {
            return $this->json([
                'success' => false,
                'message' => 'Full name is required.',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $fullName = trim($data['fullName']);

        if (
            mb_strlen($fullName) < 3
            || mb_strlen($fullName) > 180
        ) {
            return $this->json([
                'success' => false,
                'message' => 'Full name must contain between 3 and 180 characters.',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Validate email.
        if (!isset($data['email']) || !is_string($data['email'])) {
            return $this->json([
                'success' => false,
                'message' => 'Email is required.',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $email = strtolower(trim($data['email']));

        if (
            $email === ''
            || strlen($email) > 180
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            return $this->json([
                'success' => false,
                'message' => 'Please provide a valid email address.',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Validate phone number (8 digits for the current Tunisian form).
        if (!isset($data['phone']) || !is_string($data['phone'])) {
            return $this->json([
                'success' => false,
                'message' => 'Phone number is required.',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $phone = trim($data['phone']);

        if (!preg_match('/^[0-9]{8}$/', $phone)) {
            return $this->json([
                'success' => false,
                'message' => 'Phone number must contain exactly 8 digits.',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Validate password.
        if (!isset($data['password']) || !is_string($data['password'])) {
            return $this->json([
                'success' => false,
                'message' => 'Password is required.',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $plainPassword = $data['password'];

        if (strlen($plainPassword) < 8 || strlen($plainPassword) > 4096) {
            return $this->json([
                'success' => false,
                'message' => 'Password must contain between 8 and 4096 bytes.',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Prevent duplicate accounts.
        if ($userRepository->findOneBy(['email' => $email]) !== null) {
            return $this->json([
                'success' => false,
                'message' => 'An account with this email already exists.',
            ], JsonResponse::HTTP_CONFLICT);
        }

        // Create a patient account.
        $user = new User();
        $user->setFullName($fullName);
        $user->setEmail($email);
        $user->setPhone($phone);
        $user->setRoles(['ROLE_PATIENT']);
        $user->setPassword(
            $passwordHasher->hashPassword($user, $plainPassword)
        );

        $entityManager->persist($user);

        try {
            $entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            return $this->json([
                'success' => false,
                'message' => 'An account with this email already exists.',
            ], JsonResponse::HTTP_CONFLICT);
        }

        return $this->json([
            'success' => true,
            'message' => 'Patient account created successfully.',
            'user' => [
                'id' => $user->getId(),
                'fullName' => $user->getFullName(),
                'email' => $user->getEmail(),
                'phone' => $user->getPhone(),
                'roles' => $user->getRoles(),
            ],
        ], JsonResponse::HTTP_CREATED);
    }
}
