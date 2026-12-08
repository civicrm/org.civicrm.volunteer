<?php

namespace Civi\Api4;

/**
 * VolunteerNeed entity (opportunity / shift slot within a project).
 *
 * Permissions mirror volunteer_civicrm_alterAPIPermissions() for APIv3:
 * default (including get) requires create volunteer projects. The public
 * listing action getsearchresult remains APIv3-only.
 *
 * @searchable none
 * @package Civi\Api4
 */
class VolunteerNeed extends Generic\DAOEntity {

  public static function permissions() {
    return [
      'meta' => ['access CiviCRM'],
      'default' => ['create volunteer projects'],
    ];
  }

}
