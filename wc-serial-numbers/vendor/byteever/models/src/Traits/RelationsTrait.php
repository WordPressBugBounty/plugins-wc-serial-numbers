<?php

namespace WooCommerceSerialNumbers\B8\Models\Traits;

use WooCommerceSerialNumbers\B8\Models\Model;
use WooCommerceSerialNumbers\B8\Models\Relations\BelongsTo;
use WooCommerceSerialNumbers\B8\Models\Relations\BelongsToMany;
use WooCommerceSerialNumbers\B8\Models\Relations\HasMany;
use WooCommerceSerialNumbers\B8\Models\Relations\HasOne;
use WooCommerceSerialNumbers\B8\Models\Relations\MorphMany;
use WooCommerceSerialNumbers\B8\Models\Relations\MorphTo;
use WooCommerceSerialNumbers\B8\Models\Relations\MorphToMany;
use WooCommerceSerialNumbers\B8\Models\Relations\Relation;
defined('ABSPATH') || exit;
/**
 * Relations trait.
 *
 * Provides relationship management functionality for models.
 *
 * @since 1.0.0
 * @package \B8\Models
 */
trait RelationsTrait
{
    /**
     * Relations data.
     *
     * @since 1.0.0
     * @var array<string, mixed>
     */
    protected $relations = array();
    /**
     * Object types a morph column may name, mapped to their model class.
     *
     * @since 1.0.0
     * @var array<string, class-string<Model>>
     */
    protected static $morph_map = array();
    /**
     * Get the model class of an object type a morph column names.
     *
     * @since 2.1.1
     * @param string $type The object type.
     * @return class-string<Model>|'' The model class, or an empty string when the type has none.
     */
    public function get_morph_class(string $type): string
    {
        $map = static::$morph_map;
        if ($this->hook_status && !empty($this->hook_prefix)) {
            /**
             * Filters the object types a morph column may name, mapped to their model class.
             *
             * The dynamic portion of the hook name, `$hook_prefix`, refers to the plugin's
             * hook prefix, so every model of the plugin passes through the same filter.
             *
             * @since 2.1.1
             *
             * @param array $map Object type to model class.
             */
            $map = apply_filters("{$this->hook_prefix}_models_morph_map", $map);
        }
        $class = ((array) $map)[$type] ?? '';
        return is_string($class) && is_subclass_of($class, Model::class) ? $class : '';
    }
    /**
     * Has one relation.
     *
     * @since 1.0.0
     * @param class-string<\WooCommerceSerialNumbers\B8\Models\Model> $related     Related model class name.
     * @param string|null                    $foreign_key Optional. For example 'product_id' in the related model.
     * @param string|null                    $local_key   Optional. For example 'id' in the parent model.
     * @return HasOne
     */
    protected function has_one($related, ?string $foreign_key = null, ?string $local_key = null): HasOne
    {
        $instance = new $related();
        $foreign_key = $foreign_key ?? $this->get_object_type() . '_' . $this->get_primary_key();
        $local_key = $local_key ?? $this->get_primary_key();
        return new HasOne($this, $instance, $foreign_key, $local_key);
    }
    /**
     * Has many relation.
     *
     * @since 1.0.0
     * @param class-string<\WooCommerceSerialNumbers\B8\Models\Model> $related     Related model class name.
     * @param string|null                    $foreign_key Optional. For example 'product_id' in the related model.
     * @param string|null                    $local_key   Optional. For example 'id' in the parent model.
     * @return HasMany
     */
    protected function has_many($related, ?string $foreign_key = null, ?string $local_key = null): HasMany
    {
        $instance = new $related();
        $foreign_key = $foreign_key ?? $this->get_object_type() . '_' . $this->get_primary_key();
        $local_key = $local_key ?? $this->get_primary_key();
        return new HasMany($this, $instance, $foreign_key, $local_key);
    }
    /**
     * Belongs to relation.
     *
     * @since 1.0.0
     * @param class-string<\WooCommerceSerialNumbers\B8\Models\Model> $related     Related model class name.
     * @param string|null                    $foreign_key Optional. For example 'order_id' in the parent model.
     * @param string|null                    $parent_key  Optional. For example 'id' in the related model.
     * @return BelongsTo
     */
    protected function belongs_to($related, ?string $foreign_key = null, ?string $parent_key = null): BelongsTo
    {
        $instance = new $related();
        $foreign_key = $foreign_key ?? $instance->get_object_type() . '_' . $instance->get_primary_key();
        $parent_key = $parent_key ?? $instance->get_primary_key();
        return new BelongsTo($instance, $this, $foreign_key, $parent_key);
    }
    /**
     * Belongs to many relation, stored in a pivot table.
     *
     * @since 1.0.0
     * @param class-string<\WooCommerceSerialNumbers\B8\Models\Model> $related           Related model class name.
     * @param string|null                    $pivot_table       The pivot table name.
     * @param string|null                    $related_key       Related model key.
     * @param string|null                    $foreign_pivot_key Foreign key of the parent in the pivot table.
     * @param string|null                    $related_pivot_key Foreign key of the related model in the pivot table.
     * @param string|null                    $parent_key        Parent key.
     * @return BelongsToMany
     */
    protected function belongs_to_many($related, ?string $pivot_table = null, ?string $related_key = null, ?string $foreign_pivot_key = null, ?string $related_pivot_key = null, ?string $parent_key = null): BelongsToMany
    {
        return new BelongsToMany($this, new $related(), $pivot_table, $related_key, $foreign_pivot_key, $related_pivot_key, $parent_key);
    }
    /**
     * Morph to relation.
     *
     * @since 1.0.0
     * @param string|null $morph_type Optional. Morph type column name.
     * @param string|null $morph_id   Optional. Morph id column name.
     * @param string|null $owner_key  Optional. Owner key of the related model.
     * @return MorphTo
     */
    protected function morph_to(?string $morph_type = null, ?string $morph_id = null, ?string $owner_key = null): MorphTo
    {
        $morph_type = $morph_type ?? 'morphable_type';
        $morph_id = $morph_id ?? 'morphable_id';
        $owner_key = $owner_key ?? 'id';
        return new MorphTo($this, $morph_type, $morph_id, $owner_key);
    }
    /**
     * Morph many relation.
     *
     * @since 1.0.0
     * @param class-string<\WooCommerceSerialNumbers\B8\Models\Model> $related    Related model class name.
     * @param string|null                    $morph_type Optional. Morph type column name.
     * @param string|null                    $morph_id   Optional. Morph id column name.
     * @param string|null                    $local_key  Optional. Local key of the parent model.
     * @return MorphMany
     */
    protected function morph_many($related, ?string $morph_type = null, ?string $morph_id = null, ?string $local_key = null): MorphMany
    {
        $instance = new $related();
        $morph_type = $morph_type ?? 'morphable_type';
        $morph_id = $morph_id ?? 'morphable_id';
        $local_key = $local_key ?? $this->get_primary_key();
        return new MorphMany($this, $instance, $morph_type, $morph_id, $local_key);
    }
    /**
     * Morph to many relation (polymorphic many-to-many).
     *
     * @since 1.0.0
     * @param class-string<\WooCommerceSerialNumbers\B8\Models\Model> $related           Related model class name.
     * @param string                         $pivot_table       Pivot table name without prefix.
     * @param string                         $morph_name        Morph name prefix (e.g., 'taggable').
     * @param string|null                    $related_pivot_key Foreign key to the related model in the pivot.
     * @param string|null                    $local_key         Local key on the parent model.
     * @param string|null                    $related_key       Key on the related model.
     * @return MorphToMany
     */
    protected function morph_to_many($related, string $pivot_table, string $morph_name, ?string $related_pivot_key = null, ?string $local_key = null, ?string $related_key = null): MorphToMany
    {
        $instance = new $related();
        $related_pivot_key = $related_pivot_key ?? $instance->get_object_type() . '_' . $instance->get_primary_key();
        $local_key = $local_key ?? $this->get_primary_key();
        $related_key = $related_key ?? $instance->get_primary_key();
        return new MorphToMany($this, $instance, $pivot_table, $morph_name, $related_pivot_key, $local_key, $related_key);
    }
    /**
     * Get all the loaded relations for the instance.
     *
     * @since 1.0.0
     * @return array<string, mixed>
     */
    public function get_relations(): array
    {
        return $this->relations;
    }
    /**
     * Set the entire relations array on the model.
     *
     * @since 1.0.0
     * @param array<string, mixed> $relations The relations array.
     * @return $this
     */
    public function set_relations(array $relations): self
    {
        $this->relations = $relations;
        return $this;
    }
    /**
     * Get the given relationship value.
     *
     * @since 1.0.0
     * @param string $key The relation key.
     * @return mixed
     */
    public function get_relation(string $key)
    {
        return $this->relations[$key] ?? null;
    }
    /**
     * Set the given relationship on the model.
     *
     * @since 1.0.0
     * @param string         $relation The relation name.
     * @param mixed|\Closure $value    The value to set, or a closure given the current value.
     * @return $this
     */
    public function set_relation(string $relation, $value): self
    {
        if ($value instanceof \Closure) {
            $this->relations[$relation] = $value($this->get_relation($relation));
        } else {
            $this->relations[$relation] = $value;
        }
        return $this;
    }
    /**
     * Unset the given relation on the model.
     *
     * @since 1.0.0
     * @param string $relation The relation name.
     * @return $this
     */
    public function unset_relation(string $relation): self
    {
        unset($this->relations[$relation]);
        return $this;
    }
    /**
     * Determine if the given relation is loaded.
     *
     * @since 1.0.0
     * @param string $key The relation key.
     * @return bool
     */
    public function relation_loaded(string $key): bool
    {
        return array_key_exists($key, $this->relations);
    }
    /**
     * Determine if the given key is a relation method on the model.
     *
     * @since 1.0.0
     * @param string $key The key.
     * @return bool
     */
    public function has_relation(string $key): bool
    {
        if (method_exists(Model::class, $key) || method_exists($this, "get_{$key}_attribute") || !method_exists($this, $key)) {
            return false;
        }
        $type = (new \ReflectionMethod($this, $key))->getReturnType();
        return $type instanceof \ReflectionNamedType && !$type->isBuiltin() && is_a($type->getName(), Relation::class, true);
    }
    /**
     * Get a relationship value, loading it if necessary.
     *
     * @since 1.0.0
     * @param string $key The relation key.
     * @return mixed The relation value, or null when the key is not a relation.
     */
    public function get_relation_value(string $key)
    {
        if ($this->relation_loaded($key)) {
            return $this->relations[$key];
        }
        if (!$this->has_relation($key)) {
            return null;
        }
        $relation = $this->{$key}();
        if (!$relation instanceof Relation) {
            return null;
        }
        $results = $relation->get();
        $this->set_relation($key, $results);
        return $results;
    }
    /**
     * Load the given relationships for the model.
     *
     * @since 1.0.0
     * @param array<int, string>|string $relations The relations to load.
     * @return $this
     */
    public function load_relations($relations): self
    {
        $args = func_get_args();
        if (is_string($args[0])) {
            $relations = $args;
        } elseif (!is_array($args[0])) {
            $relations = array($args[0]);
        } else {
            $relations = $args[0];
        }
        foreach ($relations as $relation) {
            if (!$this->relation_loaded($relation)) {
                $this->get_relation_value($relation);
            }
        }
        return $this;
    }
}