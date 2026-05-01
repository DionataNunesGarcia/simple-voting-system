<?php

namespace Drupal\voting_system\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountProxyInterface;

class VotingValidator {

  public function __construct(
    protected Connection $database,
    protected AccountProxyInterface $currentUser,
  ) {}

  /**
   * Verifica se um usuário já votou em uma pergunta.
   *
   * @param int $questionId  ID da pergunta.
   * @param int|null $uid    UID do usuário. Se omitido, usa o usuário atual.
   */
  public function hasUserVoted(int $questionId, ?int $uid = NULL): bool {
    $uid ??= (int) $this->currentUser->id();

    return (bool) $this->database
      ->select('voting_vote', 'vv')
      ->fields('vv', ['id'])
      ->condition('vv.question_id', $questionId)
      ->condition('vv.user_id', $uid)
      ->range(0, 1)
      ->execute()
      ->fetchField();
  }

}