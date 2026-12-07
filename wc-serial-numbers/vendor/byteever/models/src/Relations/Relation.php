<?php

namespace WooCommerceSerialNumbers\B8\Models\Relations;

use WooCommerceSerialNumbers\B8\Models\Model;
use WooCommerceSerialNumbers\B8\Models\Query;
use WooCommerceSerialNumbers\B8\Models\Utilities\StringUtil;
defined('ABSPATH') || exit;
/**
 * Base relation class.
 *
 * A relation is described by two columns: the parent column holding the key, and the related
 * column matched against it. The relation reads the parent's key when it is created; create it
 * again after the key changes. A loaded relation is the value read when it was loaded; writes
 * through the relation do not change it.
 *
 * @since 1.0.0
 * @package \B8\Models
 */
abstract class Relation
{
    /**
     * The parent model instance.
     *
     * @since 1.0.0
     * @var Model
     */
    protected $parent;
    /**
     * The related model instance.
     *
     * @since 1.0.0
     * @var Model|null
     */
    protected $related;
    /**
     * The relation's query, limited to the parent's key.
     *
     * @since 1.0.0
     * @var Query<Model>|null
     */
    protected $query;
    /**
     * The column of the parent model that holds the key.
     *
     * @since 1.0.0
     * @var string
     */
    protected $parent_column;
    /**
     * The column of the related model matched against the key.
     *
     * @since 1.0.0
     * @var string
     */
    protected $related_column;
    /**
     * Whether the relation reads one model instead of a list.
     *
     * @since 1.0.0
     * @var bool
     */
    protected $one = false;
    /**
     * Create a new relation instance.
     *
     * @since 1.0.0
     * @param Model      $_parent        The parent model instance.
     * @param Model|null $related        The related model instance.
     * @param string     $related_column The column of the related model matched against the key.
     * @param string     $parent_column  The column of the parent model that holds the key.
     */
    public function __construct($_parent, $related, $related_column, $parent_column)
    {
        $this->parent = $_parent;
        $this->related = $related;
        $this->parent_column = $parent_column;
        $this->related_column = $related_column;
        if ($related) {
            $key = $_parent->get($parent_column);
            $this->query = $this->add_constraints($related->new_query()->limit($this->one ? 1 : 0), empty($key) ? array() : array($key));
        }
    }
    /**
     * Handle dynamic method calls to the relationship.
     *
     * @since 1.0.0
     * @param string            $method The method name.
     * @param array<int, mixed> $args  The method arguments.
     * @return mixed
     * @throws \BadMethodCallException If the method does not exist, or the relation has no related model.
     */
    public function __call($method, $args)
    {
        if ($this->query && method_exists($this->query, $method)) {
            $result = $this->query->{$method}(...$args);
            if ($result === $this->query) {
                return $this;
            }
            return $result;
        }
        throw new \BadMethodCallException(esc_html(sprintf('Call to undefined method %s::%s()', static::class, $method)));
    }
    /**
     * Limit a query to the related rows of the given parent keys.
     *
     * @since 1.0.0
     * @param Query              $query The query.
     * @param array<int, string> $keys  The parent keys; none matches nothing.
     * @return Query
     */
    protected function add_constraints(Query $query, array $keys): Query
    {
        return $query->where($this->related_column, 'IN', $keys);
    }
    /**
     * Get the results of the relationship.
     *
     * @since 1.0.0
     * @return Model|array<int, Model>|null The model, or the list, of the parent; null or an empty list without a key.
     */
    public function get()
    {
        if (empty($this->parent->get($this->parent_column))) {
            return $this->one ? null : array();
        }
        return $this->one ? $this->query->first() : $this->query->get();
    }
    /**
     * Eager load the relation for the given parent models in one query.
     *
     * The related rows are read by key alone, so what the relation chains on applies to lazy reads only.
     *
     * @since 1.0.0
     * @param array<int, Model> $models   The parent models.
     * @param string            $relation The relation name.
     * @return void
     */
    public function load($models, $relation): void
    {
        $keys = array_unique(array_filter(wp_list_pluck($models, $this->parent_column)));
        $dictionary = array();
        if (!empty($keys)) {
            foreach ($this->add_constraints($this->related->new_query()->limit(0), $keys)->get() as $result) {
                $dictionary[(string) $result->get($this->related_column)][] = $result;
            }
        }
        foreach ($models as $model) {
            $results = $dictionary[(string) $model->get($this->parent_column)] ?? array();
            $model->set_relation($relation, $this->one ? $results[0] ?? null : $results);
        }
    }
    /**
     * Apply the relation's key to a model being created.
     *
     * @since 1.0.0
     * @param Model $model The model being created.
     * @return Model The modified model.
     */
    protected function set_foreign_attributes($model): Model
    {
        return $model;
    }
    /**
     * Determine if any related models exist.
     *
     * @since 1.0.0
     * @return bool
     */
    public function exists(): bool
    {
        return $this->count() > 0;
    }
    /**
     * Get the count of related models.
     *
     * @since 1.0.0
     * @return int
     */
    public function count(): int
    {
        return $this->query->count();
    }
    /**
     * Create a new instance of the related model.
     *
     * @since 1.0.0
     * @param array<string, mixed> $attributes The attributes for the new model.
     * @return Model
     */
    public function make($attributes = array()): Model
    {
        $model = $this->related->make($attributes);
        return $this->set_foreign_attributes($model);
    }
    /**
     * Create a new related model and save it to the database.
     *
     * @since 1.0.0
     * @param array<string, mixed> $attributes The attributes for the new model.
     * @return Model|\WP_Error
     */
    public function insert($attributes = array())
    {
        $model = $this->make($attributes);
        return $this->save($model);
    }
    /**
     * Save a new model and set the relationship constraints.
     *
     * @since 1.0.0
     * @param Model $model The model to save.
     * @return Model|\WP_Error
     */
    public function save($model)
    {
        $model = $this->set_foreign_attributes($model);
        $result = $model->save();
        if (is_wp_error($result)) {
            return $result;
        }
        return $model;
    }
    /**
     * Delete the related model.
     *
     * @since 1.0.0
     * @return void
     */
    public function delete()
    {
        $items = $this->get();
        $items = is_array($items) ? $items : array($items);
        foreach ($items as $item) {
            if (is_subclass_of($item, Model::class) && $item->exists()) {
                $item->delete();
            }
        }
    }
    /**
     * Create multiple related models and save them to the database.
     *
     * @since 1.0.0
     * @param array<int, array<string, mixed>> $records The array of attribute arrays for the new models.
     * @return array<int, Model>|\WP_Error Array of created models or WP_Error on failure.
     */
    public function insert_many($records)
    {
        $models = array();
        foreach ($records as $attributes) {
            $model = $this->insert($attributes);
            if (is_wp_error($model)) {
                return $model;
            }
            $models[] = $model;
        }
        return $models;
    }
    /**
     * Save multiple models and set the relationship constraints.
     *
     * @since 1.0.0
     * @param array<int, Model> $models The array of models to save.
     * @return array<int, Model>|\WP_Error Array of saved models or WP_Error on failure.
     */
    public function save_many($models)
    {
        $saved = array();
        foreach ($models as $model) {
            $result = $this->save($model);
            if (is_wp_error($result)) {
                return $result;
            }
            $saved[] = $result;
        }
        return $saved;
    }
    /**
     * Attach a model to the parent.
     *
     * @since 1.0.0
     * @param Model|int|array<int, Model|int> $ids The model instance(s) or ID(s) to attach.
     * @return Model
     */
    public function attach($ids): Model
    {
        // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
        _doing_it_wrong(__METHOD__, 'Method not supported by this relation type', '1.0.0');
        return $this->parent;
    }
    /**
     * Detach a model from the parent.
     *
     * @since 1.0.0
     * @param Model|int|array<int, Model|int>|null $ids The model instance(s) or ID(s) to detach.
     * @return Model
     */
    public function detach($ids = null): Model
    {
        // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
        _doing_it_wrong(__METHOD__, 'Method not supported by this relation type', '1.0.0');
        return $this->parent;
    }
    /**
     * Sync the intermediate tables with a list of IDs or models.
     *
     * @since 1.0.0
     * @param array<int, int> $ids The IDs to sync.
     * @return array<string, mixed>
     */
    public function sync($ids): array
    {
        // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
        _doing_it_wrong(__METHOD__, 'Method not supported by this relation type', '1.0.0');
        return array('attached' => array(), 'detached' => array(), 'updated' => array());
    }
    /**
     * Toggle the intermediate tables with a list of IDs or models.
     *
     * @since 1.0.0
     * @param array<int, int>|int $ids The IDs to toggle.
     * @return array<string, mixed>
     */
    public function toggle($ids): array
    {
        // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
        _doing_it_wrong(__METHOD__, 'Method not supported by this relation type', '1.0.0');
        return array('attached' => array(), 'detached' => array());
    }
    /**
     * Qualify a column name with the table name.
     *
     * @since 1.0.0
     *
     * @param string      $column Column name.
     * @param string|null $table Optional table name. Defaults to related model's table.
     *
     * @return string Qualified column name.
     */
    protected function qualify_column($column, $table = null): string
    {
        if (empty($table)) {
            $table = $this->related->get_table();
        }
        return str_contains($column, '.') ? $column : $table . '.' . $column;
    }
    /**
     * Get the name of the relationship.
     *
     * @since 1.0.0
     * @return string
     */
    protected function get_relation_name(): string
    {
        $name = $this->related->get_object_type();
        return StringUtil::singularize($name);
    }
}