<?php

namespace WooCommerceSerialNumbers\B8\Models;

use WooCommerceSerialNumbers\B8\Models\Utilities\DateUtil;
defined('ABSPATH') || exit;
/**
 * Query builder class.
 *
 * Constructs and executes database queries for tables and models.
 *
 * @since 1.0.0
 * @package \B8\Models
 *
 * @template TModel of Table = Table
 */
class Query
{
    /**
     * The table the query reads; a model is a table.
     *
     * @since 1.0.0
     * @var TModel
     */
    protected $table;
    /**
     * Operator modifiers mapping.
     *
     * @since 1.0.0
     * @var array<string, string>
     */
    protected $modifiers = array(
        // Equality.
        '' => '=',
        'eq' => '=',
        'is' => '=',
        'neq' => '!=',
        'is_not' => '!=',
        'not' => '!=',
        // Comparison.
        'lt' => '<',
        'lte' => '<=',
        'gt' => '>',
        'gte' => '>=',
        'between' => 'BETWEEN',
        'not_between' => 'NOT BETWEEN',
        // String matching.
        'like' => 'LIKE',
        'contains' => 'LIKE',
        'not_like' => 'NOT LIKE',
        'not_contains' => 'NOT LIKE',
        'starts_with' => 'STARTS WITH',
        'ends_with' => 'ENDS WITH',
        // Set operations.
        'in' => 'IN',
        'includes' => 'IN',
        'not_in' => 'NOT IN',
        'excludes' => 'NOT IN',
        'in_set' => 'FIND IN SET',
        'not_in_set' => 'NOT FIND IN SET',
        // Null checks.
        'null' => 'IS NULL',
        'is_empty' => 'IS NULL',
        'exists' => 'IS NOT NULL',
        'not_exists' => 'IS NULL',
        'not_null' => 'IS NOT NULL',
        'is_not_empty' => 'IS NOT NULL',
        // Boolean.
        'is_true' => 'IS TRUE',
        'is_false' => 'IS FALSE',
    );
    /**
     * The table's own query vars; they win over the query vars when the query is parsed.
     *
     * @since 1.0.0
     * @var array<string, mixed>
     */
    protected $default_vars = array();
    /**
     * Query vars, parsed once the query has run.
     *
     * @since 1.0.0
     * @var array<string, mixed>
     */
    public $query_vars = array(
        'search' => '',
        'search_columns' => array(),
        'orderby' => array(),
        'order' => 'DESC',
        'per_page' => 100,
        'page' => 0,
        'paged' => 0,
        'include' => array(),
        'exclude' => array(),
        'filters' => array(),
        // Caching.
        'update_item_cache' => true,
        'update_meta_cache' => true,
    );
    /**
     * Vars used by builder methods.
     *
     * @since 1.0.0
     * @var array<string, mixed>
     */
    protected $sql_vars = array(
        'select' => array(),
        'join' => array(),
        'where' => array(),
        'groupby' => array(),
        'having' => array(),
        'orderby' => array(),
        'search_columns' => array(),
        'meta_query' => array(),
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Meta query is optimized in the main query.
        'tax_query' => array(),
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Tax query is optimized in the main query.
        'with' => array(),
        'limit' => null,
        'offset' => 0,
        'count' => false,
    );
    /**
     * SQL clauses.
     *
     * @since 1.0.0
     * @var array<string, string>
     */
    protected $clauses = array('select' => '', 'from' => '', 'join' => '', 'where' => '', 'groupby' => '', 'having' => '', 'orderby' => '', 'limits' => '');
    /**
     * SQL query.
     *
     * @since 1.0.0
     * @var string
     */
    protected $request;
    /**
     * Hash of the query for caching.
     *
     * @since 1.0.0
     * @var string|null
     */
    protected $hash = null;
    /**
     * Cache groups of the tables this query reads through subqueries and joins; empty for a table without one.
     *
     * @since 1.0.0
     * @var array<int, string>
     */
    protected $groups = array();
    /**
     * Query constructor.
     *
     * @since 1.0.0
     *
     * @param Table                       $table The table to query; a model is a table.
     * @param array<string, mixed>|string $args  Query vars as an array or query string, set as given.
     * @phpstan-param TModel $table
     */
    public function __construct(Table $table, $args = array())
    {
        $this->table = $table;
        $this->default_vars = $table->get_query_vars();
        $this->set($args);
    }
    /**
     * Query a table that has no model.
     *
     * @since 1.0.0
     *
     * @param string                    $table Table name without the prefix.
     * @param array<string, mixed>|null $args  The query arguments.
     *
     * @return ($args is null ? Query<Table> : array<int, mixed>|int) Query object, or the rows/count when args are given.
     */
    public static function table(string $table, $args = null)
    {
        return (new Table($table))->new_query($args);
    }
    /**
     * Sets a query var, or the vars of an array or query string, as given.
     *
     * @since 1.0.0
     *
     * @param array<string, mixed>|string $key   Query var name, or the vars as an array or query string.
     * @param mixed                       $value Value when a name is given.
     *
     * @return static Query instance for chaining.
     */
    public function set($key, $value = null): self
    {
        $vars = is_array($key) || 1 === func_num_args() ? wp_parse_args($key) : array($key => $value);
        foreach ($vars as $name => $var) {
            $this->query_vars[$name] = $var;
        }
        return $this;
    }
    /**
     * Set the SELECT clause.
     *
     * @since 1.0.0
     *
     * @param string|array<int, string> $columns Columns to select.
     *
     * @return $this
     */
    public function select($columns): self
    {
        $this->sql_vars['select'] = is_array($columns) ? $columns : preg_split('/\s*,\s*/', trim($columns), -1, PREG_SPLIT_NO_EMPTY);
        return $this;
    }
    /**
     * Add search functionality.
     *
     * @since 1.0.0
     *
     * @param string             $search  Search term.
     * @param array<int, string> $columns Columns to search in.
     *
     * @return $this
     */
    public function search($search, $columns = array()): self
    {
        $this->set('search', $search);
        if (!empty($columns)) {
            $this->sql_vars['search_columns'] = (array) $columns;
        }
        return $this;
    }
    /**
     * Add a JOIN clause.
     *
     * @since 1.0.0
     *
     * @param string|Table $table Table to join, or a table object, whose cache group then keeps the query cacheable.
     * @param string       $first First column for join condition.
     * @param string       $operator Comparison operator for join condition.
     * @param string       $second Second column for join condition.
     * @param string       $type Join type (INNER, LEFT, RIGHT).
     *
     * @return $this
     */
    public function join($table, $first, $operator = '=', $second = null, $type = 'INNER'): self
    {
        if (3 === func_num_args()) {
            $second = $operator;
            $operator = '=';
        }
        $operator = $this->parse_operator($operator);
        $group = $table instanceof Table ? $table->get_cache_group() : '';
        $table = $table instanceof Table ? $table->get_table() : $table;
        $this->sql_vars['join'][] = array('table' => $table, 'condition' => $this->parse_column($first) . " {$operator} " . $this->parse_column((string) $second, $table), 'type' => $type);
        $this->groups[] = $group;
        return $this;
    }
    /**
     * Add a WHERE clause.
     *
     * @since 1.0.0
     *
     * @param string|\Closure $column Column name or closure for nested conditions.
     * @param mixed           $operator Comparison operator or relation for nested groups, or the value when only two arguments are given.
     * @param mixed           $value Value to compare, or a Query selecting one column for `in` and `not_in`.
     * @param string          $boolean Boolean operator to combine with previous conditions (AND/OR).
     *
     * @return $this
     */
    public function where($column, $operator = '=', $value = null, $boolean = 'AND'): self
    {
        if ($column instanceof \Closure) {
            $query = new self($this->table);
            $column($query);
            $this->groups = array_merge($this->groups, $query->groups);
            $conditions = $query->sql_vars['where'];
            if (!empty($conditions)) {
                $conditions['boolean'] = is_string($operator) && 'OR' === strtoupper($operator) ? 'OR' : null;
                $this->sql_vars['where'][] = $conditions;
            }
            return $this;
        }
        // Two arguments: the second is the value, even one spelled like a modifier.
        if (2 === func_num_args()) {
            $value = $operator;
            $operator = is_array($value) ? 'IN' : '=';
        }
        $operator = $this->modifiers[strtolower($operator)] ?? $operator;
        if ($value instanceof self) {
            $operator = in_array(strtoupper($operator), array('NOT IN', '!=', '<>'), true) ? 'NOT IN' : 'IN';
            $this->sql_vars['where'][] = array('column' => $column, 'subquery' => $value->get_subquery('NOT IN' === $operator), 'operator' => $operator, 'boolean' => $boolean);
            $this->groups = array_merge($this->groups, array($value->table->get_cache_group()), $value->groups);
            return $this;
        }
        $this->sql_vars['where'][] = array('column' => $column, 'value' => $value, 'operator' => $operator, 'boolean' => $boolean);
        return $this;
    }
    /**
     * Add a WHERE clause with casting.
     *
     * @since 1.0.0
     *
     * @param string $column Column name.
     * @param mixed  $value Value to compare.
     * @param string $cast Data type to cast to (e.g. 'UNSIGNED, CHAR').
     * @param string $operator Comparison operator.
     * @param string $boolean Boolean operator to combine with previous conditions.
     *
     * @return $this
     */
    public function where_cast($column, $value, $cast, $operator = '=', $boolean = 'AND'): self
    {
        $this->sql_vars['where'][] = array('column' => $column, 'value' => $value, 'operator' => $operator, 'cast' => $cast, 'boolean' => $boolean);
        return $this;
    }
    /**
     * Add a WHERE clause comparing a datetime column by site-local calendar day.
     *
     * @since 1.0.0
     *
     * @param string                                                          $column Column name.
     * @param string                                                          $operator Comparison operator.
     * @param string|\DateTimeInterface|array<int, string|\DateTimeInterface> $value Day as Y-m-d or an instant, or two of them for BETWEEN.
     * @param string                                                          $boolean Boolean operator to combine with previous conditions.
     *
     * @return $this
     */
    public function where_date($column, $operator = '=', $value = null, $boolean = 'AND'): self
    {
        list($operator, $value) = $this->parse_date($value, $operator);
        return $this->where($column, $operator, $value, $boolean);
    }
    /**
     * Add meta query condition.
     *
     * @since 1.0.0
     *
     * @param string|array<int|string, mixed> $key Meta key, or a meta query clause set with its own relation.
     * @param string                          $compare Comparison operator.
     * @param mixed                           $value Meta value.
     *
     * @return $this
     */
    public function where_meta($key, $compare = '=', $value = null): self
    {
        if (is_null($value) && !in_array(strtoupper((string) $compare), array('EXISTS', 'NOT EXISTS'), true)) {
            $value = $compare;
            $compare = '=';
        }
        $this->sql_vars['meta_query'][] = is_array($key) ? $key : array_merge(array('key' => $key, 'compare' => $compare), is_null($value) ? array() : array('value' => $value));
        return $this;
    }
    /**
     * Add a taxonomy query clause set.
     *
     * @since 1.0.0
     *
     * @param array<int|string, mixed> $tax_query Taxonomy query clauses, as WP_Tax_Query takes them.
     *
     * @return $this
     */
    public function where_tax(array $tax_query): self
    {
        $this->sql_vars['tax_query'][] = $tax_query;
        return $this;
    }
    /**
     * Set the GROUP BY clause.
     *
     * @since 1.0.0
     *
     * @param string|array<int, string> $columns Columns to group by.
     *
     * @return $this
     */
    public function group_by($columns): self
    {
        if (is_array($columns)) {
            $this->sql_vars['groupby'] = $columns;
        } else {
            $this->sql_vars['groupby'] = array($columns);
        }
        return $this;
    }
    /**
     * Set the HAVING clause.
     *
     * @since 1.0.0
     *
     * @param string $condition Having condition.
     *
     * @return $this
     */
    public function having($condition): self
    {
        $this->sql_vars['having'][] = $condition;
        return $this;
    }
    /**
     * Set the ORDER BY clause.
     *
     * @since 1.0.0
     *
     * @param string|array<int|string, string> $column Column to order by, or columns as column => direction or as a list.
     * @param string                           $direction Order direction (ASC or DESC).
     *
     * @return $this
     */
    public function order_by($column, $direction = 'ASC'): self
    {
        foreach (is_array($column) ? $column : array($column => $direction) as $name => $order) {
            $this->sql_vars['orderby'][] = array('column' => is_int($name) ? $order : $name, 'direction' => $this->parse_order(is_int($name) ? $direction : $order, 'ASC'));
        }
        return $this;
    }
    /**
     * Set the LIMIT clause.
     *
     * @since 1.0.0
     *
     * @param int $limit Number of records to limit.
     * @param int $offset Optional offset.
     *
     * @return $this
     */
    public function limit($limit, $offset = 0): self
    {
        $this->sql_vars['limit'] = (int) $limit;
        $this->sql_vars['offset'] = max(0, (int) $offset);
        return $this;
    }
    /**
     * Set the page number.
     *
     * @since 1.0.0
     *
     * @param int $page Page number.
     *
     * @return $this
     */
    public function page($page): self
    {
        $this->set('page', max(1, (int) $page));
        return $this;
    }
    /**
     * Add relations to eager load; an empty list clears them.
     *
     * A dotted name such as `deals.contact` loads `deals`, then `contact` on every loaded deal.
     *
     * @since 1.0.0
     *
     * @param string|array<int, string> $relations The relation name(s) to eager load.
     *
     * @return static
     */
    public function with($relations): self
    {
        $relations = array_filter(wp_parse_list($relations));
        $this->sql_vars['with'] = $relations ? array_values(array_unique(array_merge($this->sql_vars['with'], $relations))) : array();
        return $this;
    }
    /**
     * Main method to get results from the query.
     * Get the queried items or count of items.
     *
     * @since 1.0.0
     * @return array<int, mixed>|int List of items or number of items found.
     */
    public function get()
    {
        global $wpdb;
        $qv = $this->prepare_query();
        $clauses = $this->clauses;
        $count = $this->sql_vars['count'];
        $fields = $this->sql_vars['select'];
        $group = $this->table->get_caching_status() ? $this->table->get_cache_group() : '';
        $cacheable = $this->is_cacheable();
        $is_columns = $count || $this->parse_column('*') === $clauses['select'];
        $primary_key = $this->table->get_primary_key();
        $cache_found = false;
        $id_query_is_cacheable = $is_columns && $cacheable && $qv['update_item_cache'];
        $limit = $this->sql_vars['limit'] ?? $qv['per_page'];
        // A split query reads the ids first, then the rows from the row cache; one row is read whole at the same cost.
        $split_the_query = $is_columns && $qv['update_item_cache'] && '' !== $group && '' === $clauses['having'] && 1 !== $limit && (wp_using_ext_object_cache() || '' !== $clauses['limits'] && $limit < 500);
        $select = $split_the_query || $id_query_is_cacheable && in_array('ids', $fields, true) ? $this->parse_column($primary_key) : $clauses['select'];
        $query_key = md5(($is_columns ? '' : $clauses['select']) . $clauses['join'] . $clauses['where'] . $clauses['having'] . $clauses['groupby'] . ($count ? '' : $clauses['orderby'] . $clauses['limits']));
        $salt = $this->get_last_changed();
        $cache_value = $cacheable ? $this->get_cached($query_key, $salt) : false;
        $this->request = "SELECT COUNT(*) {$clauses['from']} {$clauses['join']} {$clauses['where']} {$clauses['groupby']} {$clauses['having']}";
        if ($count && (false === $cache_value || !isset($cache_value['count']))) {
            $cache_value = is_array($cache_value) ? $cache_value : array();
            if (!empty($clauses['groupby'])) {
                $cache_value['count'] = count($wpdb->get_results($this->request));
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query prepared in prepare_query method.
            } else {
                $cache_value['count'] = (int) $wpdb->get_var($this->request);
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query prepared in prepare_query method.
            }
            if ($cacheable && '' === $wpdb->last_error) {
                $this->set_cached($query_key, $cache_value, $salt);
            }
        }
        // if count is requested, then return the count.
        if ($count) {
            return $cache_value['count'];
        }
        $this->request = "SELECT {$select} {$clauses['from']} {$clauses['join']} {$clauses['where']} {$clauses['groupby']} {$clauses['having']} {$clauses['orderby']} {$clauses['limits']}";
        if (false === $cache_value || !isset($cache_value[$id_query_is_cacheable ? 'ids' : 'items'])) {
            $cache_value = is_array($cache_value) ? $cache_value : array();
            if ($split_the_query) {
                $cache_value['ids'] = array_map('intval', $wpdb->get_col($this->request));
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query prepared in prepare_query method.
            } else {
                $cache_value['items'] = $wpdb->get_results($this->request);
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query prepared in prepare_query method.
            }
            if ($id_query_is_cacheable && !$split_the_query) {
                $cache_value['ids'] = array_map('intval', wp_list_pluck($cache_value['items'], $primary_key));
            }
            if ($cacheable && '' === $wpdb->last_error) {
                $this->set_cached($query_key, $id_query_is_cacheable ? array_diff_key($cache_value, array('items' => true)) : $cache_value, $salt);
            }
        }
        // The query cache holds only ids; the rows come from the row cache.
        if (($id_query_is_cacheable || $split_the_query) && !isset($cache_value['items'])) {
            if (in_array('ids', $fields, true)) {
                return $cache_value['ids'];
            }
            $cache_found = true;
            $items = wp_cache_get_multiple($cache_value['ids'], $group);
            $non_cached_ids = array_keys($items, false, true);
            if (!empty($non_cached_ids)) {
                $fresh_items = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE %i IN (' . implode(',', array_fill(0, count($non_cached_ids), '%s')) . ')', array_merge(array($this->table->get_table_name(), $primary_key), $non_cached_ids)));
                $this->prime_cache($fresh_items, false);
                foreach ($fresh_items as $item) {
                    $items[$item->{$primary_key}] = $item;
                }
            }
            if ($qv['update_meta_cache'] && $this->table->get_meta_type()) {
                update_meta_cache($this->table->get_meta_type(), $cache_value['ids']);
            }
            $cache_value['items'] = array_values(array_filter(array_map(static fn($id) => $items[$id] ?? false, $cache_value['ids'])));
        }
        $items = $cache_value['items'];
        // Return empty array if no items found.
        if (empty($items)) {
            return array();
        }
        // If anything other than columns is selected, then return the rows as read; they are not records to cache.
        if (!$is_columns) {
            return $items;
        }
        // If only ids are requested, then return the ids.
        if (in_array('ids', $fields, true)) {
            $ids = wp_list_pluck($items, $primary_key);
            return array_map('intval', $ids);
        }
        // Prime the caches .
        if ($qv['update_item_cache'] && !$cache_found) {
            $this->prime_cache($items, $qv['update_meta_cache']);
        }
        // If specific select are requested, then return only those select.
        $columns = array_intersect($fields, $this->table->get_columns());
        if (!empty($columns)) {
            return array_map(function ($item) use ($columns) {
                return $this->table->get_row((object) wp_array_slice_assoc(get_object_vars($item), $columns));
            }, $items);
        }
        // Finally, return the items.
        $items = array_map(array($this->table, 'get_row'), $items);
        // Eager load relations if requested, per model class.
        $models = array();
        foreach ($this->table instanceof Model && $this->sql_vars['with'] ? $items : array() as $item) {
            if ($item instanceof Model) {
                $models[get_class($item)][] = $item;
            }
        }
        foreach ($models as $class => $group) {
            $this->eager_load(get_class($this->table) === $class ? $this->table : new $class(), $group, $this->sql_vars['with']);
        }
        /**
         * Filters the records the query found, read from the database or the cache.
         *
         * @since 1.0.0
         *
         * @param array<int, object> $items Records found.
         * @param Query              $query The query object.
         */
        return $this->table->apply_filters('query_results', $items, $this);
    }
    /**
     * Find a record by ID.
     *
     * @since 1.0.0
     *
     * @param mixed $id Primary key value or array of conditions.
     *
     * @return object|null The model or row, or null if not found.
     */
    public function find($id): ?object
    {
        if (empty($id) || !is_scalar($id) && !is_array($id)) {
            return null;
        }
        $table = $this->table;
        $pk = $table->get_primary_key();
        $where = array_filter(is_scalar($id) ? array($pk => $id) : $id, fn($value) => '' !== $value);
        $where = $table instanceof Model ? $table->resolve_alias($where) : $where;
        if (empty($where) || in_array(array(), $where, true)) {
            return null;
        }
        // A query with no condition of its own reads the row directly; any other keeps its conditions, as a relation does.
        $defaults = get_class_vars(self::class);
        if (array($pk) === array_keys($where) && is_scalar($where[$pk]) && empty($table->get_query_vars()) && $defaults['query_vars'] === $this->query_vars && $defaults['sql_vars'] === $this->sql_vars) {
            return $table->get_row($where[$pk]);
        }
        $columns = $table->get_columns();
        $query = clone $this;
        $count = count($query->sql_vars['where']);
        foreach ($where as $column => $value) {
            if (empty($columns) || in_array($column, $columns, true)) {
                $query->where($column, is_array($value) ? 'IN' : '=', $value);
            }
        }
        if (count($query->sql_vars['where']) === $count) {
            return null;
        }
        $items = $query->select('*')->page(1)->limit(1)->get();
        return is_array($items) && $items ? reset($items) : null;
    }
    /**
     * Get the first item in the query's order.
     *
     * @since 1.0.0
     * @return object|null The first item or null if not found.
     */
    public function first(): ?object
    {
        $items = (clone $this)->page(1)->limit(1)->get();
        if (!is_array($items) || empty($items)) {
            return null;
        }
        $first = reset($items);
        return is_object($first) ? $first : null;
    }
    /**
     * Get the last item in the query's order.
     *
     * @since 1.0.0
     * @return object|null The last item or null if not found.
     */
    public function last(): ?object
    {
        $query = clone $this;
        $flip = static fn($direction, $fallback = 'ASC') => 'ASC' === $query->parse_order($direction, $fallback) ? 'DESC' : 'ASC';
        $items = static fn($orderby) => array_map(static fn($item, $key) => is_array($item) ? array_merge($item, array('direction' => $flip($item['direction'] ?? ''))) : array('column' => is_string($key) ? $key : $item, 'direction' => is_string($key) ? $flip($item) : 'DESC'), $orderby, array_keys($orderby));
        foreach (array('default_vars', 'query_vars') as $vars) {
            if (isset($query->{$vars}['order'])) {
                $query->{$vars}['order'] = $flip($query->{$vars}['order'], 'DESC');
            }
            if (isset($query->{$vars}['orderby']) && is_array($query->{$vars}['orderby'])) {
                $query->{$vars}['orderby'] = $items($query->{$vars}['orderby']);
            }
        }
        $query->sql_vars['orderby'] = $items($query->sql_vars['orderby']);
        return $query->first();
    }
    /**
     * Get the count of matching records.
     *
     * @since 1.0.0
     * @return int The count of matching records.
     */
    public function count(): int
    {
        $this->sql_vars['count'] = true;
        $count = $this->get();
        $this->sql_vars['count'] = false;
        return (int) $count;
    }
    /**
     * Get aggregated value from matching records.
     *
     * @since 1.0.0
     *
     * @param string $func Aggregation function: 'sum', 'avg', 'min', 'max', 'count', 'count_distinct'.
     * @param string $column Column to aggregate (optional for count).
     *
     * @return float|null The aggregated value or null if no results.
     */
    public function aggregate($func, $column = null): ?float
    {
        global $wpdb;
        $this->prepare_query();
        $clauses = $this->clauses;
        $func = strtoupper($func);
        $column = '*' === $column ? null : $column;
        $valid_functions = array('SUM', 'AVG', 'MIN', 'MAX', 'COUNT', 'COUNT_DISTINCT');
        if (!in_array($func, $valid_functions, true) || '' === (string) $column && 'COUNT' !== $func) {
            return null;
        }
        $qualified = '' === (string) $column ? '*' : $this->parse_column((string) $column);
        $select = 'COUNT_DISTINCT' === $func ? "COUNT(DISTINCT {$qualified})" : $func . '(' . $qualified . ')';
        $cacheable = $this->is_cacheable();
        $query_key = 'aggregate:' . md5($clauses['join'] . $clauses['where'] . $func . $column);
        $salt = $this->get_last_changed();
        $cached_result = $cacheable ? $this->get_cached($query_key, $salt) : false;
        if (false !== $cached_result) {
            return $cached_result;
        }
        // One value over every matched row; a GROUP BY on the primary key only removes join duplicates, so it stays.
        $alias = $this->table->get_table();
        $rows = "{$clauses['from']} {$clauses['join']} {$clauses['where']}";
        if ('GROUP BY ' . $this->parse_column($this->table->get_primary_key()) === $clauses['groupby']) {
            $rows = $wpdb->prepare('FROM (SELECT %i.* ', $alias) . $rows . " {$clauses['groupby']}" . $wpdb->prepare(') AS %i', $alias);
        }
        $query = "SELECT {$select} as result {$rows}";
        $result = $wpdb->get_var($query);
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query prepared in prepare_query method.
        $final_result = null !== $result ? (float) $result : null;
        if ($cacheable && '' === $wpdb->last_error) {
            $this->set_cached($query_key, $final_result, $salt);
        }
        return $final_result;
    }
    /**
     * Update every matching row in one statement, without loading models.
     *
     * @since 1.0.0
     *
     * @param array<string, mixed> $data Column values to set.
     *
     * @return int|\WP_Error Number of rows matched, or WP_Error when the query has no condition of its own or the update fails.
     */
    public function update(array $data)
    {
        global $wpdb;
        if ($this->clauses()['where'] === $this->table->new_query()->clauses()['where']) {
            return new \WP_Error('missing_where', 'A bulk update needs a condition.');
        }
        $primary_key = $this->table->get_primary_key();
        $columns = $this->table->get_columns();
        $data = empty($columns) ? $data : array_intersect_key($data, array_flip($columns));
        unset($data[$primary_key]);
        // maybe_serialize( null ) would store the literal string 'N;' instead of SQL NULL.
        $data = array_map(static fn($value) => is_null($value) ? null : maybe_serialize($value), $data);
        $ids = empty($data) ? array() : (clone $this)->select('ids')->limit($this->sql_vars['limit'] ?? 0, $this->sql_vars['offset'])->get();
        if (!is_array($ids) || empty($ids)) {
            return 0;
        }
        $values = array_filter($data, static fn($value) => !is_null($value));
        $nulls = array_keys(array_diff_key($data, $values));
        $result = true;
        if (!empty($values)) {
            $sets = array();
            foreach ($values as $column => $value) {
                array_push($sets, $column, $value);
            }
            $result = $wpdb->query($wpdb->prepare('UPDATE %i SET ' . implode(', ', array_fill(0, count($values), '%i = %s')) . ' WHERE %i IN (' . implode(',', array_fill(0, count($ids), '%s')) . ')', array_merge(array($this->table->get_table_name()), $sets, array($primary_key), $ids)));
        }
        if (false !== $result && !empty($nulls)) {
            $result = $wpdb->query($wpdb->prepare('UPDATE %i SET ' . implode(', ', array_fill(0, count($nulls), '%i = NULL')) . ' WHERE %i IN (' . implode(',', array_fill(0, count($ids), '%s')) . ')', array_merge(array($this->table->get_table_name()), $nulls, array($primary_key), $ids)));
        }
        if (false === $result) {
            return new \WP_Error('db_update_error', 'Could not update the items in the database.', array('db_error' => $wpdb->last_error));
        }
        if ($this->table->get_cache_group()) {
            wp_cache_delete_multiple($ids, $this->table->get_cache_group());
            wp_cache_set_last_changed($this->table->get_cache_group());
        }
        $this->table->do_changed_action();
        return count($ids);
    }
    /**
     * Delete every matching row and its meta in one statement each, without loading models.
     *
     * @since 1.0.0
     * @return int|\WP_Error Number of rows deleted, or WP_Error when the query has no condition of its own or the delete fails.
     */
    public function delete()
    {
        global $wpdb;
        if ($this->clauses()['where'] === $this->table->new_query()->clauses()['where']) {
            return new \WP_Error('missing_where', 'A bulk delete needs a condition.');
        }
        $primary_key = $this->table->get_primary_key();
        $ids = (clone $this)->select('ids')->limit($this->sql_vars['limit'] ?? 0, $this->sql_vars['offset'])->get();
        if (!is_array($ids) || empty($ids)) {
            return 0;
        }
        $result = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE %i IN (' . implode(',', array_fill(0, count($ids), '%s')) . ')', array_merge(array($this->table->get_table_name(), $primary_key), $ids)));
        if (false === $result) {
            return new \WP_Error('db_delete_error', 'Could not delete the items from the database.', array('db_error' => $wpdb->last_error));
        }
        $meta_type = $this->table->get_meta_type();
        $meta_table = $meta_type ? _get_meta_table($meta_type) : false;
        if ($meta_table) {
            $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE %i IN (' . implode(',', array_fill(0, count($ids), '%s')) . ')', array_merge(array($meta_table, $meta_type . '_id'), $ids)));
            wp_cache_delete_multiple($ids, $meta_type . '_meta');
        }
        if ($this->table->get_cache_group()) {
            wp_cache_delete_multiple($ids, $this->table->get_cache_group());
            wp_cache_set_last_changed($this->table->get_cache_group());
        }
        $this->table->do_changed_action();
        return (int) $result;
    }
    /**
     * Get all built SQL clauses.
     *
     * @since 1.0.0
     * @return array<string, string> All built clauses.
     */
    public function clauses(): array
    {
        $this->prepare_query();
        return $this->clauses;
    }
    /**
     * Get the built SQL query.
     *
     * @since 1.0.0
     * @return string The SQL query string.
     */
    public function sql(): string
    {
        $this->get();
        return $this->request;
    }
    /**
     * Parses the query vars in place, the table's over the given ones, and returns the conditions they add as a query of their own.
     *
     * @since 1.0.0
     * @return Query<TModel> The conditions the vars add, in its where and meta query.
     */
    protected function parse_query(): self
    {
        $query = new self($this->table);
        $qv = wp_parse_args($this->default_vars, $this->query_vars);
        /**
         * Filters the query vars before the query is built.
         *
         * @since 1.0.0
         *
         * @param array  $qv    Query vars.
         * @param static $query Query instance.
         */
        if (null === $this->hash) {
            $qv = $this->table->apply_filters('query_args', $qv, $this);
        }
        $columns = $this->table->get_columns();
        $primary_key = $this->table->get_primary_key();
        $meta_type = $this->table->get_meta_type();
        // A compare that takes a list gets a list of scalars, any other one scalar; a value of another shape is dropped.
        $sanitize = static function ($value, string $compare) {
            if (is_array($value)) {
                $value = array_values(array_filter($value, 'is_scalar'));
                return $value && in_array($compare, array('IN', 'NOT IN', 'BETWEEN', 'NOT BETWEEN', 'FIND IN SET', 'NOT FIND IN SET'), true) ? $value : '';
            }
            if (is_string($value) && in_array($compare, array('IN', 'NOT IN'), true) && !wp_parse_list($value)) {
                return '';
            }
            return is_scalar($value) || is_null($value) || $value instanceof self ? $value : '';
        };
        // Every var is sanitized as if it came from a request.
        $qv['search'] = is_scalar($qv['search']) ? (string) $qv['search'] : '';
        $qv['order'] = is_scalar($qv['order']) ? (string) $qv['order'] : '';
        $qv['page'] = is_scalar($qv['page']) ? absint($qv['page']) : 0;
        $qv['paged'] = is_scalar($qv['paged']) ? absint($qv['paged']) : 0;
        $qv['per_page'] = is_scalar($qv['per_page']) ? (int) $qv['per_page'] : 0;
        $qv['per_page'] = min(100, max(1, $qv['per_page']));
        $qv['update_item_cache'] = filter_var($qv['update_item_cache'], FILTER_VALIDATE_BOOLEAN);
        $qv['update_meta_cache'] = filter_var($qv['update_meta_cache'], FILTER_VALIDATE_BOOLEAN);
        foreach (array('include', 'exclude') as $name) {
            $qv[$name] = is_array($qv[$name]) || is_string($qv[$name]) ? wp_parse_id_list($qv[$name]) : array();
        }
        if (is_array($qv['search_columns']) || is_string($qv['search_columns'])) {
            $qv['search_columns'] = array_values(array_intersect(wp_parse_list($qv['search_columns']), $this->table->get_searchable()));
        } else {
            $qv['search_columns'] = array();
        }
        if (is_array($qv['orderby'])) {
            $orderby = array();
            foreach ($qv['orderby'] as $key => $item) {
                if (is_string($key)) {
                    $orderby[] = array('column' => $key, 'direction' => $item);
                } elseif (is_string($item) || is_string($item['column'] ?? null)) {
                    $orderby[] = $item;
                }
            }
            $qv['orderby'] = $orderby;
        } else {
            $qv['orderby'] = is_scalar($qv['orderby']) ? (string) $qv['orderby'] : '';
        }
        // A column, alone or with a modifier after a double underscore.
        foreach ($qv as $arg_name => $value) {
            $column = strstr($arg_name . '__', '__', true);
            $modifier = (string) substr((string) strstr((string) $arg_name, '__'), 2);
            if (null === $value || !in_array($column, $columns, true) || !isset($this->modifiers[$modifier])) {
                continue;
            }
            $compare = '' === $modifier && is_array($value) ? 'IN' : $this->modifiers[$modifier];
            $qv[$arg_name] = $sanitize($value, $compare);
            if ('' !== $qv[$arg_name]) {
                $query->where($column, $compare, $qv[$arg_name]);
            }
        }
        // Meta by name: a model's registered keys, or any meta:{key} on a plain table with meta.
        $metadata_keys = $this->table instanceof Model ? array_keys($this->table->get_metadata()) : array();
        foreach (array_diff_key($qv, get_class_vars(self::class)['query_vars']) as $arg_name => $value) {
            $meta_key = str_starts_with((string) $arg_name, 'meta:') ? substr((string) $arg_name, 5) : (string) $arg_name;
            $allowed = in_array($meta_key, $metadata_keys, true) || !$this->table instanceof Model && $meta_type && $meta_key !== $arg_name;
            $compare = is_array($value) ? 'IN' : '=';
            $value = $allowed ? $sanitize($value, $compare) : '';
            if ('' !== $value && null !== $value) {
                $query->where_meta($meta_key, $compare, $value);
            }
        }
        if (!empty($qv['include'])) {
            $query->where($primary_key, 'IN', $qv['include']);
        }
        if (!empty($qv['exclude'])) {
            $query->where($primary_key, 'NOT IN', $qv['exclude']);
        }
        // Filters: a set as `[ 'match' => 'all|any', 'filters' => [ ... ] ]`, or a bare list of rows.
        $filters = (array) $qv['filters'];
        $rows = isset($filters['filters']) && is_array($filters['filters']) ? $filters['filters'] : $filters;
        $match = isset($filters['match']) && is_string($filters['match']) ? strtolower($filters['match']) : 'all';
        $rows = array_filter($rows, static function ($row) {
            return is_string($row['field'] ?? null) && is_string($row['operator'] ?? null) && $row['field'] && $row['operator'];
        });
        if (!empty($rows)) {
            $query->where(function ($query) use ($rows, $sanitize) {
                foreach ($rows as $filter) {
                    $compare = $this->parse_operator($this->modifiers[strtolower($filter['operator'])] ?? $filter['operator']);
                    $filter['value'] = $sanitize($this->parse_filter_value($filter['value'] ?? null), $compare);
                    $handled = null;
                    $query->where(function ($group) use ($filter, &$handled) {
                        /**
                         * Filters a filter row before it is applied as a column condition.
                         *
                         * A listener that adds the row's conditions to the group returns true.
                         *
                         * @since 1.0.0
                         *
                         * @param bool|null            $handled Null to apply the row as a column condition.
                         * @param Query                $group   The row's own group inside the filter group.
                         * @param array<string, mixed> $filter  The row: field, operator and value.
                         * @param Query                $query   The query being built.
                         */
                        $handled = $this->table->apply_filters('pre_where_filter', null, $group, $filter, $this);
                    });
                    // A handled row, a dotted field, or a row without a value its operator needs adds nothing.
                    if (null !== $handled || str_contains($filter['field'], '.') || in_array($filter['value'], array('', null), true) && !str_starts_with($compare, 'IS ')) {
                        continue;
                    }
                    $method = $this->table instanceof Model && 'datetime' === ($this->table->get_casts()[$filter['field']] ?? '') ? 'where_date' : 'where';
                    $query->{$method}($filter['field'], $filter['operator'], $filter['value']);
                }
            }, in_array($match, array('any', 'or'), true) ? 'OR' : 'AND');
        }
        $this->query_vars = $qv;
        return $query;
    }
    /**
     * Prepare the query.
     *
     * @since 1.0.0
     * @return array<string, mixed> The parsed query vars the clauses are built from.
     */
    protected function prepare_query(): array
    {
        global $wpdb;
        $clauses =& $this->clauses;
        $sql_vars = $this->sql_vars;
        if (null !== $this->hash && md5(maybe_serialize(array($this->query_vars, $sql_vars))) === $this->hash) {
            return $this->query_vars;
        }
        $parsed = $this->parse_query();
        $qv = $this->query_vars;
        $clauses = array_fill_keys(array_keys($clauses), '');
        $this->groups = array_merge($this->groups, $parsed->groups);
        $columns = $this->table->get_columns();
        $primary_key = $this->table->get_primary_key();
        $meta_type = $this->table->get_meta_type();
        $alias = $this->table->get_table();
        // Fields.
        $clauses['select'] = $sql_vars['count'] ? 'COUNT(*)' : $this->parse_column('*');
        // If anything other than columns is selected, such as SUM(amount) AS total, then select it as given.
        if (!$sql_vars['count'] && array_diff($sql_vars['select'], $columns, array('*', 'ids'))) {
            $fields = array();
            foreach ($sql_vars['select'] as $field) {
                $fields[] = in_array($field, $columns, true) ? $this->parse_column($field) : $field;
            }
            $clauses['select'] = implode(', ', $fields);
        }
        // From.
        $clauses['from'] = 'FROM ' . $wpdb->quote_identifier($this->table->get_table_name()) . ' AS ' . $wpdb->quote_identifier($alias);
        // Join.
        foreach ($sql_vars['join'] as $join) {
            if (empty($join['table']) || empty($join['condition'])) {
                continue;
            }
            $type = strtoupper($join['type'] ?? 'INNER');
            if (!in_array($type, array('INNER', 'LEFT', 'RIGHT'), true)) {
                $type = 'INNER';
            }
            $clauses['join'] .= " {$type} JOIN " . $wpdb->quote_identifier((new Table($join['table']))->get_table_name()) . ' AS ' . $wpdb->quote_identifier($join['table']) . " ON {$join['condition']}";
        }
        // Where: the builder's conditions as one group, then the parsed vars' conditions, so an OR in either stays inside it.
        $where_clause = $this->parse_where(array_merge(empty($sql_vars['where']) ? array() : array($sql_vars['where']), $parsed->sql_vars['where']));
        if (!empty($where_clause)) {
            $clauses['where'] .= ' AND ' . $where_clause;
        }
        $joined = wp_list_pluck($sql_vars['join'], 'table');
        // Search: the columns search() names, else the searchable ones the search_columns var keeps.
        if (strlen($qv['search'])) {
            if (!empty($sql_vars['search_columns'])) {
                $searchable = $sql_vars['search_columns'];
            } elseif (!empty($qv['search_columns'])) {
                $searchable = (array) $qv['search_columns'];
            } else {
                $searchable = $this->table->get_searchable();
            }
            $search_columns = array_filter($searchable, static fn($column) => empty($columns) || in_array($column, $columns, true) || in_array(strstr((string) $column, '.', true), $joined, true));
            $search = $wpdb->prepare('%s', '%' . $wpdb->esc_like($qv['search']) . '%');
            $search_clauses = array();
            foreach ($search_columns as $search_column) {
                $search_clauses[] = $this->parse_column($search_column) . ' LIKE ' . $search;
            }
            // Search declared metadata keys.
            if ($this->table instanceof Model && $meta_type) {
                $metadata_keys = array_keys($this->table->get_metadata());
                $search_meta_keys = array_intersect($searchable, $metadata_keys);
                $meta_table = $wpdb->quote_identifier((string) _get_meta_table($meta_type));
                $meta_column = $wpdb->quote_identifier($meta_type . '_id');
                foreach ($search_meta_keys as $meta_key) {
                    $search_clauses[] = "EXISTS (SELECT 1 FROM {$meta_table} WHERE {$meta_column} = {$this->parse_column($primary_key)}" . $wpdb->prepare(' AND meta_key = %s AND meta_value LIKE ', $meta_key) . $search . ')';
                }
            }
            if (!empty($search_clauses)) {
                $clauses['where'] .= ' AND (' . implode(' OR ', $search_clauses) . ')';
            }
        }
        // Meta: the builder's clauses, then the parsed vars'.
        $meta_clauses = array();
        $meta_query = array_merge($sql_vars['meta_query'], $parsed->sql_vars['meta_query']);
        if ($meta_type && !empty($meta_query)) {
            $meta_query = new \WP_Meta_Query($meta_query);
            $meta_sql = $meta_query->get_sql((string) $meta_type, $alias, $primary_key, $this);
            if (is_array($meta_sql)) {
                $clauses['join'] .= $meta_sql['join'];
                $clauses['where'] .= $meta_sql['where'];
                $clauses['groupby'] = $this->parse_column($primary_key);
                $meta_clauses = $meta_query->get_clauses();
            }
        }
        // Tax query.
        if (!empty($sql_vars['tax_query'])) {
            $tax_query = new \WP_Tax_Query($sql_vars['tax_query']);
            $tax_clauses = $tax_query->get_sql($alias, $primary_key);
            $clauses['join'] .= ' ' . $tax_clauses['join'];
            $clauses['where'] .= $tax_clauses['where'];
            $clauses['groupby'] = $this->parse_column($primary_key);
        }
        // Having.
        foreach ($sql_vars['having'] as $having) {
            if (!empty(trim($having))) {
                $clauses['having'] .= ' AND ' . $having;
            }
        }
        // Group By.
        if (!empty($sql_vars['groupby'])) {
            $clauses['groupby'] = implode(',', array_map(array($this, 'parse_column'), wp_parse_list($sql_vars['groupby'])));
        }
        // A column of the table, table.column of a table the query joins, a name the query selects AS, or a key of the meta query.
        $selected = preg_filter('/^.*\sAS\s+`?(\w+)`?$/is', '$1', array_map('strval', $sql_vars['select']));
        $primary_meta = reset($meta_clauses);
        $sortable = function ($column) use ($wpdb, $selected, $columns, $alias, $joined, $primary_key, $meta_clauses, $primary_meta) {
            if (in_array($column, $selected, true)) {
                return $wpdb->prepare('%i', $column);
            }
            if ($primary_meta && in_array($column, array('meta_value', $primary_meta['key'] ?? ''), true)) {
                return empty($primary_meta['type']) ? "{$primary_meta['alias']}.meta_value" : "CAST({$primary_meta['alias']}.meta_value AS {$primary_meta['cast']})";
            }
            if ($primary_meta && 'meta_value_num' === $column) {
                return "{$primary_meta['alias']}.meta_value+0";
            }
            if (isset($meta_clauses[$column])) {
                return "CAST({$meta_clauses[$column]['alias']}.meta_value AS {$meta_clauses[$column]['cast']})";
            }
            $table = (string) strstr($column, '.', true);
            $name = '' === $table ? $column : substr($column, strlen($table) + 1);
            $known = '' === $table || $alias === $table ? '' !== $name && (empty($columns) || in_array($name, $columns, true)) : in_array($table, $joined, true);
            return $this->parse_column($known ? $column : $primary_key);
        };
        // Order by: the orderby var first, then what order_by() added.
        $orderby = $sql_vars['orderby'];
        if (is_array($qv['orderby'])) {
            $orderby = array_merge($qv['orderby'], $orderby);
        } elseif ('' !== (string) $qv['orderby']) {
            array_unshift($orderby, array('column' => $qv['orderby'], 'direction' => $this->parse_order($qv['order'])));
        }
        if (!empty($orderby)) {
            $orderby_clauses = array();
            foreach ($orderby as $order_item) {
                $order_item = is_array($order_item) ? $order_item : array('column' => (string) $order_item);
                $direction = $this->parse_order($order_item['direction'] ?? '', 'ASC');
                $orderby_clauses[] = "{$sortable($order_item['column'] ?? '')} {$direction}";
            }
            $clauses['orderby'] = 'ORDER BY ' . implode(', ', $orderby_clauses);
        } elseif ($primary_key) {
            $order = $this->parse_order($qv['order']);
            $clauses['orderby'] = "ORDER BY {$this->parse_column($primary_key)} {$order}";
        }
        // Pagination: limit() wins over per_page, and its offset over the page calculation.
        $limit = is_null($sql_vars['limit']) ? (int) $qv['per_page'] : $sql_vars['limit'];
        $page = !empty($qv['paged']) && empty($qv['page']) ? $qv['paged'] : $qv['page'];
        $offset = empty($sql_vars['offset']) ? absint((max(1, absint($page)) - 1) * $limit) : $sql_vars['offset'];
        if ($limit > 0) {
            $clauses['limits'] = $wpdb->prepare('LIMIT %d OFFSET %d', $limit, (int) $offset);
        }
        /**
         * Fires after the query is prepared.
         *
         * @since 1.0.0
         *
         * @param array $args The query arguments.
         * @param Query $query The query object.
         *
         * @param array $clauses The query clauses.
         */
        $clauses = $this->table->apply_filters('query_clauses', $clauses, $qv, $this);
        $clauses['where'] = preg_replace('/^ AND /', '', $clauses['where'], 1);
        $clauses['where'] = empty($clauses['where']) ? '' : 'WHERE ' . $clauses['where'];
        $clauses['groupby'] = empty($clauses['groupby']) ? '' : 'GROUP BY ' . $clauses['groupby'];
        $clauses['having'] = preg_replace('/^ AND /', '', $clauses['having'], 1);
        $clauses['having'] = empty($clauses['having']) ? '' : 'HAVING ' . $clauses['having'];
        $this->hash = md5(maybe_serialize(array($qv, $sql_vars)));
        return $qv;
    }
    /**
     * Builds WHERE clause from query conditions (supports recursive nesting).
     *
     * @since 1.0.0
     *
     * @param array<int|string, mixed> $conditions Array of WHERE conditions.
     *
     * @return string The WHERE clause string.
     */
    protected function parse_where($conditions): string
    {
        $where_parts = array();
        $group_boolean = isset($conditions['boolean']) ? strtoupper($conditions['boolean']) : null;
        foreach ($conditions as $where) {
            if (!is_array($where)) {
                continue;
            }
            if (isset($where['column'])) {
                $where = wp_parse_args($where, array('column' => '', 'value' => '', 'operator' => '=', 'cast' => '', 'boolean' => 'AND'));
                $clause = isset($where['subquery']) ? "({$this->parse_column($where['column'])} {$where['operator']} ({$where['subquery']}))" : $this->parse_where_clause($where['column'], $where['value'], $where['operator'], $where['cast']);
                if (!empty($clause)) {
                    $boolean = strtoupper($where['boolean']);
                    $boolean = 'OR' === $boolean ? 'OR' : 'AND';
                    $where_parts[] = array('clause' => $clause, 'boolean' => $boolean);
                }
            } else {
                $nested = $this->parse_where($where);
                if (!empty($nested)) {
                    $where_parts[] = array('clause' => '(' . $nested . ')', 'boolean' => 'AND');
                }
            }
        }
        if (empty($where_parts)) {
            return '';
        }
        if (null !== $group_boolean) {
            $group_boolean = 'OR' === $group_boolean ? 'OR' : 'AND';
            $clauses = wp_list_pluck($where_parts, 'clause');
            return implode(' ' . $group_boolean . ' ', $clauses);
        }
        $sql = array();
        $prev_boolean = null;
        foreach ($where_parts as $part) {
            if (null === $prev_boolean) {
                $sql[] = $part['clause'];
            } else {
                $sql[] = $part['boolean'] . ' ' . $part['clause'];
            }
            $prev_boolean = $part['boolean'];
        }
        return implode(' ', $sql);
    }
    /**
     * Generates individual WHERE condition SQL.
     *
     * @since 1.0.0
     *
     * @param string $column Column name.
     * @param mixed  $value Value to compare.
     * @param string $operator Comparison operator.
     * @param string $cast Data type to cast the column.
     *
     * @return string
     */
    protected function parse_where_clause($column, $value, $operator = '=', $cast = ''): string
    {
        global $wpdb;
        if (empty($column)) {
            return '';
        }
        $columns = $this->table->get_columns();
        if (str_contains($column, '.')) {
            $known = array_merge(array($this->table->get_table()), wp_list_pluck($this->sql_vars['join'], 'table'));
            if (!in_array(explode('.', $column, 2)[0], $known, true)) {
                return '';
            }
        } elseif ($columns && !in_array($column, $columns, true) && !in_array(strtolower($column), array_map('strtolower', $columns), true)) {
            return '';
        }
        $operator = $this->parse_operator($operator);
        $cast = empty($cast) ? 'CHAR' : strtoupper($cast);
        $table_column = $this->parse_column($column);
        $placeholder = str_contains($column, '.') ? '%s' : $this->table->get_placeholder($column);
        $where = '';
        switch ($operator) {
            case 'IN':
            case 'NOT IN':
                $value = is_array($value) ? $value : wp_parse_list((string) $value);
                if (array() === $value) {
                    return 'IN' === $operator ? '(1 = 0)' : '(1 = 1)';
                }
                $where = $wpdb->prepare('(' . substr(str_repeat(',%s', count($value)), 1) . ')', $value);
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- One %s placeholder per list value; every value is bound.
                break;
            case 'BETWEEN':
            case 'NOT BETWEEN':
                $value = is_array($value) ? array_values($value) : (array) preg_split('/\s*,\s*/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);
                if (array() === $value) {
                    return '';
                }
                // MySQL compares a string column lexicographically, so the bounds are ordered the same way.
                sort($value, '%s' === $placeholder ? SORT_STRING : SORT_NUMERIC);
                $where = $wpdb->prepare("{$placeholder} AND {$placeholder}", $value[0], end($value));
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholder is %d, %f or %s from the column cast.
                break;
            case 'LIKE':
            case 'NOT LIKE':
                $where = $wpdb->prepare('%s', '%' . $wpdb->esc_like((string) $value) . '%');
                break;
            case 'STARTS WITH':
                $operator = 'LIKE';
                $where = $wpdb->prepare('%s', $wpdb->esc_like((string) $value) . '%');
                break;
            case 'ENDS WITH':
                $operator = 'LIKE';
                $where = $wpdb->prepare('%s', '%' . $wpdb->esc_like((string) $value));
                break;
            case 'FIND IN SET':
            case 'NOT FIND IN SET':
                $members = array();
                foreach (is_array($value) ? $value : (array) preg_split('/\s*,\s*/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY) as $member) {
                    $members[] = 'FIND_IN_SET( ' . $wpdb->prepare('%s', $member) . ", {$table_column} )";
                }
                if (array() === $members) {
                    return '';
                }
                return 'FIND IN SET' === $operator ? '(' . implode(' > 0 OR ', $members) . ' > 0)' : '(' . implode(' = 0 AND ', $members) . ' = 0)';
            case 'IS NULL':
            case 'IS NOT NULL':
                return "({$table_column} {$operator})";
            case 'IS TRUE':
                return "({$table_column} = 1)";
            case 'IS FALSE':
                return "({$table_column} = 0)";
            default:
                if (is_null($value) && in_array($operator, array('=', '!=', '<>'), true)) {
                    return '=' === $operator ? "({$table_column} IS NULL)" : "({$table_column} IS NOT NULL)";
                }
                $where = $wpdb->prepare($placeholder, $value);
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Placeholder comes from the column's declared cast.
                break;
        }
        if ('' === $where) {
            return '';
        }
        $cast_pattern = '/^(?:BINARY|SIGNED|UNSIGNED|NUMERIC(?:\(\d+(?:,\s?\d+)?\))?|DECIMAL(?:\(\d+(?:,\s?\d+)?\))?|YEAR|DATE|DATETIME|TIME|TIMESTAMP|DATETIME(?:\(\d+\))?)$/D';
        if (!preg_match($cast_pattern, $cast)) {
            return "({$table_column} {$operator} {$where})";
        }
        $cast_column = 'NUMERIC' === $cast ? "CAST( {$table_column} AS SIGNED )" : "CAST( {$table_column} AS {$cast} )";
        return "({$cast_column} {$operator} {$where})";
    }
    /**
     * Parse an order direction into ASC or DESC.
     *
     * @since 1.0.0
     *
     * @param mixed  $direction Requested direction.
     * @param string $fallback  Direction used when the requested one is invalid.
     *
     * @return string Sanitized direction.
     */
    protected function parse_order($direction, string $fallback = 'DESC'): string
    {
        $direction = is_scalar($direction) ? strtoupper((string) $direction) : '';
        return in_array($direction, array('ASC', 'DESC'), true) ? $direction : $fallback;
    }
    /**
     * Qualify a column name with the table name.
     *
     * @since 1.0.0
     *
     * @param string      $column Column name.
     * @param string|null $table Optional table name. Defaults to model's table.
     *
     * @return string Qualified column name.
     */
    protected function parse_column($column, $table = null): string
    {
        global $wpdb;
        $table = $table ?? $this->table->get_table();
        if ('*' === $column) {
            return $wpdb->quote_identifier($table) . '.*';
        }
        if (str_contains($column, '.')) {
            $parts = explode('.', $column, 2);
            return $wpdb->quote_identifier($parts[0]) . '.' . $wpdb->quote_identifier($parts[1]);
        }
        return $wpdb->quote_identifier($table) . '.' . $wpdb->quote_identifier($column);
    }
    /**
     * Reduce an operator to a known SQL operator.
     *
     * @since 1.0.0
     *
     * @param string $operator Requested operator.
     *
     * @return string Known SQL operator.
     */
    protected function parse_operator(string $operator): string
    {
        $operator = strtoupper($operator);
        $allowed = array_merge(array_values($this->modifiers), array('<>'));
        return in_array($operator, $allowed, true) ? $operator : '=';
    }
    /**
     * Normalize a filter value to what the database stores.
     *
     * @since 1.0.0
     *
     * @param mixed $value Raw filter value.
     *
     * @return mixed Normalized value.
     */
    protected function parse_filter_value($value)
    {
        if (is_array($value)) {
            return array_map(array($this, 'parse_filter_value'), $value);
        }
        // Only an RFC 3339 string is normalized; a stored value is left as is.
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2}(\.\d+)?)?([Zz]|[+-]\d{2}:?\d{2})?$/', $value, $matches)) {
            $timestamp = DateUtil::strtotime($value);
            if (null !== $timestamp) {
                $date = gmdate('Y-m-d H:i:s', $timestamp);
                // A time without an offset is site time.
                return empty($matches[3]) ? get_gmt_from_date($date) : $date;
            }
        }
        return $value;
    }
    /**
     * Parse a comparison with a day, or two of them, into the operator and UTC bounds that compare the whole site-local day.
     *
     * @since 1.0.0
     *
     * @param string|\DateTimeInterface|array<int, string|\DateTimeInterface>|null $value    Day as Y-m-d or an instant, or two of them for BETWEEN.
     * @param string                                                               $operator Comparison operator or modifier.
     *
     * @return array{0: string, 1: mixed} The operator and value to compare with; the given ones when a day cannot be read.
     */
    protected function parse_date($value, $operator = '='): array
    {
        $operator = $this->parse_operator($this->modifiers[strtolower($operator)] ?? $operator);
        $utc = new \DateTimeZone('UTC');
        $range = array();
        foreach (is_array($value) ? $value : array($value) as $day) {
            $timestamp = DateUtil::strtotime($day);
            if (null === $timestamp) {
                return array($operator, $value);
            }
            $start = new \DateTimeImmutable(is_string($day) && DateUtil::is_valid($day, 'Y-m-d') ? $day : (string) wp_date('Y-m-d', $timestamp), wp_timezone());
            $range[] = $start->setTimezone($utc)->format('Y-m-d H:i:s');
            $range[] = $start->setTime(23, 59, 59)->setTimezone($utc)->format('Y-m-d H:i:s');
        }
        $day = array('=' => array('BETWEEN', array($range[0], end($range))), '!=' => array('NOT BETWEEN', array($range[0], end($range))), '<>' => array('NOT BETWEEN', array($range[0], end($range))), '>' => array('>', end($range)), '>=' => array('>=', $range[0]), '<' => array('<', $range[0]), '<=' => array('<=', end($range)), 'BETWEEN' => array('BETWEEN', array($range[0], end($range))), 'NOT BETWEEN' => array('NOT BETWEEN', array($range[0], end($range))));
        return $day[$operator] ?? array($operator, $value);
    }
    /**
     * Build the SQL of this query for use inside another query's IN or NOT IN.
     *
     * @since 1.0.0
     *
     * @param bool $not_null Whether rows whose selected column is NULL are left out.
     *
     * @return string The subquery, selecting its first selected column with no order or limit.
     */
    protected function get_subquery(bool $not_null): string
    {
        $this->prepare_query();
        $column = (string) ($this->sql_vars['select'][0] ?? '');
        $select = preg_match('/^\w+$/', $column) ? $this->parse_column($column) : $column;
        $where = $this->clauses['where'];
        if ($not_null && $select !== $column) {
            $where .= ('' === $where ? 'WHERE ' : ' AND ') . "{$select} IS NOT NULL";
        }
        return trim("SELECT {$select} {$this->clauses['from']} {$this->clauses['join']} {$where} {$this->clauses['groupby']} {$this->clauses['having']}");
    }
    /**
     * Get the last changed stamps of this query's cache group and of every group its subqueries read.
     *
     * @since 1.0.0
     * @return string The stamps joined by colons.
     */
    protected function get_last_changed(): string
    {
        $groups = array_merge(array($this->table->get_cache_group()), $this->groups, empty($this->sql_vars['tax_query']) ? array() : array('terms'));
        $groups = array_filter(array_unique($groups));
        return implode(':', array_map('wp_cache_get_last_changed', $groups));
    }
    /**
     * Eager load relations on models of one class, each relation once; a dotted name loads the rest of the name on the loaded models.
     *
     * @since 1.0.0
     *
     * @param Model              $model  An instance of the models' class to build the relations on.
     * @param array<int, Model>  $models The models.
     * @param array<int, string> $names  The relation names.
     *
     * @return void
     */
    protected function eager_load(Model $model, array $models, array $names): void
    {
        $nested = array();
        foreach ($names as $name) {
            $parts = explode('.', $name, 2);
            $nested[$parts[0]][] = $parts[1] ?? '';
        }
        foreach ($nested as $name => $rest) {
            if (!$model->has_relation($name)) {
                continue;
            }
            $model->{$name}()->load($models, $name);
            $rest = array_filter($rest);
            $related = array();
            foreach ($rest ? $models : array() as $loaded) {
                $value = $loaded->get_relation($name);
                foreach (is_array($value) ? $value : array($value) as $item) {
                    if ($item instanceof Model) {
                        $related[get_class($item)][] = $item;
                    }
                }
            }
            foreach ($related as $class => $group) {
                $this->eager_load(new $class(), $group, $rest);
            }
        }
    }
    /**
     * Whether the result may be cached: the table and everything the query reads have a cache group.
     *
     * @since 1.0.0
     * @return bool
     */
    protected function is_cacheable(): bool
    {
        return '' !== $this->table->get_cache_group() && $this->table->get_caching_status() && !in_array('', $this->groups, true);
    }
    /**
     * Get a cached query result stored with the given salt.
     *
     * @since 1.0.0
     *
     * @param string $key  The cache key.
     * @param string $salt The last changed stamps the result must have been stored with.
     *
     * @return mixed The cached result, or false when it is missing or outdated.
     */
    protected function get_cached(string $key, string $salt)
    {
        $cache = wp_cache_get($key, $this->table->get_cache_group() . '-queries');
        return is_array($cache) && isset($cache['salt']) && $salt === $cache['salt'] && array_key_exists('data', $cache) ? $cache['data'] : false;
    }
    /**
     * Store a query result with the salt it was read under.
     *
     * @since 1.0.0
     *
     * @param string $key  The cache key.
     * @param mixed  $data The result to cache.
     * @param string $salt The last changed stamps the result was read under.
     *
     * @return void
     */
    protected function set_cached(string $key, $data, string $salt): void
    {
        wp_cache_set($key, array('data' => $data, 'salt' => $salt), $this->table->get_cache_group() . '-queries');
    }
    /**
     * Update caches.
     *
     * @since 1.0.0
     *
     * @param array<int, object>|object $items             List of items to update.
     * @param bool                      $update_meta_cache Optional. Whether to update the meta cache. Default true.
     *
     * @return void
     */
    protected function prime_cache($items, $update_meta_cache = true): void
    {
        $group = $this->table->get_cache_group();
        if (empty($items) || '' === $group || !$this->table->get_caching_status()) {
            return;
        }
        $data = array();
        $items = is_array($items) ? $items : array($items);
        $primary_key = $this->table->get_primary_key();
        $meta_type = $this->table->get_meta_type();
        foreach ($items as $item) {
            $data[$item->{$primary_key}] = $item;
        }
        /**
         * Fires before the cache is updated.
         *
         * @since 1.0.0
         *
         * @param object[] $items List of items.
         */
        $this->table->do_action('pre_prime_cache', $items);
        wp_cache_add_multiple($data, $group);
        if ($update_meta_cache && $meta_type) {
            update_meta_cache($meta_type, array_keys($data));
        }
        /**
         * Fires after the item cache has been primed.
         *
         * @since 1.0.0
         *
         * @param object[] $items List of items.
         */
        $this->table->do_action('cache_primed', $items);
    }
    /**
     * Magic method to apply a scope_{name}() method of the model to this query.
     *
     * @since 1.0.0
     *
     * @param string            $name      The scope name, without the scope_ prefix.
     * @param array<int, mixed> $arguments The scope arguments after the query.
     *
     * @return $this
     * @throws \BadMethodCallException When the model has no such scope.
     */
    public function __call(string $name, array $arguments)
    {
        $scope = 'scope_' . $name;
        if (!method_exists($this->table, $scope)) {
            throw new \BadMethodCallException(esc_html(sprintf('Call to undefined method %s::%s()', static::class, $name)));
        }
        $this->table->{$scope}($this, ...$arguments);
        return $this;
    }
}