<?php

namespace WooCommerceSerialNumbers\B8\Models\Relations;

use WooCommerceSerialNumbers\B8\Models\Model;
defined('ABSPATH') || exit;
/**
 * MorphTo relation class.
 *
 * Handles polymorphic inverse relationships between models.
 *
 * @since 1.0.0
 * @package \B8\Models
 */
class MorphTo extends Relation
{
    /**
     * Whether the relation reads one model instead of a list.
     *
     * @since 1.0.0
     * @var bool
     */
    protected $one = true;
    /**
     * The type column name.
     *
     * @since 1.0.0
     * @var string
     */
    protected $morph_type;
    /**
     * Create a new morph to relationship instance.
     *
     * @since 1.0.0
     * @param Model  $child      The child model instance.
     * @param string $morph_type The type column name.
     * @param string $morph_id   The ID column name.
     * @param string $owner_key  The owner key.
     */
    public function __construct($child, $morph_type, $morph_id, $owner_key)
    {
        $this->morph_type = $morph_type;
        $related_class = $child->get_morph_class((string) $child->get($morph_type));
        parent::__construct($child, '' !== $related_class ? new $related_class() : null, $owner_key, $morph_id);
    }
    /**
     * Get the results of the relationship.
     *
     * @since 1.0.0
     * @return Model|null The related model, or null when the type is not in the morph map.
     */
    public function get()
    {
        return $this->related ? parent::get() : null;
    }
    /**
     * Get the count of related models.
     *
     * @since 1.0.0
     * @return int The count; 0 when the type is not in the morph map.
     */
    public function count(): int
    {
        return $this->related ? parent::count() : 0;
    }
    /**
     * Eager load the relation for the given models, one query per type.
     *
     * @since 1.0.0
     * @param array<int, Model> $models   The parent models.
     * @param string            $relation The relation name.
     * @return void
     */
    public function load($models, $relation): void
    {
        $keys = array();
        foreach ($models as $model) {
            if (!empty($model->get($this->morph_type)) && !empty($model->get($this->parent_column))) {
                $keys[$model->get($this->morph_type)][] = $model->get($this->parent_column);
            }
        }
        $dictionary = array();
        foreach ($keys as $type => $ids) {
            $class = $this->parent->get_morph_class((string) $type);
            if ('' !== $class) {
                foreach ((new $class())->new_query()->limit(0)->where($this->related_column, 'IN', array_unique($ids))->get() as $result) {
                    $dictionary[$type][(string) $result->get($this->related_column)] = $result;
                }
            }
        }
        foreach ($models as $model) {
            $model->set_relation($relation, $dictionary[(string) $model->get($this->morph_type)][(string) $model->get($this->parent_column)] ?? null);
        }
    }
    /**
     * Attach a model to the parent.
     *
     * @since 1.0.0
     * @param Model|int $ids The model instance or ID to attach.
     * @return Model
     */
    public function attach($ids): Model
    {
        $model = $ids instanceof Model ? $ids : ($this->related ? $this->related->find($ids) : null);
        if ($model) {
            $this->parent->set($this->morph_type, $model->get_object_type());
            $this->parent->set($this->parent_column, $model->get($this->related_column));
        }
        return $this->parent;
    }
    /**
     * Detach a model from the parent.
     *
     * @since 1.0.0
     * @param Model|int|null $ids The model instance or ID to detach.
     * @return Model
     */
    public function detach($ids = null): Model
    {
        $this->parent->set($this->morph_type, null);
        $this->parent->set($this->parent_column, null);
        return $this->parent;
    }
}