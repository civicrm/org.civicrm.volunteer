<?php

namespace Civi\Api4;

/**
 * VolunteerAssignment entity (activity-backed signup to a VolunteerNeed).
 *
 * Not a DAO table — rows live as Activities of type Volunteer with
 * CiviVolunteer custom fields. Create/update call
 * CRM_Volunteer_BAO_Assignment::createVolunteerActivity(); get uses retrieve().
 *
 * Permissions mirror volunteer_civicrm_alterAPIPermissions() default for
 * volunteer_assignment (edit own volunteer projects). The APIv3 “own
 * assignment” relaxation for register-to-volunteer is not replicated here.
 *
 * @searchable none
 * @package Civi\Api4
 */
class VolunteerAssignment extends Generic\BasicEntity {

  protected static $getter = [__CLASS__, 'getRecords'];
  protected static $setter = [__CLASS__, 'writeRecord'];
  protected static $deleter = [__CLASS__, 'deleteRecord'];

  /**
   * @param bool $checkPermissions
   * @return \Civi\Api4\Generic\BasicGetFieldsAction
   */
  public static function getFields($checkPermissions = TRUE) {
    return (new Generic\BasicGetFieldsAction(__CLASS__, __FUNCTION__, function () {
      return [
        [
          'name' => 'id',
          'title' => 'Assignment ID',
          'data_type' => 'Integer',
          'description' => 'Activity id for this volunteer assignment',
          'primary_key' => TRUE,
          'required' => FALSE,
          'readonly' => TRUE,
        ],
        [
          'name' => 'volunteer_need_id',
          'title' => 'Volunteer Need',
          'data_type' => 'Integer',
          'description' => 'FK to VolunteerNeed (shift / opportunity slot)',
          'required' => TRUE,
          'fk_entity' => 'VolunteerNeed',
        ],
        [
          'name' => 'assignee_contact_id',
          'title' => 'Assignee Contact',
          'data_type' => 'Integer',
          'description' => 'Contact signed up for the need (alias: contact_id)',
          'required' => TRUE,
          'fk_entity' => 'Contact',
        ],
        [
          'name' => 'status_id',
          'title' => 'Status',
          'data_type' => 'Integer',
          'description' => 'Activity status (default Scheduled)',
          'required' => FALSE,
          'options' => TRUE,
        ],
        [
          'name' => 'project_id',
          'title' => 'Volunteer Project',
          'data_type' => 'Integer',
          'description' => 'Filter/read via the need’s project',
          'required' => FALSE,
          'fk_entity' => 'VolunteerProject',
        ],
        [
          'name' => 'activity_date_time',
          'title' => 'Date',
          'data_type' => 'Timestamp',
          'required' => FALSE,
        ],
        [
          'name' => 'subject',
          'title' => 'Subject',
          'data_type' => 'String',
          'required' => FALSE,
        ],
        [
          'name' => 'time_scheduled',
          'title' => 'Time Scheduled',
          'data_type' => 'String',
          'required' => FALSE,
        ],
        [
          'name' => 'time_completed',
          'title' => 'Time Completed',
          'data_type' => 'String',
          'required' => FALSE,
        ],
      ];
    }))->setCheckPermissions($checkPermissions);
  }

  public static function permissions() {
    return [
      'meta' => ['access CiviCRM'],
      'default' => ['edit own volunteer projects'],
    ];
  }

  /**
   * @param \Civi\Api4\Generic\BasicGetAction $getAction
   * @return array
   */
  public static function getRecords($getAction) {
    // _itemsToGet() is protected; pull simple equality filters from getWhere().
    $params = [];
    $allowed = ['id', 'volunteer_need_id', 'assignee_contact_id', 'project_id', 'status_id'];
    foreach ($getAction->getWhere() as $clause) {
      if (is_array($clause) && count($clause) >= 3 && ($clause[1] ?? NULL) === '='
        && in_array($clause[0], $allowed, TRUE)
      ) {
        $params[$clause[0]] = $clause[2];
      }
    }
    $rows = \CRM_Volunteer_BAO_Assignment::retrieve($params);
    \CRM_Volunteer_BAO_Assignment::addDisplayData($rows);
    return array_values($rows);
  }

  /**
   * @param array $item
   * @return array
   */
  public static function writeRecord($item) {
    if (empty($item['assignee_contact_id']) && !empty($item['contact_id'])) {
      $item['assignee_contact_id'] = $item['contact_id'];
    }
    if (isset($item['assignee_contact_id']) && !is_array($item['assignee_contact_id'])) {
      $item['assignee_contact_id'] = [(int) $item['assignee_contact_id']];
    }
    // Activity.create requires source_contact_id; CLI/MCP may have no session.
    if (empty($item['source_contact_id'])) {
      $assignees = $item['assignee_contact_id'] ?? [];
      $item['source_contact_id'] = (int) (\CRM_Core_Session::getLoggedInContactID()
        ?: (is_array($assignees) ? reset($assignees) : $assignees)
        ?: 0);
    }
    // Mirror APIv3 create default (Scheduled). Without this, Activity.create
    // may pick Completed and BAO retrieve (Scheduled|Available only) won't see it.
    if (empty($item['status_id']) && empty($item['id'])) {
      $statuses = \CRM_Activity_BAO_Activity::buildOptions('status_id', 'validate');
      $item['status_id'] = array_search('Scheduled', $statuses, TRUE);
    }
    $id = \CRM_Volunteer_BAO_Assignment::createVolunteerActivity($item);
    if (!$id) {
      throw new \CRM_Core_Exception('Unable to create volunteer assignment');
    }
    $rows = \CRM_Volunteer_BAO_Assignment::retrieve(['id' => $id]);
    \CRM_Volunteer_BAO_Assignment::addDisplayData($rows);
    $row = $rows[$id] ?? ['id' => (int) $id];
    if (empty($row['volunteer_need_id']) && !empty($item['volunteer_need_id'])) {
      $row['volunteer_need_id'] = (int) $item['volunteer_need_id'];
    }
    return $row;
  }

  /**
   * @param array $item
   * @return array
   */
  public static function deleteRecord($item) {
    $id = (int) ($item['id'] ?? 0);
    if (!$id) {
      throw new \CRM_Core_Exception('Missing assignment id');
    }
    civicrm_api3('Activity', 'delete', ['id' => $id]);
    return ['id' => $id];
  }

}
