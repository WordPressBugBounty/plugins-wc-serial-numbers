<?php

namespace WooCommerceSerialNumbers\B8\Models\Relations;

use WooCommerceSerialNumbers\B8\Models\Model;
defined('ABSPATH') || exit;
/**
 * MorphToMany relation class.
 *
 * Handles polymorphic many-to-many relationships: a many-to-many relation whose pivot rows also
 * hold the parent's type.
 *
 * @since 1.0.0
 * @package \B8\Models
 */
class MorphToMany extends BelongsToMany
{
    /**
     * The pivot column holding the parent's type.
     *
     * @since 1.0.0
     * @var string
     */
    protected $morph_type;
    /**
     * Create a new morph to many relation instance.
     *
     * @since 1.0.0
     * @param Model  $_parent           The parent model instance.
     * @param Model  $related           The related model instance.
     * @param string $pivot_table       The pivot table name.
     * @param string $morph_name        The morph name; the pivot holds `{name}_type` and `{name}_id`.
     * @param string $related_pivot_key The pivot column holding the related model's key.
     * @param string $parent_key        The key on the parent model.
     * @param string $related_key       The key on the related model.
     */
    public function __construct($_parent, $related, $pivot_table, $morph_name, $related_pivot_key, $parent_key, $related_key)
    {
        $this->morph_type = $morph_name . '_type';
        parent::__construct($_parent, $related, $pivot_table, $related_key, $morph_name . '_id', $related_pivot_key, $parent_key);
    }
    /**
     * Get the fixed column values every pivot row of the relation has: the parent's type.
     *
     * @since 1.0.0
     * @return array<string, mixed>
     */
    protected function get_pivot_columns(): array
    {
        return array($this->morph_type => $this->parent->get_object_type());
    }
}