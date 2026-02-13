<?php
namespace Civi\Api4\Action\StripeCheckoutIssue;

use Civi\Api4\Generic\Result;

/**
 * Get StripeCheckoutIssue records from the database view.
 */
class Get extends \Civi\Api4\Generic\AbstractGetAction {

  /**
   * Criteria for grouping results (not supported for this entity but needed for SearchKit)
   *
   * @var array
   */
  protected $groupBy = [];

  /**
   * Get groupBy fields
   * 
   * @return array
   */
  public function getGroupBy(): array {
    return $this->groupBy;
  }

  /**
   * Set groupBy fields (no-op for this entity)
   * 
   * @param array $groupBy
   * @return $this
   */
  public function setGroupBy(array $groupBy) {
    $this->groupBy = $groupBy;
    return $this;
  }

  /**
   * Add a field to groupBy
   * 
   * @param string $field
   * @return $this
   */
  public function addGroupBy(string $field) {
    $this->groupBy[] = $field;
    return $this;
  }

  /**
   * Get count of records
   * 
   * @return int
   */
  protected function getCount(): int {
    $sql = "SELECT COUNT(*) FROM civicrm_stripe_checkout_issues";
    
    $where = [];
    $params = [];
    
    // Handle WHERE clauses
    foreach ($this->where as $clause) {
      if (is_array($clause) && count($clause) === 3) {
        [$field, $op, $value] = $clause;
        if ($op === '=') {
          $where[] = "`$field` = ?";
          $params[] = $value;
        }
        elseif ($op === 'LIKE') {
          $where[] = "`$field` LIKE ?";
          $params[] = $value;
        }
        elseif ($op === 'IN' && is_array($value)) {
          $placeholders = implode(',', array_fill(0, count($value), '?'));
          $where[] = "`$field` IN ($placeholders)";
          $params = array_merge($params, $value);
        }
      }
    }
    
    if (!empty($where)) {
      $sql .= " WHERE " . implode(' AND ', $where);
    }
    
    return (int) \CRM_Core_DAO::singleValueQuery($sql, $params);
  }

  /**
   * @param \Civi\Api4\Generic\Result $result
   */
  public function _run(Result $result) {
    // Debug logging
    \Civi::log()->debug('StripeCheckoutIssue Get called');
    \Civi::log()->debug('Select: ' . print_r($this->select, TRUE));
    \Civi::log()->debug('Where: ' . print_r($this->where, TRUE));
    \Civi::log()->debug('Limit: ' . $this->limit);
    
    // Always select all fields from the view - let CiviCRM handle field filtering
    $sql = "SELECT * FROM civicrm_stripe_checkout_issues";
    
    $where = [];
    $params = [];
    
    // Handle WHERE clauses for additional filtering
    foreach ($this->where as $clause) {
      if (is_array($clause) && count($clause) === 3) {
        [$field, $op, $value] = $clause;
        if ($op === '=') {
          $where[] = "`$field` = ?";
          $params[] = $value;
        }
        elseif ($op === 'LIKE') {
          $where[] = "`$field` LIKE ?";
          $params[] = $value;
        }
        elseif ($op === 'IN' && is_array($value)) {
          $placeholders = implode(',', array_fill(0, count($value), '?'));
          $where[] = "`$field` IN ($placeholders)";
          $params = array_merge($params, $value);
        }
      }
    }
    
    if (!empty($where)) {
      $sql .= " WHERE " . implode(' AND ', $where);
    }
    
    // Handle ORDER BY
    if (!empty($this->orderBy)) {
      $orderParts = [];
      foreach ($this->orderBy as $field => $direction) {
        $orderParts[] = "`$field` " . strtoupper($direction);
      }
      $sql .= " ORDER BY " . implode(', ', $orderParts);
    }
    
    // Handle LIMIT and OFFSET
    if ($this->limit) {
      $sql .= " LIMIT " . (int)$this->limit;
    }
    
    if ($this->offset) {
      $sql .= " OFFSET " . (int)$this->offset;
    }
    
    \Civi::log()->debug('Final SQL: ' . $sql);
    
    // Execute query
    $dao = \CRM_Core_DAO::executeQuery($sql, $params);
    
    $rowCount = 0;
    // Fetch all rows
    while ($dao->fetch()) {
      $record = [];
      // Get all columns from the result
      foreach (get_object_vars($dao) as $key => $value) {
        // Skip internal properties (start with _)
        if ($key[0] !== '_' && $key !== 'N') {
          $record[$key] = $value;
        }
      }
      
      // Only add fields that were requested in SELECT (if specified)
      if (!empty($this->select) && !in_array('*', $this->select)) {
        $record = array_intersect_key($record, array_flip($this->select));
      }
      
      $result[] = $record;
      $rowCount++;
    }
    
    \Civi::log()->debug('Returned ' . $rowCount . ' rows');
  }

}
