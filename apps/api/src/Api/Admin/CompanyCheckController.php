<?php

declare(strict_types=1);

namespace App\Api\Admin;

use App\Api\Form\Admin\CompanyCheckForm;
use App\Context\Admin\AdminRole;
use App\Context\Company\CheckDesk;
use App\Context\User\User;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\Router\CurrentRoute;

final readonly class CompanyCheckController
{
    public function __construct(
        private CompanyAnswers $answers,
        private CheckDesk $checks,
        private CurrentRoute $route,
    ) {}

    public function mark(CompanyCheckForm $form): ResponseInterface
    {
        return $this->answers->run(function (User $admin) use ($form): ?string {
            $this->checks->mark($admin, $form->key, $form->note);

            return null;
        }, AdminRole::Accounts, AdminRole::Fraud);
    }

    public function clear(): ResponseInterface
    {
        return $this->answers->run(function (User $admin): ?string {
            $this->checks->clear($admin, (string) $this->route->getArgument('key'));

            return null;
        }, AdminRole::Accounts, AdminRole::Fraud);
    }
}
