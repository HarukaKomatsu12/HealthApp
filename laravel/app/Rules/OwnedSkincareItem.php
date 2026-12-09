<?php

namespace App\Rules;

use App\Models\SkincareItem;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class OwnedSkincareItem implements ValidationRule
{
    /**
     * @param  array<int, int>  $alreadySelectedIds
     */
    public function __construct(private array $alreadySelectedIds = []) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $userId = auth()->id();
        $item = SkincareItem::query()->find($value);

        if ($item === null || $userId === null || (int) $item->user_id !== (int) $userId) {
            $fail('選択した用品は使えません。');

            return;
        }

        $alreadySelected = in_array((int) $item->id, $this->alreadySelectedIds, true);
        if ($item->archived_at !== null && ! $alreadySelected) {
            $fail('使用停止の用品は新しく選べません。');
        }
    }
}
