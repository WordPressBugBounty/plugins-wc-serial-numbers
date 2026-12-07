<?php

namespace WooCommerceSerialNumbers\B8\Models\Relations;

use WooCommerceSerialNumbers\B8\Models\Model;
defined('ABSPATH') || exit;
/**
 * BelongsTo relation class.
 *
 * Handles one-to-many inverse relationships between models.
 *
 * @since 1.0.0
 * @package \B8\Models
 */
class BelongsTo extends Relation
{
    /**
     * Whether the relation reads one model instead of a list.
     *
     * @since 1.0.0
     * @var bool
     */
    protected $one = true;
    /**
     * Create a new belongs to relation instance.
     *
     * @since 1.0.0
     * @param Model  $related     The related model instance.
     * @param Model  $child       The child model instance.
     * @param string $foreign_key The foreign key on the child model.
     * @param string $owner_key   The key on the related model.
     */
    public function __construct($related, $child, $foreign_key, $owner_key)
    {
        parent::__construct($child, $related, $owner_key, $foreign_key);
    }
    /**
     * Save a model and set it as the child's related model.
     *
     * @since 1.0.0
     * @param Model $model The model to save.
     * @return Model|\WP_Error
     */
    public function save($model)
    {
        $result = parent::save($model);
        if (is_wp_error($result)) {
            return $result;
        }
        $this->attach($result);
        return $result;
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
        $this->parent->set($this->parent_column, $ids instanceof Model ? $ids->get($this->related_column) : $ids);
        if ($ids instanceof Model) {
            $this->parent->set_relation($this->get_relation_name(), $ids);
        } else {
            $this->parent->unset_relation($this->get_relation_name());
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
        $this->parent->set($this->parent_column, null);
        $this->parent->unset_relation($this->get_relation_name());
        return $this->parent;
    }
}