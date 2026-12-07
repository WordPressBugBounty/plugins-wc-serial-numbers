<?php

namespace WooCommerceSerialNumbers\B8\Models\Relations;

use WooCommerceSerialNumbers\B8\Models\Model;
use WooCommerceSerialNumbers\B8\Models\Query;
use WooCommerceSerialNumbers\B8\Models\Table;
defined('ABSPATH') || exit;
/**
 * BelongsToMany relation class.
 *
 * Handles many-to-many relationships stored in a pivot table.
 *
 * @since 1.0.0
 * @package \B8\Models
 */
class BelongsToMany extends Relation
{
    /**
     * The pivot table name, without the prefix.
     *
     * @since 1.0.0
     * @var string
     */
    protected $pivot_table;
    /**
     * The pivot column holding the parent's key.
     *
     * @since 1.0.0
     * @var string
     */
    protected $foreign_pivot_key;
    /**
     * The pivot column holding the related model's key.
     *
     * @since 1.0.0
     * @var string
     */
    protected $related_pivot_key;
    /**
     * Create a new belongs to many relation instance.
     *
     * @since 1.0.0
     * @param Model       $_parent           The parent model instance.
     * @param Model       $related           The related model instance.
     * @param string|null $pivot_table       The pivot table name; `{parent type}_{related type}` by default.
     * @param string|null $related_key       The key on the related model.
     * @param string|null $foreign_pivot_key The pivot column holding the parent's key; `{parent type}_{parent key}` by default.
     * @param string|null $related_pivot_key The pivot column holding the related model's key; `{related type}_{related key}` by default.
     * @param string|null $parent_key        The key on the parent model.
     */
    public function __construct($_parent, $related, $pivot_table = null, $related_key = null, $foreign_pivot_key = null, $related_pivot_key = null, $parent_key = null)
    {
        $this->pivot_table = $pivot_table ?? $_parent->get_object_type() . '_' . $related->get_object_type();
        $this->foreign_pivot_key = $foreign_pivot_key ?? $_parent->get_object_type() . '_' . $_parent->get_primary_key();
        $this->related_pivot_key = $related_pivot_key ?? $related->get_object_type() . '_' . $related->get_primary_key();
        parent::__construct($_parent, $related, $related_key ?? $related->get_primary_key(), $parent_key ?? $_parent->get_primary_key());
    }
    /**
     * Get the fixed column values every pivot row of the relation has.
     *
     * @since 1.0.0
     * @return array<string, mixed>
     */
    protected function get_pivot_columns(): array
    {
        return array();
    }
    /**
     * Limit a query to the related rows the pivot links to the given parent keys.
     *
     * @since 1.0.0
     * @param Query              $query The query.
     * @param array<int, string> $keys  The parent keys; none matches nothing.
     * @return Query
     */
    protected function add_constraints(Query $query, array $keys): Query
    {
        $query->join($this->pivot_table, $this->qualify_column($this->related_pivot_key, $this->pivot_table), '=', $this->qualify_column($this->related_column));
        $query->where($this->qualify_column($this->foreign_pivot_key, $this->pivot_table), 'IN', $keys);
        foreach ($this->get_pivot_columns() as $column => $value) {
            $query->where($this->qualify_column($column, $this->pivot_table), '=', $value);
        }
        return $query;
    }
    /**
     * Get the WHERE clause matching the pivot rows of the given parent keys.
     *
     * @since 1.0.0
     * @param array<int, mixed> $keys The parent keys.
     * @return string
     */
    protected function get_pivot_where(array $keys): string
    {
        global $wpdb;
        $where = $wpdb->prepare('%i IN (' . implode(',', array_fill(0, count($keys), '%s')) . ')', array_merge(array($this->foreign_pivot_key), array_values($keys)));
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- One %s placeholder per key.
        foreach ($this->get_pivot_columns() as $column => $value) {
            $where .= $wpdb->prepare(' AND %i = %s', $column, $value);
        }
        return $where;
    }
    /**
     * Eager load the relation for the given parent models: one query for the pivot rows, one for the related rows.
     *
     * Each parent's list follows the order of the related query, as a lazy read does.
     *
     * @since 1.0.0
     * @param array<int, Model> $models   The parent models.
     * @param string            $relation The relation name.
     * @return void
     */
    public function load($models, $relation): void
    {
        global $wpdb;
        $keys = array_unique(array_filter(wp_list_pluck($models, $this->parent_column)));
        $parents = array();
        if (!empty($keys)) {
            $pivots = $wpdb->get_results($wpdb->prepare('SELECT %i, %i FROM %i WHERE ', $this->foreign_pivot_key, $this->related_pivot_key, (new Table($this->pivot_table))->get_table_name()) . $this->get_pivot_where($keys));
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The WHERE clause is prepared by get_pivot_where().
            foreach ($pivots as $pivot) {
                $parents[(string) $pivot->{$this->related_pivot_key}][] = (string) $pivot->{$this->foreign_pivot_key};
            }
        }
        $dictionary = array();
        if (!empty($parents)) {
            foreach ($this->related->new_query()->limit(0)->where($this->related_column, 'IN', array_keys($parents))->get() as $result) {
                foreach ($parents[(string) $result->get($this->related_column)] ?? array() as $key) {
                    $dictionary[$key][] = $result;
                }
            }
        }
        foreach ($models as $model) {
            $model->set_relation($relation, $dictionary[(string) $model->get($this->parent_column)] ?? array());
        }
    }
    /**
     * Delete the parent's pivot rows of the relation; the related models are kept.
     *
     * @since 1.0.0
     * @return void
     */
    public function delete()
    {
        $this->detach(null);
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
        return $this->related->new_instance($attributes);
    }
    /**
     * Save a model and attach it to the parent.
     *
     * @since 1.0.0
     * @param Model $model The model to save.
     * @return Model|\WP_Error
     */
    public function save($model)
    {
        $result = $model->save();
        if (is_wp_error($result)) {
            return $result;
        }
        $this->attach($model);
        return $model;
    }
    /**
     * Attach related models to the parent: one read of the parent's pivot rows, one INSERT for the missing ones.
     *
     * @since 1.0.0
     * @param Model|int|string|array<int, Model|int|string> $ids              The models or IDs to attach.
     * @param array<string, mixed>                          $pivot_attributes Additional pivot columns.
     * @return Model
     */
    public function attach($ids, $pivot_attributes = array()): Model
    {
        global $wpdb;
        $key = $this->parent->get($this->parent_column);
        $ids = $this->parse_ids($ids);
        if (empty($ids)) {
            return $this->parent;
        }
        if (empty($key)) {
            _doing_it_wrong(__METHOD__, 'Save the parent before attaching related models.', '1.0.0');
            return $this->parent;
        }
        $table = (new Table($this->pivot_table))->get_table_name();
        $ids = array_diff($ids, $this->parse_ids($wpdb->get_col($wpdb->prepare('SELECT %i FROM %i WHERE ', $this->related_pivot_key, $table) . $this->get_pivot_where(array($key)))));
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The WHERE clause is prepared by get_pivot_where().
        if (empty($ids)) {
            return $this->parent;
        }
        $rows = array();
        $values = array();
        foreach ($ids as $id) {
            $row = array_merge($pivot_attributes, array($this->foreign_pivot_key => $key, $this->related_pivot_key => $id), $this->get_pivot_columns());
            $rows[] = '(' . implode(',', array_map(fn($value) => null === $value ? 'NULL' : '%s', $row)) . ')';
            $values = array_merge($values, array_values(array_filter($row, fn($value) => null !== $value)));
        }
        $wpdb->query($wpdb->prepare('INSERT INTO %i (' . implode(',', array_fill(0, count($row), '%i')) . ') VALUES ' . implode(',', $rows), array_merge(array($table), array_keys($row), $values)));
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- One %i per column and one %s per non-null value.
        return $this->parent;
    }
    /**
     * Detach related models from the parent in one DELETE; all of the relation's when no IDs are given.
     *
     * @since 1.0.0
     * @param Model|int|string|array<int, Model|int|string>|null $ids The models or IDs to detach.
     * @return Model
     */
    public function detach($ids = null): Model
    {
        global $wpdb;
        $key = $this->parent->get($this->parent_column);
        $ids = null === $ids ? $this->get_current_ids() : $this->parse_ids($ids);
        if (empty($ids)) {
            return $this->parent;
        }
        if (empty($key)) {
            _doing_it_wrong(__METHOD__, 'Save the parent before detaching related models.', '1.0.0');
            return $this->parent;
        }
        $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE ', (new Table($this->pivot_table))->get_table_name()) . $this->get_pivot_where(array($key)) . $wpdb->prepare(' AND %i IN (' . implode(',', array_fill(0, count($ids), '%s')) . ')', array_merge(array($this->related_pivot_key), $ids)));
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- One %s placeholder per id; the WHERE clause is prepared by get_pivot_where().
        return $this->parent;
    }
    /**
     * Sync the relation to exactly the given models or IDs.
     *
     * @since 1.0.0
     * @param Model|int|string|array<int, Model|int|string> $ids The models or IDs to keep.
     * @return array{attached: array<int, int|string>, detached: array<int, int|string>} The attached and detached IDs.
     */
    public function sync($ids): array
    {
        $ids = $this->parse_ids($ids);
        $current = $this->get_current_ids();
        $result = array('attached' => array_values(array_diff($ids, $current)), 'detached' => array_values(array_diff($current, $ids)));
        $this->attach($result['attached']);
        $this->detach($result['detached']);
        return $result;
    }
    /**
     * Attach the given models or IDs that are not attached and detach those that are.
     *
     * @since 1.0.0
     * @param Model|int|string|array<int, Model|int|string> $ids The models or IDs to toggle.
     * @return array{attached: array<int, int|string>, detached: array<int, int|string>} The attached and detached IDs.
     */
    public function toggle($ids): array
    {
        $ids = $this->parse_ids($ids);
        $current = $this->get_current_ids();
        $result = array('attached' => array_values(array_diff($ids, $current)), 'detached' => array_values(array_intersect($ids, $current)));
        $this->attach($result['attached']);
        $this->detach($result['detached']);
        return $result;
    }
    /**
     * Get the IDs the relation currently reads for the parent, including what the relation chains on.
     *
     * @since 1.0.0
     * @return array<int, int|string>
     */
    protected function get_current_ids(): array
    {
        global $wpdb;
        if (empty($this->parent->get($this->parent_column))) {
            return array();
        }
        return $this->parse_ids(wp_list_pluck((clone $this->query)->select(array($wpdb->prepare('%i.%i', $this->pivot_table, $this->related_pivot_key)))->get(), $this->related_pivot_key));
    }
    /**
     * Turn models, IDs, lists and comma-separated strings into a list of unique keys; numeric keys become integers.
     *
     * @since 1.0.0
     * @param mixed $ids The models or IDs.
     * @return array<int, int|string>
     */
    protected function parse_ids($ids): array
    {
        $ids = array_map(fn($id) => $id instanceof Model ? $id->get($this->related_column) : $id, is_array($ids) ? $ids : array($ids));
        return array_values(array_unique(array_map(fn($id) => is_numeric($id) ? (int) $id : $id, array_filter(wp_parse_list(implode(',', $ids))))));
    }
}