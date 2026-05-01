<?php

namespace Drupal\voting_system\Service;

use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;

class VotingManager {

  protected $entityTypeManager;
  protected $currentUser;
  protected $lock;
  protected $cacheTagsInvalidator;

  public function __construct(EntityTypeManagerInterface $entityTypeManager, AccountProxyInterface $currentUser, LockBackendInterface $lock, CacheTagsInvalidatorInterface $cacheTagsInvalidator) {
    $this->entityTypeManager = $entityTypeManager;
    $this->currentUser = $currentUser;
    $this->lock = $lock;
    $this->cacheTagsInvalidator = $cacheTagsInvalidator;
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

      // Invalidate cache tags for the results of this question.
      $this->cacheTagsInvalidator->invalidateTags(['voting_question:' . $question_id . ':results']);

    } finally {
      $this->lock->release($lock_id);
    }
  }
}
