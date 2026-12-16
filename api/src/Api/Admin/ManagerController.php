<?php

declare(strict_types=1);

namespace App\Api\Admin;

use App\Api\Form\Admin\ManagerChangeForm;
use App\Api\Form\Admin\ManagerInviteForm;
use App\Context\Company\ManagerDesk;
use App\Context\User\User;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\Router\CurrentRoute;

final readonly class ManagerController
{
    public function __construct(
        private CompanyAnswers $answers,
        private ManagerDesk $managers,
        private CurrentRoute $route,
    ) {}

    public function invite(ManagerInviteForm $form): ResponseInterface
    {
        return $this->answers->run(function (User $admin) use ($form): ?string {
            $this->managers->invite($admin, $form->email, $form->name, $form->roles);

            return null;
        });
    }

    public function change(ManagerChangeForm $form): ResponseInterface
    {
        return $this->answers->run(function (User $admin) use ($form): ?string {
            $this->managers->update($admin, $this->id(), $form->name, $form->roles, $form->head);

            return null;
        });
    }

    public function remove(): ResponseInterface
    {
        return $this->answers->run(function (User $admin): ?string {
            $this->managers->remove($admin, $this->id());

            return null;
        });
    }

    private function id(): string
    {
        return (string) $this->route->getArgument('id');
    }
}
