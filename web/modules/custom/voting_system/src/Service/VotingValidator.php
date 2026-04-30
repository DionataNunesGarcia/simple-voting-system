<?php

namespace Drupal\voting_system\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;

class VotingValidator {

  protected $entityTypeManager;
  protected $currentUser;

  public function __construct(EntityTypeManagerInterface $entityTypeManager, AccountProxyInterface $currentUser) {
    $this->entityTypeManager = $entityTypeManager;
    $this->currentUser = $currentUser;
  }

  public function hasUserVoted($question_id) {
    $storage = $this->entityTypeManager->getStorage('voting_vote');

    $votes = $storage->loadByProperties([
      'question_id' => $question_id,
      'user_id' => $this->currentUser->id(),
    ]);

    return !empty($votes);
  }

}