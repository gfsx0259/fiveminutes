<?php

declare(strict_types=1);

namespace App\Form;

use OpenApi\Attributes as OA;
use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;

#[OA\Schema(schema: 'AdapterContractForm')]
#[FromBody]
final class AdapterContractForm extends AbstractInput
{
    /** @var list<string> */
    #[OA\Property(type: 'array', items: new OA\Items(type: 'string'), example: ['Authorization'])]
    public array $required_headers = [];

    /** @var list<string> */
    #[OA\Property(type: 'array', items: new OA\Items(type: 'string'), example: ['link_id', 'fname'])]
    public array $required_fields = [];

    #[OA\Property(example: '/api/v3/integration?api_token=any')]
    public ?string $ingest_path = null;

    #[OA\Property(example: '/api/v3/get-leads?api_token=any')]
    public ?string $status_path = null;

    #[OA\Property(example: '/api/pull/customers?type=4')]
    public ?string $deposit_path = null;

    /**
     * Partner-shaped POST body for ingest (response_spec). Placeholders: {{lead.id}},
     * {{lead.external_id}}, {{lead.login_url}}, plus payload keys.
     *
     * @var array<string, mixed>|list<mixed>|null
     */
    #[OA\Property(
        type: 'object',
        example: [
            'success' => true,
            'id' => '{{lead.id}}',
            'autologin' => '{{lead.login_url}}',
        ],
        nullable: true,
    )]
    public ?array $ingest_template = null;

    /**
     * Body when the dummy should fail response_spec.ok (HTTP 200). Query reject=1 or header X-Dummy-Reject.
     *
     * @var array<string, mixed>|list<mixed>|null
     */
    #[OA\Property(
        type: 'object',
        example: [
            'success' => false,
            'message' => 'rejected by dummy',
        ],
        nullable: true,
    )]
    public ?array $ingest_reject_template = null;

    /**
     * Partner-shaped GET body. Placeholders: {{lead.id}}, {{lead.status}},
     * {{lead.created_at}}, {{lead.link_id}}, {{lead.external_id}}, plus payload keys.
     *
     * @var array<string, mixed>|list<mixed>|null
     */
    #[OA\Property(
        type: 'object',
        example: [
            'success' => true,
            'data' => [
                [
                    'id' => '{{lead.id}}',
                    'link_id' => '{{lead.link_id}}',
                    'registration_date' => '{{lead.created_at}}',
                    'status' => '{{lead.status}}',
                ],
            ],
        ],
        nullable: true,
    )]
    public ?array $status_template = null;

    /** @var list<string> */
    #[OA\Property(
        description: 'Partner status dictionary for the dummy leads select. Empty = Elnopy-like default.',
        type: 'array',
        items: new OA\Items(type: 'string'),
        example: ['new', 'Call Back', 'No Interest'],
    )]
    public array $status_values = [];

    /**
     * Partner-shaped FTD/deposit poll body. Same placeholders as status_template.
     * Empty = status_template. Only leads marked deposited are expanded.
     *
     * @var array<string, mixed>|list<mixed>|null
     */
    #[OA\Property(
        type: 'object',
        example: [
            'success' => true,
            'data' => [
                [
                    'id' => '{{lead.id}}',
                    'link_id' => '{{lead.link_id}}',
                    'deposited' => '{{lead.deposited}}',
                ],
            ],
        ],
        nullable: true,
    )]
    public ?array $deposit_template = null;
}
