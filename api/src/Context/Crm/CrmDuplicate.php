<?php

declare(strict_types=1);

namespace App\Context\Crm;

final readonly class CrmDuplicate
{
    public function in(CrmDelivery $try): bool
    {
        return $try->status === CrmDelivery::FAILED
            && ($try->responseCode === 409 || preg_match('/duplicat|already (exist|regist)|exists/i', $try->error . ' ' . $try->responseBody) === 1);
    }
}
