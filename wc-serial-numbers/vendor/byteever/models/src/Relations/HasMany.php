<?php

namespace WooCommerceSerialNumbers\B8\Models\Relations;

use WooCommerceSerialNumbers\B8\Models\Model;
defined('ABSPATH') || exit;
/**
 * HasMany relation class.
 *
 * Handles one-to-many relationships between models.
 *
 * @since 1.0.0
 * @package \B8\Models
 */
class HasMany extends Relation
{
    /**
     * Set the parent's key on a model being created.
     *
     * @since 1.0.0
     * @param Model $model The model being created.
     * @return Model The modified model.
     */
    protected function set_foreign_attributes($model): Model
    {
        $model->set($this->related_column, $this->parent->get($this->parent_column));
        return $model;
    }
    /**
     * Save a model as the parent's related model.
     *
     * @since 1.0.0
     * @param Model $model The model to save.
     * @return Model|\WP_Error The model, or an error when the parent has no key yet.
     */
    public function save($model)
    {
        if (empty($this->parent->get($this->parent_column))) {
            return new \WP_Error('unsaved_parent', 'Save the parent before saving its related models.');
        }
        return parent::save($model);
    }
    /**
     * Create a new instance of the related model, or fill the parent's existing one whose key is given.
     *
     * @since 1.0.0
     * @param array<string, mixed> $attributes The attributes for the model.
     * @return Model
     */
    public function make($attributes = array()): Model
    {
        $key = $this->related->get_primary_key();
        $found = empty($attributes[$key]) ? null : $this->query->find($attributes[$key]);
        $model = $found instanceof Model ? $found->fill($attributes) : $this->related->make(array_diff_key($attributes, array($key => true)));
        return $this->set_foreign_attributes($model);
    }
}