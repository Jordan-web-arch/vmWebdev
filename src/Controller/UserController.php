<?php

namespace App\Controller;
use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use App\Service\ActivityLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[Route('/user')]
final class UserController extends AbstractController
{
    private function ensureUserAccess(): void
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_STAFF')) {
            throw $this->createAccessDeniedException('You are not allowed to access user management.');
        }
    }

    private function canModifyUser(User $targetUser): bool
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return true;
        }

        $currentUser = $this->getUser();
        if (!$currentUser instanceof User) {
            return false;
        }

        $creator = $targetUser->getCreatedBy();
        if (!$creator instanceof User) {
            return false;
        }

        // Staff cannot modify users created by admin.
        if (in_array('ROLE_ADMIN', $creator->getRoles(), true)) {
            return false;
        }

        // Staff can only modify users they created themselves.
        return $creator->getId() === $currentUser->getId();
    }

    #[Route(name: 'app_user_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        $this->ensureUserAccess();

        return $this->render('user/index.html.twig', [
            'users' => $userRepository->findAll(),
        ]);
    }
    
    #[Route('/users/new', name: 'app_user_new', methods: ['GET','POST'])]
    public function new(
            Request $request,
            EntityManagerInterface $entityManager,
            UserPasswordHasherInterface $passwordHasher,
            ActivityLogger $logger
    ): Response
    {
    $this->ensureUserAccess();

    $user = new User();
    $form = $this->createForm(UserType::class, $user);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        
          // ✅ SET creator (IMPORTANT)
        $user->setCreatedBy($this->getUser());

        // ✅ Get the plain password from the form
        $plainPassword = $form->get('plainPassword')->getData();

        // 🔐 Hash the password only if provided
        if (!empty($plainPassword)) {
            $hashedPassword = $passwordHasher->hashPassword($user, $plainPassword);
            $user->setPassword($hashedPassword);
        }

        $entityManager->persist($user);
        $entityManager->flush();

        $logger->log(
            'CREATE',
            'User: '.$user->getUsername().' (ID: '.$user->getId().')'
        );

        return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
    }

    return $this->render('user/new.html.twig', [
        'user' => $user,
        'form' => $form,
    ]);
            }


    #[Route('/{id}', name: 'app_user_show', methods: ['GET'])]
    public function show(User $user): Response
    {
        $this->ensureUserAccess();

        return $this->render('user/show.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_user_edit', methods: ['GET', 'POST'])]
public function edit(
    Request $request,
    User $user,
    EntityManagerInterface $entityManager,
    UserPasswordHasherInterface $passwordHasher,
    ActivityLogger $logger
): Response {
    $this->ensureUserAccess();
    if (!$this->canModifyUser($user)) {
        throw $this->createAccessDeniedException('Staff cannot edit users created by admin.');
    }

    $form = $this->createForm(UserType::class, $user);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {

        $plainPassword = $form->get('plainPassword')->getData();

        // ✅ Only hash if new password is provided
        if (!empty($plainPassword)) {
            $user->setPassword(
                $passwordHasher->hashPassword($user, $plainPassword)
            );
        }

        $entityManager->flush();
        $logger->log(
    'UPDATE',
    'User: '.$user->getUsername().' (ID: '.$user->getId().')'
);
        

        return $this->redirectToRoute('app_user_index');
    }

    return $this->render('user/edit.html.twig', [
        'user' => $user,
        'form' => $form,
    ]);
}


    #[Route('/{id}', name: 'app_user_delete', methods: ['POST'])]
    public function delete(Request $request, User $user, EntityManagerInterface $entityManager, ActivityLogger $logger): Response
    {
        $this->ensureUserAccess();
        if (!$this->canModifyUser($user)) {
            throw $this->createAccessDeniedException('Staff cannot delete users created by admin.');
        }

        if ($this->isCsrfTokenValid('delete'.$user->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($user);
            $entityManager->flush();
        }
        $logger->log(
    'DELETE',
    'User: '.$user->getUsername().' (ID: '.$user->getId().')'
);
        return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
    }
    #[Route('/{id}/toggle-status', name: 'app_user_toggle_status', methods: ['POST'])]
    
public function toggleStatus(Request $request, User $user, EntityManagerInterface $em): Response
{
    $this->ensureUserAccess();
    if (!$this->canModifyUser($user)) {
        throw $this->createAccessDeniedException('Staff cannot update users created by admin.');
    }
    if (!$this->isCsrfTokenValid('toggle_status'.$user->getId(), $request->getPayload()->getString('_token'))) {
        throw $this->createAccessDeniedException('Invalid CSRF token.');
    }

    $user->setIsActive(!$user->getIsActive());
    $em->flush();

    $this->addFlash('success', 'User status updated!');
    return $this->redirectToRoute('app_user_index');
}


}
