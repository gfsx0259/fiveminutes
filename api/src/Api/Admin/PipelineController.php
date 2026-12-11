<?php

declare(strict_types=1);

namespace App\Api\Admin;

use App\Api\Form\Admin\PipelineForm;
use App\Context\Company\PipelineDesk;
use App\Context\User\User;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\Router\CurrentRoute;

final readonly class PipelineController
{
    public function __construct(
        private CompanyAnswers $answers,
        private PipelineDesk $pipelines,
        private CurrentRoute $route,
    ) {}

    public function replace(PipelineForm $form): ResponseInterface
    {
        return $this->answers->run(function (User $admin) use ($form): ?string {
            $this->pipelines->replace($admin, (string) $this->route->getArgument('role'), $form->stages());

            return null;
        });
    }
}
