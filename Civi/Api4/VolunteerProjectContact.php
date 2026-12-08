<?php

namespace Civi\Api4;

/**
 * VolunteerProjectContact entity (project ↔ contact relationship roles).
 *
 * Permissions mirror volunteer_civicrm_alterAPIPermissions() for APIv3:
 * default (including get) requires edit own volunteer projects.
 *
 * @searchable none
 * @package Civi\Api4
 */
class VolunteerProjectContact extends Generic\DAOEntity {

  public static function permissions() {
    return [
      'meta' => ['access CiviCRM'],
      'default' => ['edit own volunteer projects'],
    ];
  }

}
