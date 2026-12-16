<?php

declare(strict_types=1);

namespace App\Form;

use OpenApi\Attributes as OA;
use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Required;

#[OA\Schema(schema: 'LeadForm')]
#[FromBody]
final class LeadForm extends AbstractInput
{
    #[OA\Property(example: '11111111-1111-1111-1111-111111111111')]
//    #[Required]
    public ?string $public_id = null;

    #[OA\Property(example: '+441268272099')]
    public ?string $phone = null;

    #[OA\Property(example: 'tom@example.com')]
    public ?string $email = null;

    #[OA\Property(example: 'Tom')]
    public ?string $first_name = null;

    #[OA\Property(example: 'Hardy')]
    public ?string $last_name = null;

    #[OA\Property(example: 'secret12')]
    public ?string $password = null;

    #[OA\Property(example: '1.1.1.1')]
    public ?string $ip = null;

    #[OA\Property(example: 'GB')]
    public ?string $country_code = null;

    #[OA\Property(example: 'en')]
    public ?string $language = null;

    #[OA\Property(example: 'funnel-name')]
    public ?string $funnel = null;

    #[OA\Property(example: 'FB')]
    public ?string $source = null;

    public ?array $meta = null;

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $payload = get_object_vars($this);
        unset($payload['public_id']);

        return array_filter(
            $payload,
            static fn (mixed $value): bool => $value !== null,
        );
    }
}
