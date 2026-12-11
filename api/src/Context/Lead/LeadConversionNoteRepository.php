<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<LeadConversionNote>
 */
class LeadConversionNoteRepository extends Repository
{
    /**
     * @param list<string> $uuids
     * @return Collection<int, LeadConversionNote>
     */
    public function rejectionsOf(array $uuids): Collection
    {
        /** @var list<LeadConversionNote> $notes */
        $notes = $uuids === [] ? [] : array_values($this->select()
            ->where(['leadUuid' => ['in' => $uuids], 'outcome' => LeadStatus::Rejected->value])
            ->orderBy('createdAt')
            ->fetchAll());

        return new ArrayCollection($notes);
    }
}