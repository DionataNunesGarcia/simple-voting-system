<?php

namespace Drupal\voting_system\Service;

use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

class VotingManager {

  protected $entityTypeManager;
  protected $currentUser;
  protected $lock;

  public function __construct(EntityTypeManagerInterface $entityTypeManager, AccountProxyInterface $currentUser, LockBackendInterface $lock) {
    $this->entityTypeManager = $entityTypeManager;
    $this->currentUser = $currentUser;
    $this->lock = $lock;
  }

  public function registerVote($question_id, $option_id, int $uid, string $ip) {

    $lock_id = "vote_{$question_id}_{$uid}";

    if (!$this->lock->acquire($lock_id, 10)) {
      throw new \Exception("Vote in progress for question {$question_id} by user {$uid}");
    }

    try {

      $storage = $this->entityTypeManager->getStorage('voting_vote');

      $vote = $storage->create([
        'question_id' => $question_id,
        'option_id' => $option_id,
        'user_id' => $uid,
        'ip_address' => $ip,
      ]);

      $vote->save();

    } finally {
      $this->lock->release($lock_id);
    }
  }
}
