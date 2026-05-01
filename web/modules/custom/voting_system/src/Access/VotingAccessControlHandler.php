<?php

namespace Drupal\voting_system\Access;

use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Access\AccessResult;

/**
 * Access controller for the Voting Question entity.
 */
class VotingAccessControlHandler extends EntityAccessControlHandler {

  /**
   * {@inheritdoc}
   */
  protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account) {
    /** @var \Drupal\voting_system\Entity\VotingQuestion $entity */

    switch ($operation) {
      case 'view':
        // Allowed if the question is active or if the user is an administrator.
        $status = $entity->get('status')->value;
        if ($status) {
          return AccessResult::allowedIfHasPermission($account, 'access content');
        }
        return AccessResult::allowedIfHasPermission($account, 'administer voting system');

      case 'update':
      case 'delete':
        // Only administrators can edit or delete.
        return AccessResult::allowedIfHasPermission($account, 'administer voting system');
    }

    // Default decision: neutral (usually denies access if no one allows it).
    return AccessResult::neutral();
  }

  /**
   * {@inheritdoc}
   */
  protected function checkCreateAccess(AccountInterface $account, array $context, $entity_bundle = NULL) {
    // Only administrators can create new questions.
    return AccessResult::allowedIfHasPermission($account, 'administer voting system');
  }

}
