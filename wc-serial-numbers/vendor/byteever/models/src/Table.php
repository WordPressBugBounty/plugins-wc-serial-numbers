<?php

namespace WooCommerceSerialNumbers\B8\Models;

use WooCommerceSerialNumbers\B8\Models\Traits\CacheableTrait;
use WooCommerceSerialNumbers\B8\Models\Traits\HookableTrait;
use WooCommerceSerialNumbers\B8\Models\Utilities\StringUtil;
defined('ABSPATH') || exit;
/**
 * Table class.
 *
 * One database table: its rows, its row cache and its meta table.
 *
 * @since 1.0.0
 * @package \B8\Models
 */
class Table
{
    use CacheableTrait;
    use HookableTrait;
    /**
     * The table name.
     *
     * @example 'accounts', 'transactions'
     *
     * @since 1.0.0
     * @var string
     */
    protected $table;
    /**
     * The primary key for the table, an integer column.
     *
     * @example 'id', 'account_id'
     *
     * @since 1.0.0
     * @var string
     */
    protected $primary_key = 'id';
    /**
     * The table columns, optionally with their value format; stored as name => format.
     *
     * @example ['id', 'name', 'email', 'created_at']
     * @example ['id' => '%d', 'name' => '%s', 'amount' => '%f']
     *
     * @since 1.0.0
     * @var array<int|string, string>
     */
    protected $columns = array();
    /**
     * Meta type declaration for the object.
     *
     * @example 'account', 'transaction', true to derive it from the table name, or false
     *
     * @since 1.0.0
     * @var string|bool
     */
    protected $meta_type = false;
    /**
     * Object type for hooks.
     *
     * @since 1.0.0
     * @var string
     */
    protected $object_type;
    /**
     * Hook prefix for the table.
     *
     * @since 1.0.0
     * @var string
     */
    protected $hook_prefix;
    /**
     * The cache group for the object type.
     *
     * @since 1.0.0
     * @var string
     */
    protected $cache_group;
    /**
     * Default query variables passed to the Query class.
     *
     * @example ['orderby' => 'created_at', 'order' => 'DESC']
     * @example ['status' => 'active', 'per_page' => 25]
     *
     * @since 1.0.0
     * @var array<string, mixed>
     */
    protected $query_vars = array();
    /**
     * The searchable attributes.
     *
     * @example ['name', 'email', 'description']
     *
     * @since 1.0.0
     * @var array<int, string>
     */
    protected $searchable = array();
    /**
     * Static instances cache for performance.
     *
     * @example ['Account' => [...], 'Transaction' => [...]]
     *
     * @since 1.0.0
     * @var array<string, array<string, mixed>>
     */
    private static $instances = array();
    /**
     * Table constructor.
     *
     * @since 1.0.0
     *
     * @param string $table Table name for a one-off table; a subclass declares its table instead.
     */
    public function __construct($table = '')
    {
        if ('' === $table) {
            $this->initialize();
            return;
        }
        $this->table = $table;
        $this->object_type = '';
        $this->cache_group = '';
        $this->hook_prefix = '';
    }
    /**
     * Initialize the table instance.
     *
     * Manages caching and property assignment for table instances.
     * Checks for cached instances and calls bootstrap if needed.
     *
     * @since 1.0.0
     * @return void
     */
    protected function initialize()
    {
        $class = static::class;
        $exclude = array('original', 'relations');
        if (!isset(self::$instances[$class])) {
            $original = get_object_vars($this);
            $this->bootstrap();
            /**
             * Fires when bootstrapping a table for meta key registration.
             *
             * Allows external code to register meta keys for the table.
             *
             * @since 1.0.0
             *
             * @param static $table The table instance.
             */
            $this->do_action('init', $this);
            foreach (get_object_vars($this) as $prop => $value) {
                if (!in_array($prop, $exclude, true) && (!array_key_exists($prop, $original) || $original[$prop] !== $value)) {
                    self::$instances[$class][$prop] = $value;
                }
            }
        }
        foreach (self::$instances[$class] ?? array() as $prop => $value) {
            if (property_exists($this, $prop)) {
                $this->{$prop} = $value;
            }
        }
    }
    /**
     * Bootstrap the table's settings.
     *
     * @since 1.0.0
     * @return void
     */
    protected function bootstrap()
    {
        global $wpdb;
        $class_name = basename(str_replace('\\', '/', static::class));
        if (empty($this->object_type)) {
            $this->object_type = strtolower($class_name);
        }
        if (empty($this->hook_prefix)) {
            $this->hook_prefix = strtolower($class_name);
        }
        if (empty($this->table)) {
            $this->table = StringUtil::snake(StringUtil::pluralize($class_name));
        }
        if (empty($this->cache_group)) {
            $this->cache_group = $this->table;
        }
        $columns = array();
        foreach ($this->columns as $column => $format) {
            if (is_int($column)) {
                $columns[$format] = '%s';
            } else {
                $columns[$column] = in_array($format, array('%d', '%f', '%s'), true) ? $format : '%s';
            }
        }
        $this->columns = $columns;
        if (true === $this->meta_type) {
            $this->meta_type = StringUtil::singularize($this->table);
        }
        // If meta type is set and meta table doesn't exist, add it to wpdb.
        if (false !== $this->meta_type && !_get_meta_table($this->meta_type)) {
            $meta_table = $this->meta_type . 'meta';
            $wpdb->tables[] = $meta_table;
            $wpdb->{$meta_table} = $wpdb->prefix . $meta_table;
        }
        if (false !== $this->meta_type) {
            foreach (array('added', 'updated', 'deleted') as $action) {
                add_action("{$action}_{$this->meta_type}_meta", function () {
                    wp_cache_set_last_changed($this->cache_group);
                });
            }
        }
        // Ensure primary key is in columns.
        if (!empty($this->columns) && !isset($this->columns[$this->primary_key])) {
            $this->columns[$this->primary_key] = '%d';
        }
    }
    /**
     * Get the query object for the table.
     *
     * @since 1.0.0
     *
     * @param array<string, mixed>|string|null $args Optional. Query vars as an array or query string, set as given.
     *
     * @return ($args is null ? Query<$this> : array<int, mixed>|int) Query object, or the items/count when args are given.
     */
    public function new_query($args = null)
    {
        $query = new Query($this, is_null($args) ? array() : $args);
        return is_null($args) ? $query : $query->get();
    }
    /**
     * Create a row in the database.
     *
     * @since 1.0.0
     *
     * @param array<string, mixed> $data Data to be inserted.
     *
     * @return \WP_Error|int The ID of the inserted row, or WP_Error on failure.
     */
    public function insert_row($data)
    {
        global $wpdb;
        $data = empty($this->columns) ? $data : array_intersect_key($data, $this->columns);
        // maybe_serialize( null ) would store the literal string 'N;' instead of SQL NULL.
        $data = array_map(static fn($value) => is_null($value) ? null : maybe_serialize($value), $data);
        if (false === $wpdb->insert($this->get_table_name(), $data)) {
            return new \WP_Error('db_insert_error', 'Could not insert the item into the database.', array('db_error' => $wpdb->last_error));
        }
        if ($this->cache_group) {
            wp_cache_set_last_changed($this->cache_group);
        }
        return $wpdb->insert_id;
    }
    /**
     * Get a row by its primary key, or return a row object as given.
     *
     * @since 1.0.0
     *
     * @param mixed $row Primary key value, or a row object.
     *
     * @return object|null The row, or null when not found.
     */
    public function get_row($row)
    {
        global $wpdb;
        if (is_object($row)) {
            return $row;
        }
        $row = (int) $row;
        if (!$row) {
            return null;
        }
        if ($this->cache_group && $this->caching_status) {
            $data = $this->get_cache($row);
            if (is_object($data)) {
                return $data;
            }
        }
        $data = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE %i = %s LIMIT 1', $this->get_table_name(), $this->primary_key, $row));
        if (!$data) {
            return null;
        }
        if ($this->cache_group && $this->caching_status) {
            $this->set_cache($row, $data);
        }
        return $data;
    }
    /**
     * Update a row in the database.
     *
     * @since 1.0.0
     *
     * @param int                  $id   ID of the row to be updated.
     * @param array<string, mixed> $data Data to be updated.
     *
     * @return \WP_Error|bool True on success, or WP_Error on failure.
     * @global \wpdb $wpdb WordPress database abstraction object.
     */
    public function update_row($id, $data)
    {
        global $wpdb;
        $data = empty($this->columns) ? $data : array_intersect_key($data, $this->columns);
        // maybe_serialize( null ) would store the literal string 'N;' instead of SQL NULL.
        $data = array_map(static fn($value) => is_null($value) ? null : maybe_serialize($value), $data);
        if (false === $wpdb->update($this->get_table_name(), $data, array($this->primary_key => $id))) {
            return new \WP_Error('db_update_error', 'Could not update the item in the database.', array('db_error' => $wpdb->last_error));
        }
        if ($this->cache_group) {
            $this->delete_cache($id);
            wp_cache_set_last_changed($this->cache_group);
        }
        return true;
    }
    /**
     * Delete a row and its meta from the database.
     *
     * @since 1.0.0
     *
     * @param int $id ID of the row to be deleted.
     *
     * @return \WP_Error|bool True on success, or WP_Error on failure.
     * @global \wpdb $wpdb WordPress database abstraction object.
     */
    public function delete_row($id)
    {
        global $wpdb;
        if (false === $wpdb->delete($this->get_table_name(), array($this->primary_key => $id))) {
            return new \WP_Error('db_delete_error', 'Could not delete the item from the database.', array('db_error' => $wpdb->last_error));
        }
        $meta_table = $this->get_meta_type() ? _get_meta_table($this->get_meta_type()) : false;
        if ($meta_table) {
            $wpdb->delete($meta_table, array($this->get_meta_type() . '_id' => $id));
            wp_cache_delete($id, $this->get_meta_type() . '_meta');
        }
        if ($this->cache_group) {
            $this->delete_cache($id);
            wp_cache_set_last_changed($this->cache_group);
        }
        return true;
    }
    /**
     * Get the table name.
     *
     * @since 1.0.0
     * @return string
     */
    public function get_table()
    {
        return $this->table;
    }
    /**
     * Get the table name with its database prefix.
     *
     * @since 1.0.0
     * @return string The site's prefix, or the network's for WordPress's global tables.
     */
    public function get_table_name()
    {
        global $wpdb;
        return (in_array($this->table, $wpdb->tables('global', false), true) ? $wpdb->base_prefix : $wpdb->prefix) . $this->table;
    }
    /**
     * Get the primary key for the table.
     *
     * @since 1.0.0
     * @return string
     */
    public function get_primary_key()
    {
        return $this->primary_key;
    }
    /**
     * Get the table columns.
     *
     * @since 1.0.0
     * @return array<int, string>
     */
    public function get_columns()
    {
        return array_map('strval', array_keys($this->columns));
    }
    /**
     * Get the value format of a column.
     *
     * @since 1.0.0
     *
     * @param string $key Column name.
     *
     * @return string The column's format: %d, %f or %s.
     */
    public function get_placeholder(string $key): string
    {
        return $this->columns[$key] ?? '%s';
    }
    /**
     * Get metadata type.
     *
     * @since 1.0.0
     * @return string|false
     */
    public function get_meta_type()
    {
        return is_string($this->meta_type) ? $this->meta_type : false;
    }
    /**
     * Get the object type for the table.
     *
     * @since 1.0.0
     * @return string
     */
    public function get_object_type()
    {
        return $this->object_type;
    }
    /**
     * Get default query variables passed to Query.
     *
     * @since 1.0.0
     * @return array<string, mixed>
     */
    public function get_query_vars()
    {
        return $this->query_vars;
    }
    /**
     * Set default query variables passed to Query.
     *
     * @since 1.0.0
     *
     * @param array<string, mixed> $vars    The query variables to set.
     * @param bool                 $replace Whether to replace existing query vars or merge. Default false.
     *
     * @return $this
     */
    public function set_query_vars($vars, $replace = false)
    {
        $this->query_vars = $replace ? $vars : array_merge($this->query_vars, $vars);
        return $this;
    }
    /**
     * Get the searchable properties.
     *
     * @since 1.0.0
     * @return array<int, string>
     */
    public function get_searchable()
    {
        return $this->searchable;
    }
    /**
     * Set the searchable properties.
     *
     * @since 1.0.0
     *
     * @param array<int, string> $attrs   The properties to set as searchable.
     * @param bool               $replace Whether to replace existing searchable properties or merge. Default false (merge).
     *
     * @return $this
     */
    public function set_searchable($attrs, $replace = false)
    {
        $this->searchable = $replace ? $attrs : array_merge($this->searchable, $attrs);
        return $this;
    }
}