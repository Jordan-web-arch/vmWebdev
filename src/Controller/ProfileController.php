<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/profile')]
class ProfileController extends AbstractController
{
    // Show user profile
    #[Route('', name: 'app_profile', methods: ['GET'])]
    public function view(): Response
    {
        return $this->render('profile/profile.html.twig', [
            'user' => $this->getUser(),
        ]);
    }

    // Show change password form
    #[Route('/change-password', name: 'app_profile_change_password_form', methods: ['GET'])]
    public function changePasswordForm(): Response
    {
        return $this->render('profile/change_password.html.twig');
    }

    // Handle change password submission
    #[Route('/change-password', name: 'app_profile_change_password', methods: ['POST'])]
    public function changePassword(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $em
    ): Response {
        $user = $this->getUser();
        $currentPassword = $request->request->get('current_password');
        $newPassword = $request->request->get('new_password');
        $confirmPassword = $request->request->get('confirm_password');

        // Validate current password
        if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
            $this->addFlash('error', 'Current password is incorrect.');
            return $this->redirectToRoute('app_profile_change_password_form');
        }

        // Validate new password confirmation
        if ($newPassword !== $confirmPassword) {
            $this->addFlash('error', 'New password and confirmation do not match.');
            return $this->redirectToRoute('app_profile_change_password_form');
        }

        // Update password
        $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
        $em->flush();

        $this->addFlash(type:'success', message:'Password updated successfully.');
        return $this->redirectToRoute('app_profile');
    }
}
