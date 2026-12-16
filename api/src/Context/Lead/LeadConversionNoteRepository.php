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
    private const int CHUNK = 1000;

    /**
     * @param list<string> $uuids
     * @return Collection<int, LeadConversionNote>
     */
    public function rejectionsOf(array $uuids): Collection
    {
        $notes = [];
        foreach (array_chunk($uuids, self::CHUNK) as $chunk) {
            array_push($notes, ...array_values($this->select()
                ->where(['leadUuid' => ['in' => $chunk], 'outcome' => 'rejected'])
                ->orderBy('createdAt')
                ->fetchAll()));
        }

        return new ArrayCollection($notes);
    }
}