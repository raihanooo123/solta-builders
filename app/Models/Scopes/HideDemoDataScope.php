<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Hides records flagged `is_demo` unless demo data is enabled.
 *
 * @implements Scope<Model>
 */
class HideDemoDataScope implements Scope
{
    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (config('solta.show_demo_data')) {
            return;
        }

        $builder->where($model->qualifyColumn('is_demo'), false);
    }
}
