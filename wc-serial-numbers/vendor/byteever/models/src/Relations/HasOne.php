<?php

namespace WooCommerceSerialNumbers\B8\Models\Relations;

use WooCommerceSerialNumbers\B8\Models\Model;
defined('ABSPATH') || exit;
/**
 * HasOne relation class.
 *
 * Handles one-to-one relationships between models.
 *
 * @since 1.0.0
 * @package \B8\Models
 */
class HasOne extends HasMany
{
    /**
     * Whether the relation reads one model instead of a list.
     *
     * @since 1.0.0
     * @var bool
     */
    protected $one = true;
    /**
     * Fill the parent's related model, or create a new one.
     *
     * @since 1.0.0
     * @param array<string, mixed> $attributes The attributes for the model.
     * @return Model
     */
    public function make($attributes = array()): Model
    {
        $model = $this->get();
        $key = $this->related->get_primary_key();
        return $this->set_foreign_attributes($model ? $model->fill($attributes) : $this->related->make(array_diff_key($attributes, array($key => true))));
    }
}