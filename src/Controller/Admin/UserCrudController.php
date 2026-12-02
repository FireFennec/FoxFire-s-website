<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\User;
use App\Service\SuperAdminProtection;
use App\Service\UserProfilePictureManager;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * @extends AbstractCrudController<User>
 */
class UserCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly SuperAdminProtection $superAdminProtection,
        private readonly UserProfilePictureManager $profilePictureManager
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')
            ->hideOnForm();

        yield TextField::new('username', 'Username');

        yield EmailField::new('email', 'Email');

        yield BooleanField::new('isVerified', 'Verified');

        yield AssociationField::new('assignedRoles', 'Roles')
            ->setFormTypeOption('by_reference', false)
            ->onlyOnForms();
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW)
            ->setPermission(Action::EDIT, 'ROLE_SUPER_ADMIN')
            ->setPermission(Action::DELETE, 'ROLE_SUPER_ADMIN');
    }

    /**
     * Deletes a user while protecting the last super administrator
     * and removing the user's profile picture.
     */
    public function deleteEntity(
        EntityManagerInterface $entityManager,
                               $entityInstance
    ): void {
        $filename = $entityInstance->getProfilePicture();

        $entityManager->getConnection()->transactional(
            function () use ($entityManager, $entityInstance): void {
                $this->superAdminProtection->lockSuperAdminRole();

                $this->superAdminProtection
                    ->assertCanRemoveSuperAdmin($entityInstance);

                parent::deleteEntity($entityManager, $entityInstance);
            }
        );

        $this->profilePictureManager->removeFileSafely($filename);
    }

    /**
     * Updates a user while protecting the last super administrator.
     */
    public function updateEntity(
        EntityManagerInterface $entityManager,
                               $entityInstance
    ): void {
        $isSuperAdmin = in_array(
            'ROLE_SUPER_ADMIN',
            $entityInstance->getRoles(),
            true
        );

        $entityManager->getConnection()->transactional(
            function () use (
                $entityManager,
                $entityInstance,
                $isSuperAdmin
            ): void {
                if (!$isSuperAdmin) {
                    $this->superAdminProtection->lockSuperAdminRole();

                    $this->superAdminProtection
                        ->assertCanRemoveSuperAdmin($entityInstance);
                }

                parent::updateEntity($entityManager, $entityInstance);
            }
        );
    }
}
