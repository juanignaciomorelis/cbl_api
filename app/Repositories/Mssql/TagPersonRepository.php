<?php

namespace App\Repositories\Mssql;

use App\Models\TagPerson;

class TagPersonRepository
{
    public function updatePersonTags(?int $personId, string $tags): void
    {
        TagPerson::where('IDPersona', $personId)->delete();

        if (!empty($tags)) {
            $tagIds = explode(',', $tags);

            foreach ($tagIds as $tagId) {
                TagPerson::create([
                    'person_id' => $personId,
                    'tag_id' => (int)$tagId,
                ]);
            }
        }
    }
}