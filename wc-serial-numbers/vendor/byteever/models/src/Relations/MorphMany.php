<?php

namespace WooCommerceSerialNumbers\B8\Models\Relations;

use WooCommerceSerialNumbers\B8\Models\Model;
use WooCommerceSerialNumbers\B8\Models\Query;
defined('ABSPATH') || exit;
/**
 * MorphMany relation class.
 *
 * Handles polymorphic one-to-many relationships between models.
 *
 * @since 1.0.0
 * @package \B8\Models
 */
class MorphMany extends HasMany
{
    /**
     * The type column name.
     *
     * @since 1.0.0
     * @var string
     */
    protected $morph_type;
    /**
     * Create a new morph many relation instance.
     *
     * @since 1.0.0
     * @param Model  $_parent    The parent model instance.
     * @param Model  $related    The related model instance.
     * @param string $morph_type The type column name.
     * @param string $morph_id   The id column name.
     * @param string $local_key  The local key on the parent model.
     */
    public function __construct($_parent, $related, $morph_type, $morph_id, $local_key)
    {
        $this->morph_type = $morph_type;
        parent::__construct($_parent, $related, $morph_id, $local_key);
    }
    /**
     * Limit a query to the related rows of the given parent keys and the parent's type.
     *
     * @since 1.0.0
     * @param Query              $query The query.
     * @param array<int, string> $keys  The parent keys; none matches nothing.
     * @return Query
     */
    protected function add_constraints(Query $query, array $keys): Query
    {
        return parent::add_constraints($query, $keys)->where($this->morph_type, '=', $this->parent->get_object_type());
    }
    /**
     * Set the parent's type and key on a model being created.
     *
     * @since 1.0.0
     * @param Model $model The model being created.
     * @return Model The modified model.
     */
    protected function set_foreign_attributes($model): Model
    {
        $model->set($this->morph_type, $this->parent->get_object_type());
        return parent::set_foreign_attributes($model);
    }
}