<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Splits captured field values into those written directly onto the user
 * model (keys matching real users-table columns, or fields explicitly marked
 * 'column' => true) and extras handed to the context's applyAttributesUsing
 * hook / stored on the invitation.
 */
final class UserAttributePartitioner
{
    /** @var array<string, list<string>> */
    private array $columnCache = [];

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, FieldDefinition>  $definitions
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}  [$columns, $extras]
     */
    public function partition(Model $user, array $values, array $definitions): array
    {
        $columns = [];
        $extras = [];

        foreach ($values as $key => $value) {
            $isColumn = ($definitions[$key] ?? null)?->column
                ?? in_array($key, $this->columnsFor($user), true);

            if ($isColumn) {
                $columns[$key] = $value;
            } else {
                $extras[$key] = $value;
            }
        }

        return [$columns, $extras];
    }

    /** @return list<string> */
    private function columnsFor(Model $user): array
    {
        return $this->columnCache[$user->getTable()]
            ??= Schema::connection($user->getConnectionName())->getColumnListing($user->getTable());
    }
}
