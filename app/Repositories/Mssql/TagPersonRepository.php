<?php

namespace App\Repositories\Mssql;

use App\Models\TagPerson;

class TagPersonRepository
{
    public function updatePersonTags(?int $personId, ?string $tags): void
    {
        if (!empty($tags)) {
            TagPerson::where('IDPersona', $personId)->delete();
            $tagIds = explode(',', $tags);

            foreach ($tagIds as $tagId) {
                TagPerson::create([
                    'IDPersona' => $personId,
                    'IDTag' => (int)$tagId,
                ]);
            }
        }
    }
}