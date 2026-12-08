<?php

namespace Civi\Api4;

/**
 * VolunteerProject entity.
 *
 * Registers civicrm_volunteer_project as an APIv4 entity so core screens that
 * call civicrm_api4('VolunteerProject', 'getFields') (e.g. the custom field
 * form for field sets extending Volunteer Project) work. Permissions mirror
 * volunteer_civicrm_alterAPIPermissions() for APIv3.
 *
 * @searchable none
 * @package Civi\Api4
 */
class VolunteerProject extends Generic\DAOEntity {

  public static function permissions() {
    return [
      'meta' => ['access CiviCRM'],
      'default' => ['create volunteer projects'],
      'get' => ['register to volunteer'],
    ];
  }

}
